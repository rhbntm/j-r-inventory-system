<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Widget;

class AutoRefreshWidget extends Widget
{
    protected static string $view = 'filament.widgets.auto-refresh-widget';
    protected int | string | array $columnSpan = 'full';
}
