<?php
declare(strict_types=1);

namespace App\Command;

use App\Service\McpClient;
use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;
use InvalidArgumentException;
use Throwable;

class McpCallCommand extends Command
{
    /** @return \Cake\Console\ConsoleOptionParser */
    public function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        $parser
            ->setDescription('Call a remote Streamable HTTP MCP method.')
            ->addOption('url', ['help' => 'Remote MCP endpoint.', 'required' => true])
            ->addOption('method', ['help' => 'MCP method.', 'required' => true])
            ->addOption('params', ['help' => 'JSON object containing method parameters.', 'default' => '{}'])
            ->addOption('token', ['help' => 'Optional bearer token.']);

        return $parser;
    }

    /** @return int */
    public function execute(Arguments $args, ConsoleIo $io): int
    {
        try {
            $rawParams = $args->getOption('params');
            $json = is_string($rawParams) && $rawParams !== '' ? trim($rawParams) : '{}';
            $params = json_decode(
                $json,
                true,
                512,
                JSON_THROW_ON_ERROR,
            );
            if (!is_array($params) || !str_starts_with($json, '{')) {
                throw new InvalidArgumentException('The params option must be a JSON object.');
            }
            $token = $args->getOption('token');
            $result = (new McpClient())->call(
                (string)$args->getOption('url'),
                (string)$args->getOption('method'),
                $params,
                is_string($token) ? $token : null,
            );
            $io->out(json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

            return static::CODE_SUCCESS;
        } catch (Throwable $exception) {
            $io->error($exception->getMessage());

            return static::CODE_ERROR;
        }
    }
}
