<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\ApplicationSettings;
use App\Service\WikiEditorModes;
use Cake\Core\Configure;
use Cake\Http\Response;

class AdminController extends AppController
{
    /** @return void */
    public function index(): void
    {
        $this->requireAdmin();
        $db = $this->db();
        $counts = [
            'sites' => $this->count('wikis'),
            'groups' => $this->count('wiki_folders'),
            'users' => $this->count('users'),
            'pages' => $this->count('wiki_pages', 'deleted = 0'),
            'assets' => $this->count('wiki_media'),
            'comments' => 0,
            'instances' => 1,
            'webhooks' => 0,
            'logins' => $this->countRecentLogins(),
        ];
        $assetsBytes = (int)$db->execute('SELECT COALESCE(SUM(file_size), 0) FROM wiki_media')->fetchColumn(0);
        $recentEdits = $db->execute(
            'SELECT r.id, r.title, r.operation, r.created, p.wiki_id, p.id AS page_id,
                w.name AS wiki_name, u.username
             FROM wiki_page_revisions r
             INNER JOIN wiki_pages p ON p.id = r.wiki_page_id
             INNER JOIN wikis w ON w.id = p.wiki_id
             LEFT JOIN users u ON u.id = r.user_id
             ORDER BY r.id DESC LIMIT 8',
        )->fetchAll('assoc');
        $recentUsers = $db->execute(
            'SELECT id, username, email, is_admin, active, created
             FROM users ORDER BY id DESC LIMIT 6',
        )->fetchAll('assoc');
        $queuedSync = (int)$db->execute('SELECT COUNT(*) FROM wiki_git_queue')->fetchColumn(0);
        $wikiVersion = (string)Configure::read('App.wikiVersion', '1.0.1.2');
        $this->set(compact('counts', 'assetsBytes', 'recentEdits', 'recentUsers', 'queuedSync', 'wikiVersion'));
    }

    /** @return \Cake\Http\Response|null */
    public function editors(): ?Response
    {
        $this->requireAdmin();
        $settings = new ApplicationSettings($this->db());
        $modes = WikiEditorModes::enabled($settings);
        if ($this->request->is(['post', 'put'])) {
            $save = [];
            foreach (array_keys(WikiEditorModes::MODES) as $mode) {
                $save['editor_' . $mode . '_enabled'] =
                    $this->request->getData('editor_' . $mode . '_enabled') === '1' ? '1' : '0';
            }
            if (!in_array('1', $save, true)) {
                $this->Flash->error('At least one editor must remain active.');

                return null;
            }
            $settings->save($save);
            $this->Flash->success('Editor availability updated.');

            return $this->redirect('/admin/editors');
        }
        $this->set(compact('modes'));

        return null;
    }

    /** @return int */
    private function count(string $table, ?string $where = null): int
    {
        $sql = 'SELECT COUNT(*) FROM ' . $table;
        if ($where !== null) {
            $sql .= ' WHERE ' . $where;
        }

        return (int)$this->db()->execute($sql)->fetchColumn(0);
    }

    /** @return int */
    private function countRecentLogins(): int
    {
        return (int)$this->db()->execute(
            'SELECT COUNT(*) FROM mcp_tokens WHERE last_used >= ?',
            [gmdate('Y-m-d H:i:s', time() - 86400)],
        )->fetchColumn(0);
    }
}
