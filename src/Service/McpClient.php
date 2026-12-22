<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Http\Client;
use RuntimeException;

class McpClient
{
    /** @param \Cake\Http\Client $http HTTP client. */
    public function __construct(private Client $http = new Client())
    {
    }

    /** @return array */
    public function call(string $url, string $method, array $params = [], ?string $token = null): array
    {
        $headers = [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json, text/event-stream',
        ];
        if ($token !== null && $token !== '') {
            $headers['Authorization'] = 'Bearer ' . $token;
        }
        $response = $this->http->post(
            $url,
            json_encode([
                'jsonrpc' => '2.0',
                'id' => 1,
                'method' => $method,
                'params' => $params,
            ], JSON_THROW_ON_ERROR),
            ['headers' => $headers],
        );
        $body = (string)$response->getBody();
        if (!$response->isOk()) {
            throw new RuntimeException('MCP server returned HTTP ' . $response->getStatusCode() . '.');
        }
        if (str_contains($response->getHeaderLine('Content-Type'), 'text/event-stream')) {
            $data = $this->eventStreamData($body);
        } else {
            $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        }
        if (!is_array($data)) {
            throw new RuntimeException('MCP server returned an invalid response.');
        }
        if (isset($data['error'])) {
            throw new RuntimeException((string)($data['error']['message'] ?? 'MCP request failed.'));
        }

        return is_array($data['result'] ?? null) ? $data['result'] : [];
    }

    /** @return array */
    private function eventStreamData(string $body): array
    {
        foreach (preg_split('/\r?\n/', $body) ?: [] as $line) {
            if (!str_starts_with($line, 'data:')) {
                continue;
            }
            $data = json_decode(trim(substr($line, 5)), true, 512, JSON_THROW_ON_ERROR);
            if (is_array($data)) {
                return $data;
            }
        }

        throw new RuntimeException('MCP server returned an empty event stream.');
    }
}
