<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\McpServer;
use App\Service\McpTokens;
use Cake\Http\Exception\BadRequestException;
use Cake\Http\Exception\ConflictException;
use Cake\Http\Exception\ForbiddenException;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;
use Cake\Log\Log;
use InvalidArgumentException;
use JsonException;
use Throwable;

class McpController extends AppController
{
    /** @return \Cake\Http\Response */
    public function handle(): Response
    {
        $this->request->allowMethod(['post']);
        try {
            $user = $this->mcpUser();
            $body = (string)$this->request->getBody();
            $request = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($request)) {
                throw new BadRequestException('The MCP request must be a JSON-RPC object.');
            }
            if (array_is_list($request)) {
                $response = array_map(
                    fn(mixed $item): ?array => is_array($item)
                        ? $this->dispatch($item, $user)
                        : $this->error(null, -32600, 'Invalid Request'),
                    $request,
                );

                return $this->json(array_values(array_filter($response)));
            }
            $response = $this->dispatch($request, $user);

            return $response === null ? $this->response->withStatus(202)->withStringBody('') : $this->json($response);
        } catch (JsonException | BadRequestException $exception) {
            return $this->json($this->error(null, -32700, 'Parse error'));
        } catch (ForbiddenException $exception) {
            return $this->json($this->error(null, -32001, $exception->getMessage()))
                ->withStatus(401)
                ->withHeader('WWW-Authenticate', 'Bearer');
        }
    }

    /** @return array|null */
    private function dispatch(array $request, ?array $user): ?array
    {
        $id = $request['id'] ?? null;
        if (($request['jsonrpc'] ?? null) !== '2.0' || !is_string($request['method'] ?? null)) {
            return $this->error($id, -32600, 'Invalid Request');
        }
        if (($request['method'] ?? '') === 'notifications/initialized') {
            return null;
        }
        $params = $request['params'] ?? [];
        if (!is_array($params)) {
            return $this->error($id, -32602, 'Invalid params');
        }
        $server = new McpServer($this->db(), $user);
        try {
            $result = match ($request['method']) {
                'initialize' => $server->initialize(),
                'ping' => [],
                'tools/list' => $server->tools(),
                'tools/call' => $server->call(
                    (string)($params['name'] ?? ''),
                    is_array($params['arguments'] ?? null) ? $params['arguments'] : [],
                ),
                'resources/list' => $server->resources(),
                'resources/read' => $server->readResource((string)($params['uri'] ?? '')),
                'resources/templates/list' => ['resourceTemplates' => []],
                'prompts/list' => ['prompts' => []],
                'completion/complete' => ['completion' => ['values' => [], 'total' => 0, 'hasMore' => false]],
                default => throw new BadRequestException('Method not found.'),
            };

            return ['jsonrpc' => '2.0', 'id' => $id, 'result' => $result];
        } catch (ForbiddenException $exception) {
            return $this->error($id, -32001, $exception->getMessage());
        } catch (BadRequestException $exception) {
            return $this->error($id, -32601, $exception->getMessage());
        } catch (InvalidArgumentException $exception) {
            return $this->error($id, -32602, $exception->getMessage());
        } catch (NotFoundException $exception) {
            return $this->error($id, -32004, $exception->getMessage());
        } catch (ConflictException $exception) {
            return $this->error($id, -32009, $exception->getMessage());
        } catch (Throwable $exception) {
            Log::error('MCP request failed: ' . $exception->getMessage());

            return $this->error($id, -32603, 'Internal error');
        }
    }

    /** @return array|null */
    private function mcpUser(): ?array
    {
        $authorization = (string)$this->request->getHeaderLine('Authorization');
        if (preg_match('/\ABearer\s+(.+)\z/D', $authorization, $matches)) {
            $user = (new McpTokens($this->db()))->authenticate($matches[1]);
            if (!$user) {
                throw new ForbiddenException('The MCP bearer token is invalid or expired.');
            }

            return [
                'id' => (int)$user['id'],
                'username' => (string)$user['username'],
                'first_name' => (string)($user['first_name'] ?? ''),
                'last_name' => (string)($user['last_name'] ?? ''),
                'is_admin' => (bool)$user['is_admin'],
            ];
        }

        return $this->currentUser();
    }

    /** @return array */
    private function error(mixed $id, int $code, string $message): array
    {
        return ['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $code, 'message' => $message]];
    }

    /** @return \Cake\Http\Response */
    private function json(array $payload): Response
    {
        return $this->response
            ->withType('application/json')
            ->withHeader('MCP-Protocol-Version', McpServer::PROTOCOL_VERSION)
            ->withStringBody(json_encode($payload, JSON_THROW_ON_ERROR));
    }
}
