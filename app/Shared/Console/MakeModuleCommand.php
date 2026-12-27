<?php

declare(strict_types=1);

namespace App\Shared\Console;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

/**
 * Creates a working module: table, form, permissions, menu entry and tests.
 */
final class MakeModuleCommand extends Command
{
    protected $signature = 'make:module
        {name : Plural, in English: Products}
        {--label= : Plural shown to the user: Productos}
        {--singular= : Singular shown to the user: Producto}';

    protected $description = 'Create a complete module with its screens and tests';

    /** Stub => destination. */
    private const array FILES = [
        'provider.php' => 'app/Modules/{Models}/{Models}ServiceProvider.php',
        'permission.php' => 'app/Modules/{Models}/Enums/{Model}Permission.php',
        'model.php' => 'app/Modules/{Models}/Models/{Model}.php',
        'data.php' => 'app/Modules/{Models}/Data/{Model}Data.php',
        'save.php' => 'app/Modules/{Models}/Actions/Save{Model}.php',
        'delete.php' => 'app/Modules/{Models}/Actions/Delete{Model}.php',
        'listing.php' => 'app/Modules/{Models}/Queries/{Model}Listing.php',
        'policy.php' => 'app/Modules/{Models}/Policies/{Model}Policy.php',
        'request.php' => 'app/Modules/{Models}/Http/Requests/Save{Model}Request.php',
        'controller.php' => 'app/Modules/{Models}/Http/Controllers/{Model}Controller.php',
        'routes.php' => 'app/Modules/{Models}/Routes/web.php',
        'migration.php' => 'app/Modules/{Models}/Database/Migrations/{timestamp}_create_{table}_table.php',
        'factory.php' => 'app/Modules/{Models}/Database/Factories/{Model}Factory.php',
        'types.ts' => 'resources/js/modules/{slug}/types.ts',
        'form.vue' => 'resources/js/modules/{slug}/{Model}FormModal.vue',
        'page.vue' => 'resources/js/pages/{slug}/Index.vue',
        'test.php' => 'tests/Feature/{Models}/{Models}Test.php',
    ];

    public function handle(Filesystem $files): int
    {
        $name = (string) $this->argument('name');

        if (preg_match('/^[A-Z][A-Za-z]+$/', $name) !== 1 || Str::plural($name) !== $name) {
            $this->error('Use a plural name in English and StudlyCase, such as Products.');

            return self::FAILURE;
        }

        $replacements = $this->replacements($name);

        if ($files->isDirectory(app_path("Modules/{$name}"))) {
            $this->error("The module {$name} already exists.");

            return self::FAILURE;
        }

        foreach (self::FILES as $stub => $destination) {
            $path = base_path(strtr($destination, $replacements));
            $files->ensureDirectoryExists(dirname($path));
            $files->put($path, strtr($files->get(base_path("stubs/module/{$stub}.stub")), $replacements));
            $this->line('  '.Str::after($path, base_path().DIRECTORY_SEPARATOR));
        }

        $this->info("Module {$name} created. Next:");
        $this->line('  php artisan migrate && php artisan permissions:sync && php artisan wayfinder:generate --with-form');

        return self::SUCCESS;
    }

    /**
     * @return array<string, string>
     */
    private function replacements(string $models): array
    {
        $model = Str::singular($models);

        return [
            '{Models}' => $models,
            '{Model}' => $model,
            '{model}' => Str::camel($model),
            '{table}' => Str::snake($models),
            '{slug}' => Str::kebab($models),
            '{param}' => Str::snake($model),
            '{Label}' => (string) ($this->option('label') ?? Str::headline($models)),
            '{Singular}' => (string) ($this->option('singular') ?? Str::headline($model)),
            '{timestamp}' => now()->format('Y_m_d_His'),
        ];
    }
}
