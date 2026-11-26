<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class AddWikiFolders extends BaseMigration
{
    /** @return void */
    public function change(): void
    {
        $this->table('wiki_folders')
            ->addColumn('wiki_id', 'integer')
            ->addColumn('path', 'string', ['limit' => 190])
            ->addColumn('name', 'string', ['limit' => 255])
            ->addColumn('created', 'datetime')
            ->addColumn('modified', 'datetime')
            ->addIndex(['wiki_id', 'path'], ['unique' => true])
            ->addIndex(['wiki_id'])
            ->create();
    }
}
