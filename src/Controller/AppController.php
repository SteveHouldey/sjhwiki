<?php
declare(strict_types=1);

/**
 * CakePHP(tm) : Rapid Development Framework (https://cakephp.org)
 * Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 * @link      https://cakephp.org CakePHP(tm) Project
 * @since     0.2.9
 * @license   https://opensource.org/licenses/mit-license.php MIT License
 */
namespace App\Controller;

use App\Service\AccountEmail;
use App\Service\ApplicationSettings;
use App\Service\WikiAccess;
use App\Service\WikiTree;
use Cake\Controller\Controller;
use Cake\Database\Connection;
use Cake\Datasource\ConnectionManager;
use Cake\Event\EventInterface;
use Cake\Http\Exception\ForbiddenException;
use Cake\Log\Log;
use Throwable;

/**
 * Application Controller
 *
 * Add your application-wide methods in the class below, your controllers
 * will inherit them.
 *
 * @link https://book.cakephp.org/5/en/controllers.html#the-app-controller
 */
class AppController extends Controller
{
    /**
     * Initialization hook method.
     *
     * Use this method to add common initialization code like loading components.
     *
     * e.g. `$this->loadComponent('FormProtection');`
     *
     * @return void
     */
    public function initialize(): void
    {
        parent::initialize();

        $this->loadComponent('Flash');
        $this->loadComponent('Authentication.Authentication', ['requireIdentity' => false]);
        if (file_exists(CONFIG . 'app_local.php')) {
            (new ApplicationSettings($this->db()))->applyRuntime();
        }

        /*
         * Enable the following component for recommended CakePHP form protection settings.
         * see https://book.cakephp.org/5/en/controllers/components/form-protection.html
         */
        //$this->loadComponent('FormProtection');
    }

    /**
     * Expose the current identity to the layout.
     *
     * @param \Cake\Event\EventInterface $event Event.
     * @return void
     */
    public function beforeRender(EventInterface $event): void
    {
        parent::beforeRender($event);
        $existingUser = $this->db()->execute('SELECT id FROM users LIMIT 1')->fetch('assoc');
        if ($existingUser) {
            $installed = $this->db()->execute('SELECT id FROM wiki_installation WHERE id = 1')->fetch('assoc');
            if (!$installed) {
                $this->db()->insert('wiki_installation', ['id' => 1, 'created' => gmdate('Y-m-d H:i:s')]);
            }
        }
        $currentUser = $this->currentUser();
        $this->set('currentUser', $currentUser);
        $workspaceWikis = [];
        $workspaceTree = [];
        $activeWikiId = 0;
        $requestedWikiId = $this->request->getParam('wikiId');
        if (is_string($requestedWikiId) || is_int($requestedWikiId)) {
            $activeWikiId = (int)$requestedWikiId;
        }
        if ($currentUser !== null || $activeWikiId > 0) {
            $access = $this->wikiAccess();
            $allWikis = $this->db()->execute('SELECT * FROM wikis ORDER BY name')->fetchAll('assoc');
            foreach ($allWikis as $wiki) {
                if ($access->can($wiki, 'read')) {
                    $workspaceWikis[] = $wiki;
                }
            }
            if ($activeWikiId > 0) {
                $wiki = $this->db()->execute(
                    'SELECT * FROM wikis WHERE id = ?',
                    [$activeWikiId],
                )->fetch('assoc');
                $canEditActiveWiki = $wiki !== false && $wiki !== null && $access->can($wiki, 'edit');
                $pages = $this->db()->execute(
                    'SELECT id, path, title, is_draft FROM wiki_pages
                    WHERE wiki_id = ? AND deleted = 0 ORDER BY path',
                    [$activeWikiId],
                )->fetchAll('assoc');
                if (!$canEditActiveWiki) {
                    $pages = array_values(array_filter(
                        $pages,
                        static fn(array $page): bool => !(bool)$page['is_draft'],
                    ));
                }
                foreach ($pages as $page) {
                    $segments = explode('/', (string)$page['path']);
                    array_pop($segments);
                    $pathParts = [];
                    foreach ($segments as $segment) {
                        $pathParts[] = $segment;
                        $folderPath = implode('/', $pathParts);
                        $existing = $this->db()->execute(
                            'SELECT id FROM wiki_folders WHERE wiki_id = ? AND path = ?',
                            [$activeWikiId, $folderPath],
                        )->fetch('assoc');
                        if (!$existing) {
                            $now = gmdate('Y-m-d H:i:s');
                            $this->db()->insert('wiki_folders', [
                                'wiki_id' => $activeWikiId,
                                'path' => $folderPath,
                                'name' => $segment,
                                'created' => $now,
                                'modified' => $now,
                            ]);
                        }
                    }
                }
                $workspaceTree = WikiTree::build($pages);
                $folders = $this->db()->execute(
                    'SELECT id, path, name FROM wiki_folders WHERE wiki_id = ? ORDER BY path',
                    [$activeWikiId],
                )->fetchAll('assoc');
                foreach ($folders as $folder) {
                    $this->mergeWorkspaceFolder($workspaceTree, $folder);
                }
                if ($wiki) {
                    $workspacePermissions = [
                        'create' => $access->can($wiki, 'create'),
                        'delete' => $access->can($wiki, 'delete'),
                        'edit' => $access->can($wiki, 'edit'),
                        'manage_wiki' => $access->can($wiki, 'manage_wiki'),
                    ];
                }
            }
        }
        $this->set(compact('workspaceWikis', 'workspaceTree', 'activeWikiId'));
        $this->set('workspacePermissions', $workspacePermissions ?? ['create' => false, 'delete' => false, 'edit' => false]);
        $controller = $this->request->getParam('controller');
        $action = $this->request->getParam('action');
        $adminScreen = $controller === 'Admin' ||
            in_array($controller, ['AdminSettings', 'AdminUpdates', 'GitSync', 'Users'], true);
        $this->set('adminScreen', $adminScreen);
        $this->set('adminUserCount', $this->db()->execute('SELECT COUNT(*) FROM users')->fetchColumn(0));
        $this->set(
            'accountScreen',
            $controller === 'AccountEmails' || ($controller === 'Accounts' && $action === 'login'),
        );
        if ($controller === 'AccountEmails' || ($controller === 'Accounts' && $action === 'login')) {
            $this->set('hideSidebar', true);
            $this->set('publicHeader', true);
        }
        $this->set(
            'wikiScreen',
            $controller === 'WikiPages' || ($controller === 'Wikis' && $action === 'view'),
        );
    }

