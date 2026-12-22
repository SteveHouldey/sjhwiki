<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\ApplicationSettings;
use App\Service\GitSync;
use App\Service\GitSyncException;
use App\Service\PageWriter;
use App\Service\WikiEditorContent;
use App\Service\WikiEditorModes;
use App\Service\WikiTree;
use Cake\Http\Exception\BadRequestException;
use Cake\Http\Exception\ConflictException;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;
use InvalidArgumentException;

class WikiPagesController extends AppController
{
    /** @return \Cake\Http\Response */
    public function rename(string $wikiId, string $pageId): Response
    {
        $this->request->allowMethod(['post']);
        $access = $this->wikiAccess();
        $wiki = $access->wiki((int)$wikiId);
        $access->require($wiki, 'edit');
        $page = $this->page((int)$wikiId, (int)$pageId);
        $this->set('pageEditor', true);
        $title = PageWriter::title($this->request->getData('title'));
        (new PageWriter($this->db()))->change(
            $page,
            $this->currentUser()['id'],
            $title,
            $page['body'],
            'rename',
            (int)$page['version'],
            $page['content_format'],
            false,
            $page['editor_type'] ?? 'visual',
        );
        $this->Flash->success('Page renamed.');

        return $this->redirect('/wikis/' . $wikiId . '/pages/' . $pageId);
    }

    /** @return void */
    public function view(string $wikiId, string $pageId): ?Response
    {
        $access = $this->wikiAccess();
        $wiki = $access->wiki((int)$wikiId);
        $page = $this->page((int)$wikiId, (int)$pageId);
        if ($page['deleted']) {
            throw new NotFoundException();
        }
        if (!empty($page['is_draft']) && !$access->can($wiki, 'edit')) {
            throw new NotFoundException();
        }
        $editorType = $page['editor_type'] ?? 'visual';
        if ($editorType === 'redirect') {
            return $this->redirect($page['body']);
        }
        $rendered = WikiEditorContent::render($page['body'], $page['content_format'], $editorType);
        $canEdit = $access->can($wiki, 'edit');
        $canDelete = $access->can($wiki, 'delete');
        $canHistory = $access->can($wiki, 'history');
        $pages = $this->db()->execute(
            'SELECT id, path, title, is_draft FROM wiki_pages WHERE wiki_id = ? AND deleted = 0
             AND (is_draft = 0 OR ? = 1) ORDER BY path',
            [(int)$wikiId, $access->can($wiki, 'edit') ? 1 : 0],
        )->fetchAll('assoc');
        $tree = WikiTree::build($pages);
        $feedback = [];
        if ($editorType === 'feedback') {
            $feedback = $this->db()->execute(
                'SELECT f.*, u.username FROM wiki_feedback f LEFT JOIN users u ON u.id = f.user_id
                 WHERE f.wiki_page_id = ? ORDER BY f.votes DESC, f.id DESC',
                [(int)$pageId],
            )->fetchAll('assoc');
        }
        $this->set(compact('wiki', 'page', 'rendered', 'canEdit', 'canDelete', 'canHistory', 'tree', 'feedback'));

        return null;
    }

    /** @return \Cake\Http\Response|null */
    public function add(string $wikiId): ?Response
    {
        if ($this->currentUser() === null) {
            return $this->redirect('/login');
        }
        $access = $this->wikiAccess();
        $wiki = $this->wikiForEditor((int)$wikiId);
        $access->require($wiki, 'create');
        $page = null;
        $editorModes = WikiEditorModes::enabled(new ApplicationSettings($this->db()));
        $this->set(compact('wiki', 'page', 'editorModes'));
        $this->set('pageEditor', true);
        $defaultFolder = trim((string)($this->request->is('post')
            ? $this->request->getData('folder', $this->request->getQuery('folder', ''))
            : $this->request->getQuery('folder', '')));
        $explicitPath = $this->request->is('post')
            ? $this->request->getData('path')
            : $this->request->getQuery('path');
        $defaultPath = trim((string)$explicitPath);
        $defaultTitle = trim((string)$this->request->getQuery('title'));
        $this->set('defaultFolder', $defaultFolder);
        $this->set('defaultPath', $defaultPath);
        $this->set('hasExplicitPath', $explicitPath !== null);
        $this->set('defaultTitle', $defaultTitle);
        if (!$this->request->is('post')) {
            $this->render('form');

            return null;
        }
        try {
            $title = PageWriter::title($this->request->getData('title'));
            $slug = $explicitPath !== null ? $defaultPath : PageWriter::slug($title);
            $path = PageWriter::path($defaultFolder !== '' ? $defaultFolder . '/' . $slug : $slug);
            $editorType = (string)$this->request->getData('editor_type', 'visual');
            $format = WikiEditorModes::validate($editorType, new ApplicationSettings($this->db()));
            $body = WikiEditorContent::normalize($this->request->getData('body'), $format);
            $isDraft = (string)$this->request->getData('submit_action') === 'draft';
            if (
                $this->db()->execute(
                    'SELECT id FROM wiki_pages WHERE wiki_id = ? AND path = ?',
                    [(int)$wikiId, $path],
                )->fetch('assoc')
            ) {
                throw new InvalidArgumentException('This path is already used, including by deleted pages.');
            }
        } catch (InvalidArgumentException $exception) {
            $this->Flash->error($exception->getMessage());
            $this->render('form');

            return null;
        }
        $user = $this->currentUser();
        $id = (new PageWriter($this->db()))->create(
            (int)$wikiId,
            $user['id'],
            $path,
            $title,
            $body,
            $isDraft,
            $editorType,
            $format,
        );
        $this->reportSync($id, 'Page created.');

        return $this->redirect('/wikis/' . $wikiId . '/pages/' . $id);
    }

