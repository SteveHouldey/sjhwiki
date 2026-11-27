<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class AddWikiPageDrafts extends BaseMigration
{
    /** @return void */
    public function up(): void
    {
        if (!$this->table('wiki_pages')->hasColumn('is_draft')) {
            $this->execute('ALTER TABLE wiki_pages ADD COLUMN is_draft BOOLEAN NOT NULL DEFAULT 0');
        }
    }

    /** @return void */
    public function down(): void
    {
        throw new RuntimeException('This migration cannot be rolled back without losing draft states.');
    }
}
