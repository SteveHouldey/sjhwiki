<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class AddUserNames extends BaseMigration
{
    /** @return void */
    public function change(): void
    {
        $this->table('users')
            ->addColumn('first_name', 'string', ['limit' => 100, 'null' => true])
            ->addColumn('last_name', 'string', ['limit' => 100, 'null' => true])
            ->update();
    }
}