    /** @return \Cake\Http\Response|null */
    public function edit(string $wikiId, string $pageId): ?Response
    {
        if ($this->currentUser() === null) {
            return $this->redirect('/login');
        }
        $access = $this->wikiAccess();
        $wiki = $this->wikiForEditor((int)$wikiId);
        $access->require($wiki, 'edit');
        $page = $this->page((int)$wikiId, (int)$pageId);
        if ($page['deleted']) {
            throw new NotFoundException();
        }
        $this->set('pageEditor', true);
        $editorModes = WikiEditorModes::enabled(new ApplicationSettings($this->db()));
        $pageEditorType = $page['editor_type'] ?? 'visual';
        WikiEditorModes::validate($pageEditorType, new ApplicationSettings($this->db()));
        $this->set(compact('wiki', 'page', 'editorModes'));
        if (!$this->request->is(['post', 'put'])) {
            $this->render('form');

            return null;
        }
        try {
            $title = PageWriter::title($this->request->getData('title'));
            $editorType = (string)$this->request->getData(
                'editor_type',
                $page['editor_type'] ?? 'visual',
            );
            $format = WikiEditorModes::validate($editorType, new ApplicationSettings($this->db()));
            $body = WikiEditorContent::normalize($this->request->getData('body'), $format);
            $version = $this->version();
            $isDraft = (string)$this->request->getData('submit_action') === 'draft';
            $user = $this->currentUser();
            (new PageWriter($this->db()))->change(
                $page,
                $user['id'],
                $title,
                $body,
                'edit',
                $version,
                $format,
                $isDraft,
                $editorType,
            );
        } catch (InvalidArgumentException | ConflictException $exception) {
            $this->Flash->error($exception->getMessage());
            if ($exception instanceof ConflictException) {
                $this->response = $this->response->withStatus(409);
            }
            $this->render('form');

            return null;
        }
        $this->reportSync((int)$pageId, 'Page saved.');

        return $this->redirect('/wikis/' . $wikiId . '/pages/' . $pageId);
    }

    /** @return \Cake\Http\Response */
    public function delete(string $wikiId, string $pageId): Response
    {
        $this->request->allowMethod(['post']);
        $access = $this->wikiAccess();
        $wiki = $access->wiki((int)$wikiId);
        $access->require($wiki, 'delete');
        $page = $this->page((int)$wikiId, (int)$pageId);
        if ($page['deleted']) {
            throw new NotFoundException();
        }
        $user = $this->currentUser();
        (new PageWriter($this->db()))->change(
            $page,
            $user['id'],
            $page['title'],
            $page['body'],
            'delete',
            $this->version(),
            $page['content_format'],
            false,
            $page['editor_type'] ?? 'visual',
        );
        $this->reportSync((int)$pageId, 'Page deleted. Its history is retained.');

        return $this->redirect('/wikis/' . $wikiId);
    }

    /** @return void */
    public function history(string $wikiId, string $pageId): void
    {
        $access = $this->wikiAccess();
        $wiki = $access->wiki((int)$wikiId);
        $access->require($wiki, 'history');
        $page = $this->page((int)$wikiId, (int)$pageId);
        $revisions = $this->db()->execute(
            'SELECT r.*, u.username FROM wiki_page_revisions r
            LEFT JOIN users u ON u.id = r.user_id WHERE r.wiki_page_id = ? ORDER BY r.id DESC',
            [(int)$pageId],
        )->fetchAll('assoc');
        foreach ($revisions as &$revision) {
            $revision['rendered'] = WikiEditorContent::render(
                $revision['body'],
                $revision['content_format'],
                $revision['editor_type'] ?? 'visual',
            );
        }
        unset($revision);
        $canRestore = $access->can($wiki, 'restore');
        $this->set(compact('wiki', 'page', 'revisions', 'canRestore'));
    }

