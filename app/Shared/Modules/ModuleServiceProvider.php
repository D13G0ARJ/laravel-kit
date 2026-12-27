<?php

declare(strict_types=1);

namespace App\Shared\Modules;

use App\Shared\Idempotency\EnsureIdempotency;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use ReflectionClass;

/**
 * Base of every module: loads its routes, migrations and policies, and
 * announces its permissions and menu entries. Adding a module never requires
 * editing a shared file.
 */
abstract class ModuleServiceProvider extends ServiceProvider
{
    /**
     * Permissions the module declares, mapped to the roles that get them.
     *
     * @return list<PermissionDefinition>
     */
    abstract public function permissions(): array;

    /**
     * @return list<NavigationItem>
     */
    abstract public function navigation(): array;

    /**
     * @return array<class-string, class-string>
     */
    protected function policies(): array
    {
        return [];
    }

    public function register(): void
    {
        $this->app->singletonIf(ModuleRegistry::class);
    }

    public function boot(ModuleRegistry $registry): void
    {
        $registry->add($this);

        foreach ($this->policies() as $model => $policy) {
            Gate::policy($model, $policy);
        }

        $path = $this->modulePath();

        if (is_dir($path.'/Database/Migrations')) {
            $this->loadMigrationsFrom($path.'/Database/Migrations');
        }

        if (is_file($path.'/Routes/web.php') && ! $this->app->routesAreCached()) {
            Route::middleware(['web', 'auth', 'verified', EnsureIdempotency::class])->group($path.'/Routes/web.php');
        }
    }

    private function modulePath(): string
    {
        return dirname((string) (new ReflectionClass($this))->getFileName());
    }
}
