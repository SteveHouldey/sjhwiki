<?php
declare(strict_types=1);

namespace App\Service;

use Authentication\PasswordHasher\DefaultPasswordHasher;
use Cake\Database\Connection;
use Cake\Http\Exception\ForbiddenException;
use Cake\Http\Exception\NotFoundException;
use InvalidArgumentException;
use Laminas\Diactoros\Stream;
use Laminas\Diactoros\UploadedFile;
use PDOException;

class McpServer
{
    public const PROTOCOL_VERSION = '2025-06-18';

    /** @param \Cake\Database\Connection $db Database connection. */
    public function __construct(private Connection $db, private ?array $user)
    {
    }

    /** @return array */
    public function initialize(): array
    {
        return [
            'protocolVersion' => self::PROTOCOL_VERSION,
            'capabilities' => [
                'resources' => ['subscribe' => false, 'listChanged' => false],
                'tools' => ['listChanged' => false],
            ],
            'serverInfo' => ['name' => 'sjhwiki', 'version' => '1.0.0'],
            'instructions' => 'Wiki operations use the authenticated user permissions. ' .
                'Mutation tools are audited through normal revisions.',
        ];
    }

    /** @return array */
    public function tools(): array
    {
        return [
            'tools' => [
                $this->tool('wiki_list', 'List wikis readable by the current user.', [], true),
                $this->tool('wiki_search', 'Search readable wiki pages.', [
                    'query' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 100],
                ], true, ['query']),
                $this->tool('page_read', 'Read a wiki page by ID.', [
                    'wiki_id' => ['type' => 'integer'],
                    'page_id' => ['type' => 'integer'],
                ], true, ['wiki_id', 'page_id']),
                $this->tool('wiki_create', 'Create a wiki. Administrator only.', [
                    'name' => ['type' => 'string'],
                    'slug' => ['type' => 'string'],
                    'is_public' => ['type' => 'boolean'],
                ], false, ['name', 'slug']),
                $this->tool('wiki_update', 'Update wiki settings.', [
                    'wiki_id' => ['type' => 'integer'],
                    'name' => ['type' => 'string'],
                    'is_public' => ['type' => 'boolean'],
                ], false, ['wiki_id', 'name', 'is_public']),
                $this->tool('page_create', 'Create a page in a wiki.', [
                    'wiki_id' => ['type' => 'integer'],
                    'path' => ['type' => 'string'],
                    'title' => ['type' => 'string'],
                    'body' => ['type' => 'string'],
                    'content_format' => ['type' => 'string', 'enum' => ['html', 'markdown']],
                    'is_draft' => ['type' => 'boolean'],
                ], false, ['wiki_id', 'path', 'title', 'body']),
                $this->tool('page_update', 'Update an existing page using optimistic versioning.', [
                    'wiki_id' => ['type' => 'integer'],
                    'page_id' => ['type' => 'integer'],
                    'version' => ['type' => 'integer'],
                    'title' => ['type' => 'string'],
                    'body' => ['type' => 'string'],
                    'content_format' => ['type' => 'string', 'enum' => ['html', 'markdown']],
                    'is_draft' => ['type' => 'boolean'],
                ], false, ['wiki_id', 'page_id', 'version', 'title', 'body']),
                $this->tool('page_delete', 'Soft-delete a page and retain its history.', [
                    'wiki_id' => ['type' => 'integer'],
                    'page_id' => ['type' => 'integer'],
                    'version' => ['type' => 'integer'],
                ], false, ['wiki_id', 'page_id', 'version'], true),
                $this->tool('media_list', 'List images in a readable wiki.', [
                    'wiki_id' => ['type' => 'integer'],
                ], true, ['wiki_id']),
                $this->tool('media_upload', 'Upload a base64 encoded image.', [
                    'wiki_id' => ['type' => 'integer'],
                    'filename' => ['type' => 'string'],
                    'mime_type' => ['type' => 'string'],
                    'content_base64' => ['type' => 'string'],
                ], false, ['wiki_id', 'filename', 'content_base64']),
                $this->tool('media_delete', 'Delete an image. Requires page delete permission.', [
                    'wiki_id' => ['type' => 'integer'],
                    'media_id' => ['type' => 'integer'],
                ], false, ['wiki_id', 'media_id'], true),
                $this->tool('user_list', 'List users. Administrator only.', [], true),
                $this->tool('user_create', 'Create a user. Administrator only.', [
                    'username' => ['type' => 'string'],
                    'password' => ['type' => 'string'],
                    'email' => ['type' => 'string'],
                    'first_name' => ['type' => 'string'],
                    'last_name' => ['type' => 'string'],
                    'is_admin' => ['type' => 'boolean'],
                ], false, ['username', 'password']),
                $this->tool('user_update', 'Update user status or profile. Administrator only.', [
                    'user_id' => ['type' => 'integer'],
                    'active' => ['type' => 'boolean'],
                    'is_admin' => ['type' => 'boolean'],
                    'email' => ['type' => 'string'],
                    'first_name' => ['type' => 'string'],
                    'last_name' => ['type' => 'string'],
                    'password' => ['type' => 'string'],
                ], false, ['user_id'], true),
                $this->tool('role_list', 'List roles and permissions in a managed wiki.', [
                    'wiki_id' => ['type' => 'integer'],
                ], true, ['wiki_id']),
                $this->tool('role_upsert', 'Create or replace a wiki role and its members.', [
                    'wiki_id' => ['type' => 'integer'],
                    'role_id' => ['type' => 'integer'],
                    'name' => ['type' => 'string'],
                    'permissions' => ['type' => 'array', 'items' => ['type' => 'string']],
                    'member_ids' => ['type' => 'array', 'items' => ['type' => 'integer']],
                ], false, ['wiki_id', 'name', 'permissions', 'member_ids']),
                $this->tool('role_delete', 'Delete a wiki role.', [
                    'wiki_id' => ['type' => 'integer'],
                    'role_id' => ['type' => 'integer'],
                ], false, ['wiki_id', 'role_id'], true),
            ],
        ];
    }

    /** @return array */
    public function resources(): array
    {
        $resources = [];
        $access = new WikiAccess($this->db, $this->user);
        $wikis = $this->db->execute('SELECT * FROM wikis ORDER BY name')->fetchAll('assoc');
        foreach ($wikis as $wiki) {
            if (!$access->can($wiki, 'read')) {
                continue;
            }
            $pages = $this->db->execute(
                'SELECT id, title, path, modified, is_draft FROM wiki_pages
                 WHERE wiki_id = ? AND deleted = 0 AND (is_draft = 0 OR ? = 1) ORDER BY path',
                [(int)$wiki['id'], $access->can($wiki, 'edit') ? 1 : 0],
            )->fetchAll('assoc');
            foreach ($pages as $page) {
                $resources[] = [
                    'uri' => 'wiki://' . $wiki['id'] . '/pages/' . $page['id'],
                    'name' => (string)$page['title'],
                    'title' => (string)$page['title'],
                    'description' => sprintf('%s / %s', $wiki['name'], $page['path']),
                    'mimeType' => 'text/html',
                ];
            }
        }

        return ['resources' => $resources];
    }

    /** @return array */
    public function readResource(string $uri): array
    {
        if (!preg_match('#\Awiki://([0-9]+)/pages/([0-9]+)\z#D', $uri, $matches)) {
            throw new InvalidArgumentException('Unsupported resource URI.');
        }
        $page = $this->page((int)$matches[1], (int)$matches[2]);

        return [
            'contents' => [[
                'uri' => $uri,
                'mimeType' => 'text/html',
                'text' => RichText::render((string)$page['body'], (string)$page['content_format']),
            ]],
        ];
    }

    /** @return array */
    public function call(string $name, array $arguments): array
    {
        $result = match ($name) {
            'wiki_list' => $this->listWikis(),
            'wiki_search' => $this->search($this->string($arguments, 'query')),
            'page_read' => $this->pageResult($this->int($arguments, 'wiki_id'), $this->int($arguments, 'page_id')),
            'wiki_create' => $this->createWiki($arguments),
            'wiki_update' => $this->updateWiki($arguments),
            'page_create' => $this->createPage($arguments),
            'page_update' => $this->updatePage($arguments),
            'page_delete' => $this->deletePage($arguments),
            'media_list' => $this->listMedia($this->int($arguments, 'wiki_id')),
            'media_upload' => $this->uploadMedia($arguments),
            'media_delete' => $this->deleteMedia($arguments),
            'user_list' => $this->listUsers(),
            'user_create' => $this->createUser($arguments),
            'user_update' => $this->updateUser($arguments),
            'role_list' => $this->listRoles($this->int($arguments, 'wiki_id')),
            'role_upsert' => $this->upsertRole($arguments),
            'role_delete' => $this->deleteRole($arguments),
            default => throw new InvalidArgumentException('Unknown MCP tool: ' . $name),
        };

        return [
            'content' => [[
                'type' => 'text',
                'text' => json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            ]],
            'structuredContent' => $result,
            'isError' => false,
        ];
    }

    /** @return array */
    private function listWikis(): array
    {
        $access = new WikiAccess($this->db, $this->user);
        $wikis = [];
        foreach ($this->db->execute('SELECT * FROM wikis ORDER BY name')->fetchAll('assoc') as $wiki) {
            if ($access->can($wiki, 'read')) {
                $wiki['is_public'] = (bool)$wiki['is_public'];
                $wikis[] = $wiki;
            }
        }

        return ['wikis' => $wikis];
    }

    /** @return array */
    private function search(string $query): array
    {
        if (mb_strlen($query) > 100) {
            throw new InvalidArgumentException('The search query must be at most 100 characters.');
        }
        $term = '%' . mb_strtolower(trim($query)) . '%';
        $access = new WikiAccess($this->db, $this->user);
        $results = [];
        $rows = $this->db->execute(
            'SELECT p.id, p.wiki_id, p.title, p.path, p.modified, p.is_draft,
             w.name AS wiki_name, w.is_public
             FROM wiki_pages p INNER JOIN wikis w ON w.id = p.wiki_id
             WHERE p.deleted = 0
             AND (LOWER(p.title) LIKE ? OR LOWER(p.path) LIKE ? OR LOWER(p.body) LIKE ?)
             ORDER BY w.name, p.path LIMIT 100',
            [$term, $term, $term],
        )->fetchAll('assoc');
        foreach ($rows as $row) {
            $wiki = ['id' => $row['wiki_id'], 'is_public' => $row['is_public']];
            if (
                $access->can($wiki, 'read') &&
                (!(bool)$row['is_draft'] || $access->can($wiki, 'edit'))
            ) {
                $results[] = $row;
            }
        }

        return ['results' => $results];
    }

    /** @return array */
    private function pageResult(int $wikiId, int $pageId): array
    {
        return ['page' => $this->page($wikiId, $pageId)];
    }

    /** @return array */
    private function createWiki(array $arguments): array
    {
        $this->admin();
        $name = PageWriter::title($arguments['name'] ?? null);
        $slug = $this->string($arguments, 'slug');
        if (!preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/D', $slug) || strlen($slug) > 100) {
            throw new InvalidArgumentException('Use lowercase letters, numbers and hyphens for the wiki slug.');
        }
        if ($this->db->execute('SELECT id FROM wikis WHERE slug = ?', [$slug])->fetch('assoc')) {
            throw new InvalidArgumentException('That wiki slug is already in use.');
        }
        $now = gmdate('Y-m-d H:i:s');
        $result = $this->db->insert('wikis', [
            'name' => $name,
            'slug' => $slug,
            'is_public' => (int)($arguments['is_public'] ?? false),
            'created' => $now,
            'modified' => $now,
        ]);

        return ['wiki_id' => (int)$result->lastInsertId('wikis')];
    }

    /** @return array */
    private function updateWiki(array $arguments): array
    {
        $wiki = $this->accessibleWiki($this->int($arguments, 'wiki_id'), 'manage_wiki');
        $name = PageWriter::title($arguments['name'] ?? null);
        $updated = $this->db->update('wikis', [
            'name' => $name,
            'is_public' => (int)$this->bool($arguments, 'is_public'),
            'modified' => gmdate('Y-m-d H:i:s'),
        ], ['id' => (int)$wiki['id']]);

        return ['updated' => $updated->rowCount() === 1];
    }

    /** @return array */
    private function createPage(array $arguments): array
    {
        $wikiId = $this->int($arguments, 'wiki_id');
        $this->accessibleWiki($wikiId, 'create');
        WikiEditorModes::validate('visual', new ApplicationSettings($this->db));
        $path = PageWriter::path($arguments['path'] ?? null);
        $title = PageWriter::title($arguments['title'] ?? null);
        $format = $arguments['content_format'] ?? 'html';
        $body = $this->body($arguments['body'] ?? null, $format);
        if ($this->db->execute('SELECT id FROM wiki_pages WHERE wiki_id = ? AND path = ?', [$wikiId, $path])->fetch()) {
            throw new InvalidArgumentException('This path is already used, including by deleted pages.');
        }
        $id = (new PageWriter($this->db))->create(
            $wikiId,
            $this->authenticated()['id'],
            $path,
            $title,
            $body,
            $this->optionalBool($arguments, 'is_draft'),
        );

        return ['page_id' => $id, 'version' => 1];
    }

    /** @return array */
    private function updatePage(array $arguments): array
    {
        $wikiId = $this->int($arguments, 'wiki_id');
        $this->accessibleWiki($wikiId, 'edit');
        $page = $this->pageRow($wikiId, $this->int($arguments, 'page_id'));
        $format = $arguments['content_format'] ?? ($page['content_format'] ?? 'html');
        (new PageWriter($this->db))->change(
            $page,
            $this->authenticated()['id'],
            PageWriter::title($arguments['title'] ?? null),
            $this->body($arguments['body'] ?? null, $format),
            'edit',
            $this->int($arguments, 'version'),
            'html',
            $this->optionalBool($arguments, 'is_draft', (bool)$page['is_draft']),
        );

        return ['page_id' => (int)$page['id'], 'version' => (int)$page['version'] + 1];
    }

    /** @return array */
    private function deletePage(array $arguments): array
    {
        $wikiId = $this->int($arguments, 'wiki_id');
        $this->accessibleWiki($wikiId, 'delete');
        $page = $this->pageRow($wikiId, $this->int($arguments, 'page_id'));
        (new PageWriter($this->db))->change(
            $page,
            $this->authenticated()['id'],
            $page['title'],
            $page['body'],
            'delete',
            $this->int($arguments, 'version'),
            $page['content_format'],
        );

        return ['deleted' => true, 'page_id' => (int)$page['id']];
    }

    /** @return array */
    private function listMedia(int $wikiId): array
    {
        $this->accessibleWiki($wikiId, 'read');
        $media = $this->db->execute(
            'SELECT id, wiki_id, mime_type, file_size, extension, created FROM wiki_media
             WHERE wiki_id = ? ORDER BY id DESC',
            [$wikiId],
        )->fetchAll('assoc');

        return ['media' => $media];
    }

    /** @return array */
    private function uploadMedia(array $arguments): array
    {
        $wiki = $this->accessibleWiki($this->int($arguments, 'wiki_id'), 'read');
        $access = new WikiAccess($this->db, $this->user);
        if (!$access->can($wiki, 'create') && !$access->can($wiki, 'edit')) {
            throw new ForbiddenException('You do not have permission to upload images.');
        }
        $bytes = base64_decode($this->string($arguments, 'content_base64'), true);
        if ($bytes === false || $bytes === '') {
            throw new InvalidArgumentException('content_base64 is not valid base64 data.');
        }
        $stream = new Stream('php://temp', 'r+');
        $stream->write($bytes);
        $stream->rewind();
        $upload = new UploadedFile(
            $stream,
            strlen($bytes),
            UPLOAD_ERR_OK,
            $this->string($arguments, 'filename'),
            $arguments['mime_type'] ?? null,
        );
        $media = (new MediaStorage($this->db))->store(
            (int)$wiki['id'],
            $this->authenticated()['id'],
            $upload,
        );

        return ['media' => $media];
    }

    /** @return array */
    private function deleteMedia(array $arguments): array
    {
        $wikiId = $this->int($arguments, 'wiki_id');
        $this->accessibleWiki($wikiId, 'delete');
        $media = $this->db->execute(
            'SELECT * FROM wiki_media WHERE id = ? AND wiki_id = ?',
            [$this->int($arguments, 'media_id'), $wikiId],
        )->fetch('assoc');
        if (!$media) {
            throw new NotFoundException('Media not found.');
        }
        (new MediaStorage($this->db))->delete($media);

        return ['deleted' => true, 'media_id' => (int)$media['id']];
    }

    /** @return array */
    private function listUsers(): array
    {
        $this->admin();
        $users = $this->db->execute(
            'SELECT id, username, first_name, last_name, email, email_verified, is_admin, active, created
             FROM users ORDER BY username',
        )->fetchAll('assoc');

        return ['users' => $users];
    }

    /** @return array */
    private function createUser(array $arguments): array
    {
        $this->admin();
        $username = AccountInput::username($arguments['username'] ?? null);
        $email = !isset($arguments['email']) || $arguments['email'] === ''
            ? null
            : AccountInput::email($arguments['email']);
        $password = AccountInput::password($arguments['password'] ?? null);
        $duplicate = $this->db->execute(
            'SELECT id FROM users WHERE username = ? OR (? IS NOT NULL AND email = ?)',
            [$username, $email, $email],
        )->fetch('assoc');
        if ($duplicate) {
            throw new InvalidArgumentException('Username or email is already in use.');
        }
        $now = gmdate('Y-m-d H:i:s');
        $result = $this->db->insert('users', [
            'username' => $username,
            'email' => $email,
            'first_name' => isset($arguments['first_name'])
                ? AccountInput::name($arguments['first_name'], 'First name')
                : 'Member',
            'last_name' => isset($arguments['last_name'])
                ? AccountInput::name($arguments['last_name'], 'Last name')
                : 'Member',
            'password' => (new DefaultPasswordHasher())->hash($password),
            'is_admin' => (int)$this->optionalBool($arguments, 'is_admin'),
            'active' => 1,
            'created' => $now,
            'modified' => $now,
        ]);

        return ['user_id' => (int)$result->lastInsertId('users')];
    }

    /** @return array */
    private function updateUser(array $arguments): array
    {
        $current = $this->admin();
        $userId = $this->int($arguments, 'user_id');
        $user = $this->db->execute('SELECT * FROM users WHERE id = ?', [$userId])->fetch('assoc');
        if (!$user) {
            throw new NotFoundException('User not found.');
        }
        if (
            $current['id'] === $userId && (
                (array_key_exists('active', $arguments) && !$this->bool($arguments, 'active')) ||
                (array_key_exists('is_admin', $arguments) && !$this->bool($arguments, 'is_admin'))
            )
        ) {
            throw new ForbiddenException('You cannot disable or remove your own administrator access.');
        }
        $changes = ['modified' => gmdate('Y-m-d H:i:s')];
        foreach (['active' => 'active', 'is_admin' => 'is_admin'] as $source => $target) {
            if (array_key_exists($source, $arguments)) {
                $changes[$target] = (int)$this->bool($arguments, $source);
            }
        }
        if (array_key_exists('first_name', $arguments)) {
            $changes['first_name'] = AccountInput::name($arguments['first_name'], 'First name');
        }
        if (array_key_exists('last_name', $arguments)) {
            $changes['last_name'] = AccountInput::name($arguments['last_name'], 'Last name');
        }
        if (array_key_exists('email', $arguments)) {
            $changes['email'] = $arguments['email'] === '' ? null : AccountInput::email($arguments['email']);
            if ($changes['email'] === null && $user['verification_required']) {
                throw new InvalidArgumentException('Registered accounts must have an email address.');
            }
            if ($changes['email'] !== $user['email']) {
                $changes['email_verified'] = null;
            }
        }
        $revoke = array_key_exists('password', $arguments) ||
            array_key_exists('email', $arguments) ||
            (($changes['active'] ?? (int)$user['active']) === 0);
        if (array_key_exists('password', $arguments)) {
            $changes['password'] = (new DefaultPasswordHasher())->hash(
                AccountInput::password($arguments['password']),
            );
        }
        try {
            $this->db->transactional(function () use ($changes, $revoke, $userId): void {
                if ($revoke) {
                    $this->db->execute('UPDATE users SET auth_version = auth_version + 1 WHERE id = ?', [$userId]);
                    $this->db->delete('mcp_tokens', ['user_id' => $userId]);
                }
                $this->db->update('users', $changes, ['id' => $userId]);
            });
        } catch (PDOException $exception) {
            throw new InvalidArgumentException('Username or email is already in use.');
        }

        return ['updated' => true, 'user_id' => $userId];
    }

    /** @return array */
    private function listRoles(int $wikiId): array
    {
        $this->accessibleWiki($wikiId, 'manage_roles');
        $roles = $this->db->execute(
            'SELECT r.id, r.name FROM wiki_roles r WHERE r.wiki_id = ? ORDER BY r.name',
            [$wikiId],
        )->fetchAll('assoc');
        foreach ($roles as &$role) {
            $role['permissions'] = array_column($this->db->execute(
                'SELECT permission FROM wiki_role_permissions WHERE wiki_role_id = ? ORDER BY permission',
                [(int)$role['id']],
            )->fetchAll('assoc'), 'permission');
            $role['member_ids'] = array_map(
                'intval',
                array_column($this->db->execute(
                    'SELECT user_id FROM wiki_role_members WHERE wiki_role_id = ? ORDER BY user_id',
                    [(int)$role['id']],
                )->fetchAll('assoc'), 'user_id'),
            );
        }

        return ['roles' => $roles];
    }

    /** @return array */
    private function upsertRole(array $arguments): array
    {
        $wikiId = $this->int($arguments, 'wiki_id');
        $this->accessibleWiki($wikiId, 'manage_roles');
        $name = PageWriter::title($arguments['name'] ?? null);
        if (mb_strlen($name) > 100) {
            throw new InvalidArgumentException('The role name must be at most 100 characters.');
        }
        $permissions = $this->strings($arguments, 'permissions');
        $members = $this->ints($arguments, 'member_ids');
        foreach ($permissions as $permission) {
            if (!isset(WikiAccess::PERMISSIONS[$permission])) {
                throw new InvalidArgumentException('Invalid permission: ' . $permission);
            }
        }
        if ($permissions && !in_array('read', $permissions, true)) {
            throw new InvalidArgumentException('Roles with permissions must include read access.');
        }
        foreach ($members as $member) {
            if (!$this->db->execute('SELECT id FROM users WHERE id = ?', [$member])->fetch('assoc')) {
                throw new InvalidArgumentException('Role member does not exist: ' . $member);
            }
        }
        $roleId = isset($arguments['role_id']) ? $this->int($arguments, 'role_id') : null;
        $duplicate = $this->db->execute(
            'SELECT id FROM wiki_roles WHERE wiki_id = ? AND name = ? AND (? IS NULL OR id != ?)',
            [$wikiId, $name, $roleId, $roleId],
        )->fetch('assoc');
        if ($duplicate) {
            throw new InvalidArgumentException('That role name is already in use.');
        }
        $this->db->transactional(function () use ($wikiId, $roleId, $name, $permissions, $members): void {
            if ($roleId === null) {
                $roleId = (int)$this->db->insert('wiki_roles', ['wiki_id' => $wikiId, 'name' => $name])
                    ->lastInsertId('wiki_roles');
            } else {
                $role = $this->db->execute(
                    'SELECT id FROM wiki_roles WHERE id = ? AND wiki_id = ?',
                    [$roleId, $wikiId],
                )->fetch('assoc');
                if (!$role) {
                    throw new NotFoundException('Role not found.');
                }
                $this->db->update('wiki_roles', ['name' => $name], ['id' => $roleId, 'wiki_id' => $wikiId]);
            }
            $this->db->delete('wiki_role_permissions', ['wiki_role_id' => $roleId]);
            $this->db->delete('wiki_role_members', ['wiki_role_id' => $roleId]);
            foreach (array_unique($permissions) as $permission) {
                $this->db->insert('wiki_role_permissions', [
                    'wiki_role_id' => $roleId,
                    'permission' => $permission,
                ]);
            }
            foreach (array_unique($members) as $member) {
                $this->db->insert('wiki_role_members', ['wiki_role_id' => $roleId, 'user_id' => $member]);
            }
        });

        return ['saved' => true];
    }

    /** @return array */
    private function deleteRole(array $arguments): array
    {
        $wikiId = $this->int($arguments, 'wiki_id');
        $this->accessibleWiki($wikiId, 'manage_roles');
        $deleted = $this->db->delete('wiki_roles', [
            'id' => $this->int($arguments, 'role_id'),
            'wiki_id' => $wikiId,
        ]);
        if ($deleted->rowCount() !== 1) {
            throw new NotFoundException('Role not found.');
        }

        return ['deleted' => true];
    }

    /** @return array */
    private function accessibleWiki(int $wikiId, string $permission): array
    {
        $access = new WikiAccess($this->db, $this->user);
        $wiki = $access->wiki($wikiId);
        $access->require($wiki, $permission);

        return $wiki;
    }

    /** @return array */
    private function page(int $wikiId, int $pageId): array
    {
        $wiki = $this->accessibleWiki($wikiId, 'read');
        $page = $this->pageRow($wikiId, $pageId);
        if ($page['is_draft'] && !(new WikiAccess($this->db, $this->user))->can($wiki, 'edit')) {
            throw new NotFoundException('Page not found.');
        }

        return $page;
    }

    /** @return array */
    private function pageRow(int $wikiId, int $pageId): array
    {
        $page = $this->db->execute(
            'SELECT * FROM wiki_pages WHERE id = ? AND wiki_id = ? AND deleted = 0',
            [$pageId, $wikiId],
        )->fetch('assoc');
        if (!$page) {
            throw new NotFoundException('Page not found.');
        }

        return $page;
    }

    /** @return array */
    private function admin(): array
    {
        $user = $this->authenticated();
        if (!$user['is_admin']) {
            throw new ForbiddenException('Administrator access is required.');
        }

        return $user;
    }

    /** @return array */
    private function authenticated(): array
    {
        if (!$this->user) {
            throw new ForbiddenException('Authentication is required.');
        }

        return $this->user;
    }

    /** @return string */
    private function body(mixed $body, mixed $format): string
    {
        if (!is_string($body) || strlen($body) > 60000 || mb_check_encoding($body, 'UTF-8') === false) {
            throw new InvalidArgumentException('The page body must be valid UTF-8 and at most 60,000 bytes.');
        }
        if ($format === 'markdown') {
            return RichText::markdown($body);
        }
        if ($format !== 'html') {
            throw new InvalidArgumentException('content_format must be html or markdown.');
        }

        return PageWriter::body($body);
    }

    /** @return array */
    private function tool(
        string $name,
        string $description,
        array $properties,
        bool $readOnly,
        array $required = [],
        bool $destructive = false,
    ): array {
        return [
            'name' => $name,
            'description' => $description,
            'inputSchema' => [
                'type' => 'object',
                'properties' => $properties,
                'required' => $required,
                'additionalProperties' => false,
            ],
            'annotations' => [
                'readOnlyHint' => $readOnly,
                'destructiveHint' => $destructive,
                'idempotentHint' => $readOnly || $name === 'wiki_update' || $name === 'role_upsert',
                'openWorldHint' => false,
            ],
        ];
    }

    /** @return int */
    private function int(array $arguments, string $key): int
    {
        if (!isset($arguments[$key]) || !is_int($arguments[$key]) || $arguments[$key] < 1) {
            throw new InvalidArgumentException($key . ' must be a positive integer.');
        }

        return $arguments[$key];
    }

    /** @return string */
    private function string(array $arguments, string $key): string
    {
        if (!isset($arguments[$key]) || !is_string($arguments[$key]) || trim($arguments[$key]) === '') {
            throw new InvalidArgumentException($key . ' must be a non-empty string.');
        }

        return trim($arguments[$key]);
    }

    /** @return bool */
    private function bool(array $arguments, string $key): bool
    {
        if (!array_key_exists($key, $arguments) || !is_bool($arguments[$key])) {
            throw new InvalidArgumentException($key . ' must be a boolean.');
        }

        return $arguments[$key];
    }

    /** @return bool */
    private function optionalBool(array $arguments, string $key, bool $default = false): bool
    {
        if (!array_key_exists($key, $arguments)) {
            return $default;
        }

        return $this->bool($arguments, $key);
    }

    /** @return array<int, string> */
    private function strings(array $arguments, string $key): array
    {
        $values = $arguments[$key] ?? null;
        if (!is_array($values) || array_filter($values, 'is_string') !== $values) {
            throw new InvalidArgumentException($key . ' must be an array of strings.');
        }

        return array_values($values);
    }

    /** @return array<int, int> */
    private function ints(array $arguments, string $key): array
    {
        $values = $arguments[$key] ?? null;
        if (!is_array($values) || array_filter($values, 'is_int') !== $values) {
            throw new InvalidArgumentException($key . ' must be an array of integers.');
        }

        return array_values($values);
    }
}