    /**
     * Merge explicit folder records into the page-derived workspace tree.
     * @param array $tree
     * @param array $folder
     * @return void
     */
    private function mergeWorkspaceFolder(array &$tree, array $folder): void
    {
        $segments = explode('/', (string)$folder['path']);
        $cursorKeys = [];
        $cursor = &$tree;
        $pathParts = [];
        foreach ($segments as $segment) {
            $pathParts[] = $segment;
            $path = implode('/', $pathParts);
            $matchingIndex = null;
            foreach ($cursor as $index => $node) {
                if (is_array($node) && ($node['path'] ?? '') === $path) {
                    $matchingIndex = $index;
                    break;
                }
            }
            if ($matchingIndex === null) {
                $cursor[] = [
                    'name' => $segment,
                    'path' => $path,
                    'folder_id' => null,
                    'page' => null,
                    'children' => [],
                ];
                $matchingIndex = array_key_last($cursor);
            }
            if ($path === (string)$folder['path']) {
                $cursor[$matchingIndex]['folder_id'] = (int)$folder['id'];
                $cursor[$matchingIndex]['name'] = (string)$folder['name'];
            }
            $cursor = &$cursor[$matchingIndex]['children'];
        }
    }

    /** @return \Cake\Database\Connection */
    protected function db(): Connection
    {
        return ConnectionManager::get('default');
    }

    /** @return array|null */
    protected function currentUser(): ?array
    {
        $identity = $this->request->getAttribute('identity');
        if ($identity === null) {
            return null;
        }

        return [
            'id' => (int)$identity['id'],
            'username' => (string)$identity['username'],
            'first_name' => (string)($identity['first_name'] ?? ''),
            'last_name' => (string)($identity['last_name'] ?? ''),
            'is_admin' => (bool)$identity['is_admin'],
        ];
    }

    /** @return array */
    protected function requireAdmin(): array
    {
        $user = $this->currentUser();
        if (!$user || !$user['is_admin']) {
            throw new ForbiddenException('Administrator access is required.');
        }

        return $user;
    }

    /** @return \App\Service\WikiAccess */
    protected function wikiAccess(): WikiAccess
    {
        return new WikiAccess($this->db(), $this->currentUser());
    }

    /** @return bool */
    protected function sendAccountEmail(int $userId, string $purpose): bool
    {
        try {
            (new AccountEmail($this->db()))->send($userId, $purpose);

            return true;
        } catch (Throwable $exception) {
            Log::error('Account email delivery failed (' . $exception::class . '). Check mail and base URL settings.');

            return false;
        }
    }
}
