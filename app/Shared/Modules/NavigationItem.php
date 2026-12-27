<?php

declare(strict_types=1);

namespace App\Shared\Modules;

final readonly class NavigationItem
{
    /**
     * @param  string  $icon  A key of resources/js/lib/icons.ts
     */
    public function __construct(
        public string $title,
        public string $route,
        public string $permission,
        public string $icon = 'box',
    ) {}
}
