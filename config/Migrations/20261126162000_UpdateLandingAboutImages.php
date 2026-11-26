<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class UpdateLandingAboutImages extends BaseMigration
{
    /** @return void */
    public function change(): void
    {
        $this->execute(
            "UPDATE application_settings
             SET setting_value = '/img/library-hero.png'
             WHERE setting_key IN ('landing_image', 'about_image')",
        );
    }
}
