<?php

declare(strict_types=1);
use App\Modules\Identity\Actions\CreateUserAccount;
use App\Modules\Identity\Models\User;
use Illuminate\Support\ViewErrorBag;

/*
 | Shared helpers for the Feature suite. Loaded once from Pest.php
 | (tests run in one process; plain functions keep the test files
 | free of boilerplate).
 */

if (! function_exists('flashed_errors')) {
    /**
     * The validation errors of the last request as a flat
     * field => messages map. The array session driver serializes
     * the ViewErrorBag into ['default' => ['format' => ..., 'messages'
     * => [...]]], so both shapes are unwrapped here.
     *
     * @return array<string, array<int, string>>
     */
    function flashed_errors(): array
    {
        $errors = session('errors');

        if (is_array($errors)) {
            $messages = [];

            foreach ($errors as $bag) {
                $messages = array_merge($messages, $bag['messages'] ?? []);
            }

            return $messages;
        }

        if ($errors instanceof ViewErrorBag) {
            return $errors->toArray();
        }

        return [];
    }
}

if (! function_exists('make_account')) {
    /**
     * A user with eight recovery codes; returns [User, raw codes].
     *
     * @return array{0: User, 1: array<int, string>}
     */
    function make_account(string $name = 'کیان رضایی', string $phone = '09121100020', string $password = 'Sabz#Zagros1405'): array
    {
        $account = app(CreateUserAccount::class)($name, $phone, $password);

        // The create() instance misses the database defaults; under
        // strict models reading them would throw. Re-read the row.
        $account->user->refresh();

        return [$account->user, $account->recoveryCodes];
    }
}
