<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Blade;
use Webkul\Core\Facades\Core;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$application = require dirname(__DIR__, 2).'/bootstrap/app.php';
$application->make(Kernel::class)->bootstrap();

$core = Mockery::mock(core());
$core->shouldReceive('getConfigData')->andReturnUsing(fn (string $field) => match ($field) {
    'general.gdpr.cookie.enabled' => true,
    'general.gdpr.cookie.position' => 'center',
    'general.gdpr.cookie.static_block_identifier' => 'Your Cookie Preferences',
    'general.gdpr.cookie.description' => 'We use cookies to improve your experience and understand how visitors use this website. You can accept or reject optional cookies, or customise your preferences.',
    default => null,
});
Core::swap($core);
config(['session.secure' => false]);

echo Blade::render('<div id="app"><x-shop::layouts.cookie /></div>@stack("scripts")');

Mockery::close();
