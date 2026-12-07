<?php

declare(strict_types=1);

namespace App\Modules\Support\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Local-only style guide (S02). Registered exclusively when the app
 * environment is local — every other environment answers 404. Later
 * sections append their own pages under /_ui.
 */
final class StyleGuideController
{
    public function index(): View
    {
        return view('modules.support.ui.index');
    }

    public function forms(): View
    {
        return view('modules.support.ui.forms');
    }

    public function feedback(): View
    {
        return view('modules.support.ui.feedback');
    }

    /**
     * Lands the S03 flash demo: redirects back with a server toast
     * set through the toast() helper. Local only.
     */
    public function feedbackSubmit(): RedirectResponse
    {
        toast('success', __('ui.toast.saved'));

        return redirect()->route('public.ui.feedback');
    }

    /** Selects + calendar (S04). */
    public function selects(): View
    {
        return view('modules.support.ui.selects');
    }

    /** Uploader (S04). */
    public function uploader(): View
    {
        return view('modules.support.ui.uploader');
    }

    /** Layout shells overview (S04). */
    public function layouts(): View
    {
        return view('modules.support.ui.layouts');
    }

    /** Full auth shell sample (S04). */
    public function layoutsAuth(): View
    {
        return view('modules.support.ui.layout-auth');
    }

    /** Full public shell sample (S04). */
    public function layoutsPublic(): View
    {
        return view('modules.support.ui.layout-public');
    }

    /** Full admin shell sample (S04). */
    public function layoutsAdmin(): View
    {
        return view('modules.support.ui.layout-admin');
    }

    /**
     * Render one error page with sample data (S04 section 4.6): the
     * same views Laravel picks up for real HttpExceptions; the central
     * renderer (S05) passes the real values.
     */
    public function errors(string $code): View
    {
        abort_unless(in_array($code, ['403', '404', '419', '429', '500', '503'], true), 404);

        return view("errors.{$code}", [
            'errorId' => '01JDEMOPAGE1',
            'retryAfter' => 30,
            'message' => null,
        ]);
    }

    /**
     * Backend error-contract simulations for http.js / ui-form
     * (acceptance criteria S02 section 8). Local only.
     */
    public function simulate(string $scenario): JsonResponse
    {
        return match ($scenario) {
            '419' => response()->json([
                'error' => [
                    'code' => 'SESSION_EXPIRED',
                    'message' => __('errors.SESSION_EXPIRED'),
                    'fields' => (object) [],
                    'error_id' => null,
                ],
            ], 419),

            '422' => response()->json([
                'error' => [
                    'code' => 'VALIDATION_FAILED',
                    'message' => 'چند مورد نیاز به اصلاح داره.',
                    'fields' => [
                        'demo_phone' => [__('validation.client.phone')],
                        'demo_postal_code' => [__('validation.client.postal_code')],
                    ],
                    'error_id' => null,
                ],
            ], 422),

            '429' => response()->json([
                'error' => [
                    'code' => 'RATE_LIMITED',
                    'message' => __('errors.RATE_LIMITED', ['seconds' => 30]),
                    'fields' => (object) [],
                    'error_id' => null,
                ],
            ], 429)->header('Retry-After', '30'),

            '500' => response()->json([
                'error' => [
                    'code' => 'SERVER_ERROR',
                    'message' => __('errors.SERVER_ERROR', ['error_id' => '01JDV8XK2QMW']),
                    'fields' => (object) [],
                    'error_id' => '01JDV8XK2QMW',
                ],
            ], 500),

            'slow' => $this->slowResponse(),

            default => throw new HttpException(404, 'Unknown simulation scenario.'),
        };
    }

    /**
     * Sleeps past the client timeout (15s) so http.js aborts and raises
     * its timeout error — no response body is ever produced.
     */
    private function slowResponse(): JsonResponse
    {
        sleep(20);

        return response()->json(['ok' => true]);
    }
}
