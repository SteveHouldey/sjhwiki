<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class AddPageImageSettings extends BaseMigration
{
    /** @return void */
    public function change(): void
    {
        $settings = [
            'landing_image' => '/img/library-hero.png',
            'about_image' => '/img/library-hero.png',
            'login_image' => '/img/sign-in-hero.png',
            'register_image' => '/img/register-hero.png',
        ];
        foreach ($settings as $key => $value) {
            $escaped = str_replace("'", "''", $value);
            $this->execute(
                "INSERT INTO application_settings (setting_key, setting_value, is_secret)
                 SELECT '" . $key . "', '" . $escaped . "', 0
                 WHERE NOT EXISTS
                 (SELECT 1 FROM application_settings WHERE setting_key = '" . $key . "')",
            );
        }
    }
}
