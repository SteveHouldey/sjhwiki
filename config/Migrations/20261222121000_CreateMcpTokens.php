<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class CreateMcpTokens extends BaseMigration
{
    /** @return void */
    public function change(): void
    {
        $this->table('mcp_tokens')
            ->addColumn('user_id', 'integer')
            ->addColumn('name', 'string', ['limit' => 100])
            ->addColumn('token_hash', 'string', ['limit' => 64])
            ->addColumn('expires', 'datetime', ['null' => true])
            ->addColumn('last_used', 'datetime', ['null' => true])
            ->addColumn('created', 'datetime')
            ->addIndex(['token_hash'], ['unique' => true])
            ->addIndex(['user_id', 'expires'])
            ->addForeignKey('user_id', 'users', 'id', ['delete' => 'CASCADE'])
            ->create();
    }
}