    /** @return \Cake\Http\Response */
    public function feedback(string $wikiId, string $pageId): Response
    {
        $this->request->allowMethod(['post']);
        $access = $this->wikiAccess();
        $access->wiki((int)$wikiId);
        $page = $this->page((int)$wikiId, (int)$pageId);
        if (($page['editor_type'] ?? '') !== 'feedback' || $page['deleted']) {
            throw new NotFoundException();
        }
        $voteId = $this->request->getData('vote_id');
        if ($voteId !== null && $voteId !== '') {
            $voted = $this->db()->execute(
                'UPDATE wiki_feedback SET votes = votes + 1 WHERE id = ? AND wiki_page_id = ?',
                [(int)$voteId, (int)$pageId],
            );
            if ($voted->rowCount() !== 1) {
                throw new NotFoundException();
            }
            $this->Flash->success('Vote recorded.');

            return $this->redirect('/wikis/' . $wikiId . '/pages/' . $pageId);
        }
        $title = PageWriter::title($this->request->getData('title'));
        $body = $this->request->getData('body');
        if (
            !is_string($body) || !mb_check_encoding($body, 'UTF-8') ||
            trim($body) === '' || mb_strlen($body) > 2000
        ) {
            throw new BadRequestException('Feedback must be between 1 and 2,000 characters.');
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db()->insert('wiki_feedback', [
            'wiki_id' => (int)$wikiId,
            'wiki_page_id' => (int)$pageId,
            'user_id' => $this->currentUser()['id'] ?? null,
            'title' => $title,
            'body' => trim($body),
            'status' => 'open',
            'votes' => 0,
            'created' => $now,
        ]);
        $this->Flash->success('Feedback submitted.');

        return $this->redirect('/wikis/' . $wikiId . '/pages/' . $pageId);
    }

    /** @return \Cake\Http\Response */
    public function restore(string $wikiId, string $pageId, string $revisionId): Response
    {
        $this->request->allowMethod(['post']);
        $access = $this->wikiAccess();
        $wiki = $access->wiki((int)$wikiId);
        $access->require($wiki, 'history');
        $access->require($wiki, 'restore');
        $page = $this->page((int)$wikiId, (int)$pageId);
        $revision = $this->db()->execute(
            'SELECT * FROM wiki_page_revisions WHERE id = ? AND wiki_page_id = ?',
            [(int)$revisionId, (int)$pageId],
        )->fetch('assoc');
        if (!$revision) {
            throw new NotFoundException();
        }
        try {
            $restoredType = $revision['editor_type'] ?? 'visual';
            $restoredFormat = $revision['content_format'];
            if ($restoredType === 'visual' && $restoredFormat === 'markdown') {
                $body = PageWriter::body(WikiEditorContent::render(
                    $revision['body'],
                    $restoredFormat,
                    $restoredType,
                ));
                $restoredFormat = 'html';
            } else {
                $body = WikiEditorContent::normalize($revision['body'], $restoredFormat);
            }
        } catch (InvalidArgumentException $exception) {
            $this->Flash->error('Cannot restore this revision: ' . $exception->getMessage());

            return $this->redirect('/wikis/' . $wikiId . '/pages/' . $pageId . '/history');
        }
        $user = $this->currentUser();
        (new PageWriter($this->db()))->change(
            $page,
            $user['id'],
            $revision['title'],
            $body,
            'restore',
            $this->version(),
            $restoredFormat,
            false,
            $restoredType,
        );
        $this->reportSync((int)$pageId, 'Revision restored as a new version.');

        return $this->redirect('/wikis/' . $wikiId . '/pages/' . $pageId);
    }

    /** @return array */
    private function page(int $wikiId, int $pageId): array
    {
        $page = $this->db()->execute(
            'SELECT * FROM wiki_pages WHERE id = ? AND wiki_id = ?',
            [$pageId, $wikiId],
        )->fetch('assoc');
        if (!$page) {
            throw new NotFoundException();
        }

        return $page;
    }

    /** @return array */
    private function wikiForEditor(int $wikiId): array
    {
        $access = $this->wikiAccess();

        return $access->wiki($wikiId);
    }

    /** @return int */
    private function version(): int
    {
        $version = $this->request->getData('version');
        if ((!is_string($version) && !is_int($version)) || !ctype_digit((string)$version) || (int)$version < 1) {
            throw new BadRequestException('A valid page version is required.');
        }

        return (int)$version;
    }

    /** @return void */
    private function reportSync(int $pageId, string $message): void
    {
        try {
            (new GitSync($this->db()))->synchronize(1);
        } catch (GitSyncException $exception) {
            $this->Flash->warning($message . ' Git synchronization failed; an administrator can retry it.');

            return;
        }
        $revision = $this->db()->execute(
            'SELECT git_synced FROM wiki_page_revisions WHERE wiki_page_id = ? ORDER BY id DESC LIMIT 1',
            [$pageId],
        )->fetch('assoc');
        if (!$revision['git_synced']) {
            $this->Flash->warning($message . ' Git synchronization is pending.');

            return;
        }
        $this->Flash->success($message . ' Git synchronization completed.');
    }
}
