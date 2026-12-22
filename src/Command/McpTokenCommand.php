<?php
declare(strict_types=1);

namespace App\Command;

use App\Service\McpTokens;
use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;
use Cake\Datasource\ConnectionManager;
use Throwable;

class McpTokenCommand extends Command
{
    /** @return \Cake\Console\ConsoleOptionParser */
    public function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        $parser
            ->setDescription('Issue an MCP bearer token for an active wiki user.')
            ->addOption('user', ['help' => 'Username or numeric user ID.', 'required' => true])
            ->addOption('name', ['help' => 'Token label.', 'default' => 'MCP client'])
            ->addOption('expires', ['help' => 'Optional expiry date accepted by strtotime().']);

        return $parser;
    }

    /** @return int */
    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $db = ConnectionManager::get('default');
        $identifier = strtolower(trim((string)$args->getOption('user')));
        $user = $db->execute(
            'SELECT id FROM users WHERE LOWER(username) = ? OR CAST(id AS CHAR) = ?',
            [$identifier, $identifier],
        )->fetch('assoc');
        if (!$user) {
            $io->error('User not found.');

            return static::CODE_ERROR;
        }
        $expiry = $args->getOption('expires');
        $expires = null;
        if (is_string($expiry) && $expiry !== '') {
            $timestamp = strtotime($expiry);
            if ($timestamp === false || $timestamp <= time()) {
                $io->error('The expiry must be a future date.');

                return static::CODE_ERROR;
            }
            $expires = gmdate('Y-m-d H:i:s', $timestamp);
        }
        try {
            $name = $args->getOption('name');
            $token = (new McpTokens($db))->issue(
                (int)$user['id'],
                is_string($name) && $name !== '' ? $name : 'MCP client',
                $expires,
            );
        } catch (Throwable $exception) {
            $io->error($exception->getMessage());

            return static::CODE_ERROR;
        }
        $io->out('Token (shown once): ' . $token);

        return static::CODE_SUCCESS;
    }
}
