<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Database\Connection;
use InvalidArgumentException;
use RuntimeException;

class McpTokens
{
    /** @param \Cake\Database\Connection $db Database connection. */
    public function __construct(private Connection $db)
    {
    }

    /** @return string */
    public function issue(int $userId, string $name, ?string $expires = null): string
    {
        $user = $this->db->execute(
            'SELECT id, active FROM users WHERE id = ?',
            [$userId],
        )->fetch('assoc');
        if (!$user || !$user['active']) {
            throw new InvalidArgumentException('Select an active user for the MCP token.');
        }
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 100) {
            throw new InvalidArgumentException('The token name must be between 1 and 100 characters.');
        }
        $token = 'sjhmcp_' . rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $this->db->insert('mcp_tokens', [
            'user_id' => $userId,
            'name' => $name,
            'token_hash' => hash('sha256', $token),
            'expires' => $expires,
            'created' => gmdate('Y-m-d H:i:s'),
        ]);

        return $token;
    }

    /** @return array|null */
    public function authenticate(string $token): ?array
    {
        if (!str_starts_with($token, 'sjhmcp_') || strlen($token) > 100) {
            return null;
        }
        $now = gmdate('Y-m-d H:i:s');
        $user = $this->db->execute(
            'SELECT u.id, u.username, u.first_name, u.last_name, u.is_admin, t.id AS token_id
             FROM mcp_tokens t INNER JOIN users u ON u.id = t.user_id
             WHERE t.token_hash = ? AND u.active = 1
             AND (u.verification_required = 0 OR u.email_verified IS NOT NULL)
             AND (t.expires IS NULL OR t.expires > ?)',
            [hash('sha256', $token), $now],
        )->fetch('assoc');
        if (!$user) {
            return null;
        }
        $this->db->update('mcp_tokens', ['last_used' => $now], ['id' => (int)$user['token_id']]);
        unset($user['token_id']);

        return $user;
    }

    /** @return void */
    public function revoke(int $tokenId): void
    {
        if ($this->db->delete('mcp_tokens', ['id' => $tokenId])->rowCount() !== 1) {
            throw new RuntimeException('MCP token not found.');
        }
    }
}
