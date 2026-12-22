<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Service\McpTokens;
use Cake\Datasource\ConnectionManager;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

class McpControllerTest extends TestCase
{
    use IntegrationTestTrait;

    protected function setUp(): void
    {
        parent::setUp();
        ConnectionManager::get('test')->begin();
    }

    protected function tearDown(): void
    {
        ConnectionManager::get('test')->rollback();
        parent::tearDown();
    }

    public function testInitializeAndToolsAreAvailable(): void
    {
        $this->requestAsJson();
        $this->post('/mcp', json_encode([
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'initialize',
            'params' => [],
        ], JSON_THROW_ON_ERROR));

        $this->assertResponseOk();
        $body = json_decode((string)$this->_response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('sjhwiki', $body['result']['serverInfo']['name']);

        $this->requestAsJson();
        $this->post('/mcp', json_encode([
            'jsonrpc' => '2.0',
            'id' => 2,
            'method' => 'tools/list',
            'params' => [],
        ], JSON_THROW_ON_ERROR));
        $body = json_decode((string)$this->_response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $names = array_column($body['result']['tools'], 'name');
        $this->assertContains('wiki_search', $names);
        $this->assertContains('page_create', $names);
        $this->assertContains('user_update', $names);
    }

    public function testAnonymousResourcesExcludePrivateWikis(): void
    {
        $publicId = $this->wiki('MCP Public', 'mcp-public', true);
        $privateId = $this->wiki('MCP Private', 'mcp-private', false);
        $publicPage = $this->page($publicId, 'public-page', 'Public page');
        $this->page($privateId, 'private-page', 'Private page');

        $this->requestAsJson();
        $this->post('/mcp', json_encode([
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'resources/list',
            'params' => [],
        ], JSON_THROW_ON_ERROR));
        $body = json_decode((string)$this->_response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $uris = array_column($body['result']['resources'], 'uri');
        $this->assertContains('wiki://' . $publicId . '/pages/' . $publicPage, $uris);
        $this->assertNotContains('Private page', array_column($body['result']['resources'], 'name'));
    }

    public function testBearerTokenUsesUserPermissionsAndCanCreatePage(): void
    {
        $userId = $this->user('mcp-admin', true);
        $token = (new McpTokens(ConnectionManager::get('test')))->issue($userId, 'test client');
        $wikiId = $this->wiki('MCP Managed', 'mcp-managed', false);

        $this->mcpRequest($token, [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/call',
            'params' => [
                'name' => 'page_create',
                'arguments' => [
                    'wiki_id' => $wikiId,
                    'path' => 'docs/first',
                    'title' => 'First MCP page',
                    'body' => '<p>Created through MCP.</p>',
                    'content_format' => 'html',
                ],
            ],
        ]);

        $this->assertResponseOk();
        $body = json_decode((string)$this->_response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertFalse($body['result']['isError']);
        $pageId = $body['result']['structuredContent']['page_id'];
        $page = ConnectionManager::get('test')->execute(
            'SELECT title, body FROM wiki_pages WHERE id = ?',
            [$pageId],
        )->fetch('assoc');
        $this->assertSame('First MCP page', $page['title']);
        $this->assertStringContainsString('Created through MCP.', $page['body']);
    }

    public function testNonAdminCannotInvokeUserManagementTool(): void
    {
        $userId = $this->user('mcp-reader', false);
        $token = (new McpTokens(ConnectionManager::get('test')))->issue($userId, 'reader token');
        $this->mcpRequest($token, [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/call',
            'params' => ['name' => 'user_list', 'arguments' => []],
        ]);

        $body = json_decode((string)$this->_response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame(-32001, $body['error']['code']);
    }

    public function testInvalidBearerTokenIsRejected(): void
    {
        $this->mcpRequest('sjhmcp_invalid', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'initialize',
            'params' => [],
        ]);

        $this->assertResponseCode(401);
        $this->assertHeader('WWW-Authenticate', 'Bearer');
    }

    /** @return void */
    private function mcpRequest(string $token, array $request): void
    {
        $this->requestAsJson();
        $this->configRequest(['headers' => ['Authorization' => 'Bearer ' . $token]]);
        $this->post('/mcp', json_encode($request, JSON_THROW_ON_ERROR));
    }

    /** @return int */
    private function wiki(string $name, string $slug, bool $public): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $result = ConnectionManager::get('test')->insert('wikis', [
            'name' => $name,
            'slug' => $slug,
            'is_public' => (int)$public,
            'created' => $now,
            'modified' => $now,
        ]);

        return (int)$result->lastInsertId('wikis');
    }

    /** @return int */
    private function page(int $wikiId, string $path, string $title): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $result = ConnectionManager::get('test')->insert('wiki_pages', [
            'wiki_id' => $wikiId,
            'path' => $path,
            'title' => $title,
            'body' => '<p>Body</p>',
            'is_draft' => 0,
            'content_format' => 'html',
            'created' => $now,
            'modified' => $now,
        ]);

        return (int)$result->lastInsertId('wiki_pages');
    }

    /** @return int */
    private function user(string $username, bool $admin): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $result = ConnectionManager::get('test')->insert('users', [
            'username' => $username,
            'first_name' => 'MCP',
            'last_name' => 'Test',
            'password' => 'not-used',
            'is_admin' => (int)$admin,
            'active' => 1,
            'created' => $now,
            'modified' => $now,
        ]);

        return (int)$result->lastInsertId('users');
    }
}
