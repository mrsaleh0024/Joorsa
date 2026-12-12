<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Actions\RegenerateRecoveryCodes;
use App\Modules\Identity\Http\Requests\RegenerateCodesRequest;
use App\Modules\Identity\Support\RecoveryCodes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;

/**
 * The recovery codes pages (S07 4.3): the status/form page, the
 * one-time display and the regeneration endpoint. Raw codes exist
 * only inside one encrypted session flash
 * (recovery_codes.pending); the display page consumes it with
 * pull(), so a refresh or back-navigation finds nothing and
 * redirects to the account page — and every response is no-store.
 */
final class RecoveryCodesController
{
    public function __construct(
        private readonly RegenerateRecoveryCodes $regenerate,
        private readonly RecoveryCodes $recoveryCodes,
    ) {}

    /**
     * GET /app/account/recovery-codes — remaining count + form.
     */
    public function show(Request $request): Response
    {
        return response()
            ->view('modules.identity.recovery.show', [
                'remaining' => $this->recoveryCodes->remaining($request->user()),
            ])
            ->header('Cache-Control', 'no-store');
    }

    /**
     * POST /app/account/recovery-codes — requires the current
     * password; deletes the old batch, issues eight fresh codes and
     * forwards them to the one-time display.
     */
    public function store(RegenerateCodesRequest $request): RedirectResponse
    {
        $user = $request->user();

        $codes = ($this->regenerate)($user, (string) $request->validated('current_password'));

        $request->session()->flash(
            'recovery_codes.pending',
            Crypt::encryptString(json_encode($codes) ?: ''),
        );

        return redirect()->route('app.account.recovery.new');
    }

    /**
     * GET /app/account/recovery-codes/new — the single display of
     * the raw codes; pulls (destroys) the encrypted flash.
     */
    public function new(Request $request): Response|RedirectResponse
    {
        $cipher = $request->session()->pull('recovery_codes.pending');

        if (! is_string($cipher) || $cipher === '') {
            // Refresh or back-navigation: the codes are gone — no
            // error, just back to the account page (S07 4.3-3).
            return redirect()->route('app.account.show');
        }

        $codes = json_decode((string) Crypt::decryptString($cipher), true);
        $codes = is_array($codes) ? array_values(array_map('strval', $codes)) : [];

        if ($codes === []) {
            return redirect()->route('app.account.show');
        }

        return response()
            ->view('modules.identity.recovery.new', ['codes' => $codes])
            ->header('Cache-Control', 'no-store');
    }
}
