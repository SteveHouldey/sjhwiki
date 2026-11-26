<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class UpdateSignInImages extends BaseMigration
{
    /** @return void */
    public function change(): void
    {
        $this->execute(
            "UPDATE application_settings
             SET setting_value = '/img/sign-in-hero.png'
             WHERE setting_key = 'login_image'",
        );
        $this->execute(
            "UPDATE application_settings
             SET setting_value = '/img/register-hero.png'
             WHERE setting_key = 'register_image'",
        );
    }
}
