<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Widget;

class TimeWidget extends Widget
{
    protected string $view = 'filament.widgets.time-widget';
    protected static ?int $sort = -2;
}
