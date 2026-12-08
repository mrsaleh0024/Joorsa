<?php

declare(strict_types=1);

namespace App\Modules\Identity;

use App\Modules\Identity\Contracts\PhoneVerifier;
use App\Modules\Identity\Contracts\ShopProvisioner;
use App\Modules\Identity\Drivers\NullPhoneVerifier;
use App\Modules\Identity\Drivers\NullShopProvisioner;
use App\Modules\Identity\Models\RecoveryCode;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\RecoveryCodes;
use App\Modules\Support\ModuleServiceProvider as BaseServiceProvider;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

class ModuleServiceProvider extends BaseServiceProvider
{
    protected function moduleName(): string
    {
        return 'Identity';
    }

    public function register(): void
    {
        $this->app->singleton(PhoneVerifier::class, NullPhoneVerifier::class);
        $this->app->singleton(ShopProvisioner::class, NullShopProvisioner::class);
        $this->app->singleton(RecoveryCodes::class);
    }

    public function boot(): void
    {
        parent::boot();

        // Audit subjects are morph aliases, never class names (S05).
        Relation::morphMap([
            'user' => User::class,
            'recovery_code' => RecoveryCode::class,
        ]);

        // Remember-me lasts REMEMBER_DAYS days (S07 3.3), not the
        // framework's default five years.
        Auth::guard('web')->setRememberDuration(
            (int) config('joorsa.auth.remember_days') * 24 * 60,
        );

        // A promised verifier must be a real one: production with
        // PHONE_VERIFICATION_ENABLED=true but the Null driver bound
        // fails boot instead of silently skipping verification
        // (S07 4.8).
        if (
            $this->app->isProduction()
            && config('joorsa.auth.phone_verification')
            // @phpstan-ignore instanceof.alwaysTrue (a real driver may replace the binding at runtime)
            && $this->app->make(PhoneVerifier::class) instanceof NullPhoneVerifier
        ) {
            throw new RuntimeException(
                'PHONE_VERIFICATION_ENABLED=true requires a real PhoneVerifier driver; the Null driver is bound.',
            );
        }

        // S07 without S08 is not deployable: production refuses to
        // boot with the Null shop provisioner bound (S07 4.1).
        if (
            $this->app->isProduction()
            // @phpstan-ignore instanceof.alwaysTrue (S08 replaces the binding at runtime)
            && $this->app->make(ShopProvisioner::class) instanceof NullShopProvisioner
        ) {
            throw new RuntimeException(
                'S07 is not deployable without S08: bind a real ShopProvisioner implementation.',
            );
        }
    }
}
