<?php

use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;

// Every app/Modules/<Name>/<Name>ServiceProvider.php registers itself.
$modules = array_map(
    fn (string $path): string => 'App\\Modules\\'.basename($path).'\\'.basename($path).'ServiceProvider',
    glob(dirname(__DIR__).'/app/Modules/*', GLOB_ONLYDIR) ?: [],
);

return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    ...$modules,
];
