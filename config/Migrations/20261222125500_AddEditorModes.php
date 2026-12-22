<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class AddEditorModes extends BaseMigration
{
    /** @return void */
    public function up(): void
    {
        $this->table('wiki_pages')
            ->addColumn('editor_type', 'string', ['limit' => 20, 'default' => 'visual'])
            ->update();
        $this->table('wiki_page_revisions')
            ->addColumn('editor_type', 'string', ['limit' => 20, 'default' => 'visual'])
            ->update();

        $this->table('wiki_feedback')
            ->addColumn('wiki_id', 'integer')
            ->addColumn('wiki_page_id', 'integer')
            ->addColumn('user_id', 'integer', ['null' => true])
            ->addColumn('title', 'string', ['limit' => 160])
            ->addColumn('body', 'text')
            ->addColumn('status', 'string', ['limit' => 20, 'default' => 'open'])
            ->addColumn('votes', 'integer', ['default' => 0])
            ->addColumn('created', 'datetime')
            ->addForeignKey('wiki_id', 'wikis', 'id', ['delete' => 'CASCADE'])
            ->addForeignKey('wiki_page_id', 'wiki_pages', 'id', ['delete' => 'CASCADE'])
            ->addForeignKey('user_id', 'users', 'id', ['delete' => 'SET_NULL'])
            ->addIndex(['wiki_page_id', 'votes', 'created'])
            ->create();
    }

    /** @return void */
    public function down(): void
    {
        throw new RuntimeException('Editor mode migration cannot be rolled back without losing editor data.');
    }
}
