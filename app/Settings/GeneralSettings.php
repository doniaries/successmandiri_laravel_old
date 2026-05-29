<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class GeneralSettings extends Settings
{
    public ?string $app_name = 'Sawit App';
    public ?string $app_version = '1.0.0';
    public ?string $app_creator = 'Don Borland';
    public ?string $app_logo = null;
    public ?string $changelog = null;

    public static function group(): string
    {
        return 'general';
    }
}
