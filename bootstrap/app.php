<?php

declare(strict_types=1);

use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SpeculationRules;
use App\Modules\Identity\Http\Middleware\EnsurePasswordFresh;
use App\Modules\Identity\Http\Middleware\EnsureUserActive;
use App\Modules\Support\Exceptions\BusinessRuleException;
use App\Modules\Support\Exceptions\ErrorRenderer;
use App\Modules\Tenancy\Http\Middleware\EnsureShopActive;
use App\Modules\Tenancy\Http\Middleware\EnsureShopMember;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Validation\ValidationException;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        // HTTP routes are owned by the modules (app/Modules/*/routes).
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);

        // Identity middleware aliases (S07 4.7). 'guest' is the
        // framework's RedirectIfAuthenticated; both it and the auth
        // guard land on our own routes, never Laravel's defaults.
        $middleware->alias([
            'user.active' => EnsureUserActive::class,
            'password.fresh' => EnsurePasswordFresh::class,
            'shop.member' => EnsureShopMember::class,
            'shop.active' => EnsureShopActive::class,
        ]);

        // Middleware order for the /app shell (S08 4.1): the shop
        // middlewares run after the auth/user gates and before
        // route model binding, so bound models already live inside
        // the resolved current shop.
        $middleware->priority([
            HandlePrecognitiveRequests::class,
            StartSession::class,
            AddQueuedCookiesToResponse::class,
            AuthenticateSession::class,
            ShareErrorsFromSession::class,
            Authenticate::class,
            EnsureUserActive::class,
            EnsurePasswordFresh::class,
            EnsureShopMember::class,
            EnsureShopActive::class,
            ThrottleRequests::class,
            SubstituteBindings::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('auth.login'));
        $middleware->redirectUsersTo(fn () => route('app.home'));

        // Prefetch rules for authenticated app pages (S04 4.7);
        // skipped automatically for Save-Data clients.
        $middleware->web(append: [SpeculationRules::class]);

        // Trust proxies from TRUSTED_PROXIES (comma-separated) when
        // deployed behind nginx or a load balancer.
        $middleware->trustProxies(at: array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('TRUSTED_PROXIES', '')),
        ))));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Fetch clients identify themselves through X-Requested-With;
        // both get the JSON error contract of the central renderer.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->expectsJson()
                || $request->header('X-Requested-With') !== null,
        );

        // Every response shape comes from the central renderer
        // (S05 4.5); it returns null when the framework default is
        // the right answer (validation redirects, debug pages).
        $exceptions->render(
            fn (Throwable $e, Request $request) => app(ErrorRenderer::class)->render($e, $request),
        );

        // Expected, recoverable failures never hit the error log
        // (S05 4.5.5) — they are answered, not investigated.
        $exceptions->dontReport([
            AuthenticationException::class,
            AuthorizationException::class,
            BusinessRuleException::class,
            NotFoundHttpException::class,
            TooManyRequestsHttpException::class,
            TokenMismatchException::class,
            ValidationException::class,
        ]);
    })->create();
