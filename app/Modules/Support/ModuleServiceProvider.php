<?php

declare(strict_types=1);

namespace App\Modules\Support;

use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Base class for every module service provider.
 *
 * Each module lives in app/Modules/<Name> and may define optional route
 * files under routes/: public.php, auth.php, app.php and admin.php.
 * This base class loads any existing file inside its matching route
 * group so modules never wire the framework plumbing themselves.
 *
 * Modules talk to each other only through public Actions, Contracts,
 * Events and DTOs/Enums; they must never reach into another module's
 * Http, Jobs, Listeners, Services or Policies layers (enforced by the
 * architecture tests).
 */
abstract class ModuleServiceProvider extends ServiceProvider
{
    /**
     * Route groups a module may define. Later sections extend the
     * middleware stacks: S07/S08 add auth + shop guards to "app",
     * S19 adds the admin guard to "admin".
     *
     * @return array<string, array{prefix: string, name: string, middleware: array<int, string>}>
     */
    protected function routeGroups(): array
    {
        return [
            'public' => [
                'prefix' => '/',
                'name' => 'public.',
                'middleware' => ['web'],
            ],
            'auth' => [
                'prefix' => '/',
                'name' => 'auth.',
                'middleware' => ['web'],
            ],
            'app' => [
                'prefix' => 'app',
                'name' => 'app.',
                // The authenticated app shell (S07 4.7 / S08 4.1):
                // session auth, the blocked check, the must-change-
                // password gate, cross-device session invalidation,
                // then the current shop and its usability gate.
                'middleware' => [
                    'web',
                    'auth',
                    'user.active',
                    'password.fresh',
                    AuthenticateSession::class,
                    'shop.member',
                    'shop.active',
                ],
            ],
            'admin' => [
                'prefix' => (string) config('joorsa.admin.path'),
                'name' => 'admin.',
                'middleware' => ['web'],
            ],
        ];
    }

    public function boot(): void
    {
        $this->loadModuleRoutes();
    }

    /**
     * Load every existing routes/{group}.php file of this module into
     * its matching route group.
     */
    protected function loadModuleRoutes(): void
    {
        $directory = app_path('Modules/'.$this->moduleName().'/routes');

        if (! is_dir($directory)) {
            return;
        }

        foreach ($this->routeGroups() as $group => $definition) {
            $file = $directory.'/'.$group.'.php';

            if (! is_file($file)) {
                continue;
            }

            Route::name($definition['name'])
                ->prefix($definition['prefix'])
                ->middleware($definition['middleware'])
                ->group($file);
        }
    }

    /**
     * The module name, matching its directory under app/Modules.
     */
    abstract protected function moduleName(): string;
}
