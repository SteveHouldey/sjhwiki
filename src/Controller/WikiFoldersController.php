<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\PageWriter;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;
use InvalidArgumentException;

class WikiFoldersController extends AppController
{
    /** @return \Cake\Http\Response */
    public function rename(string $wikiId, string $folderId): Response
    {
        $this->request->allowMethod(['post']);
        $access = $this->wikiAccess();
        $wiki = $access->wiki((int)$wikiId);
        $access->require($wiki, 'edit');
        $folder = $this->db()->execute(
            'SELECT * FROM wiki_folders WHERE id = ? AND wiki_id = ?',
            [(int)$folderId, (int)$wikiId],
        )->fetch('assoc');
        if (!$folder) {
            throw new NotFoundException();
        }
        $name = trim((string)$this->request->getData('name'));
        if ($name === '' || strlen($name) > 255) {
            $this->Flash->error('Enter a folder name.');
            return $this->redirect('/wikis/' . $wikiId);
        }
        $oldPath = (string)$folder['path'];
        $parent = dirname($oldPath);
        $parent = $parent === '.' ? '' : $parent;
        $slug = trim(strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name) ?: 'folder'), '-');
        $newPath = $parent === '' ? $slug : $parent . '/' . $slug;
        $now = gmdate('Y-m-d H:i:s');
        $this->db()->transactional(function () use ($wikiId, $folderId, $oldPath, $newPath, $name, $now): void {
            $this->db()->execute(
                'UPDATE wiki_pages SET path = CONCAT(?, SUBSTR(path, ?)) WHERE wiki_id = ? AND (path = ? OR path LIKE ?)',
                [$newPath, strlen($oldPath) + 1, (int)$wikiId, $oldPath, $oldPath . '/%'],
            );
            $this->db()->execute(
                'UPDATE wiki_folders SET name = CASE WHEN id = ? THEN ? ELSE name END,
                 path = CASE WHEN path = ? THEN ? ELSE CONCAT(?, SUBSTR(path, ?)) END,
                 modified = ? WHERE wiki_id = ? AND (path = ? OR path LIKE ?)',
                [(int)$folderId, $name, $oldPath, $newPath, $newPath, strlen($oldPath) + 1,
                 $now, (int)$wikiId, $oldPath, $oldPath . '/%'],
            );
        });
        $this->Flash->success('Folder renamed.');
        return $this->redirect('/wikis/' . $wikiId);
    }
    /** @return void */
    public function add(string $wikiId): void
    {
        $access = $this->wikiAccess();
        $wiki = $access->wiki((int)$wikiId);
        $access->require($wiki, 'create');
        $parent = $this->cleanPath((string)$this->request->getQuery('parent'));
        $folder = ['name' => '', 'path' => $parent];
        $this->set(compact('wiki', 'folder', 'parent'));
        if (!$this->request->is(['post', 'put'])) {
            $this->render('form');
            return;
        }
        $name = trim((string)$this->request->getData('name'));
        if ($name === '' || strlen($name) > 255) {
            $this->Flash->error('Enter a folder name.');
            $this->render('form');
            return;
        }
        $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name) ?: 'folder');
        $slug = trim($slug, '-');
        $path = $parent === '' ? $slug : $parent . '/' . $slug;
        if ($this->db()->execute(
            'SELECT id FROM wiki_folders WHERE wiki_id = ? AND path = ?',
            [(int)$wikiId, $path],
        )->fetch('assoc')) {
            $this->Flash->error('A folder already exists at that path.');
            $this->render('form');
            return;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db()->insert('wiki_folders', [
            'wiki_id' => (int)$wikiId,
            'path' => $path,
            'name' => $name,
            'created' => $now,
            'modified' => $now,
        ]);
        $this->Flash->success('Folder created.');
        $this->redirect('/wikis/' . $wikiId);
    }

    /** @return \Cake\Http\Response */
    public function delete(string $wikiId, string $folderId): Response
    {
        $this->request->allowMethod(['post']);
        $access = $this->wikiAccess();
        $wiki = $access->wiki((int)$wikiId);
        $access->require($wiki, 'delete');
        $folder = $this->db()->execute(
            'SELECT * FROM wiki_folders WHERE id = ? AND wiki_id = ?',
            [(int)$folderId, (int)$wikiId],
        )->fetch('assoc');
        if (!$folder) {
            throw new NotFoundException();
        }
        $path = (string)$folder['path'];
        $pages = $this->db()->execute(
            'SELECT * FROM wiki_pages WHERE wiki_id = ? AND deleted = 0
             AND (path = ? OR path LIKE ?)',
            [(int)$wikiId, $path, $path . '/%'],
        )->fetchAll('assoc');
        $user = $this->currentUser();
        $this->db()->transactional(function () use ($pages, $user, $folderId, $wikiId, $path): void {
            foreach ($pages as $page) {
                (new PageWriter($this->db()))->change(
                    $page,
                    $user['id'],
                    $page['title'],
                    $page['body'],
                    'delete',
                    (int)$page['version'],
                    $page['content_format'],
                );
            }
            $this->db()->execute(
                'DELETE FROM wiki_folders WHERE wiki_id = ? AND (path = ? OR path LIKE ?)',
                [(int)$wikiId, $path, $path . '/%'],
            );
            $this->db()->execute('DELETE FROM wiki_folders WHERE id = ?', [(int)$folderId]);
        });
        $this->Flash->success('Folder deleted.');
        return $this->response->withStatus(302)->withHeader('Location', '/wikis/' . $wikiId);
    }

    /** @return string */
    private function cleanPath(string $path): string
    {
        $parts = array_filter(explode('/', strtolower(trim($path))));
        $clean = [];
        foreach ($parts as $part) {
            $slug = trim(preg_replace('/[^a-z0-9]+/i', '-', $part) ?: '', '-');
            if ($slug !== '') $clean[] = $slug;
        }
        return implode('/', $clean);
    }
}
