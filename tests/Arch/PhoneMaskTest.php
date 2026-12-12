<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Phone Mask Architecture Tests (S09 4.3)
|--------------------------------------------------------------------------
|
| The customer views never touch the phone fields directly — the
| CustomerPresenter is the only sanctioned reader, so a masked role
| can never leak a number through any template. The first test scans
| the customer views for direct ->phone / ->recipient_phone reads
| (presenter method calls are stripped first). The second exercises
| the presenter against the Gate: the mask, the hidden serialization
|
*/

use Symfony\Component\Finder\Finder;

test('customer views read phones only through the presenter', function (): void {
    // No app in the arch folder — the path comes from __DIR__.
    $views = iterator_to_array(
        Finder::create()
            ->in(dirname(__DIR__, 2).'/resources/views/modules/customers')
            ->files()
            ->name('*.blade.php'),
    );

    expect($views)->not->toBeEmpty();

    $violations = [];

    foreach ($views as $file) {
        $contents = (string) file_get_contents($file->getRealPath());

        // Presenter reads are the sanctioned path: strip them
        // before looking for direct model reads.
        $stripped = preg_replace(
            '/\$presenter->(phone|recipientPhone|inputPhone|inputRecipientPhone)\(\)/u',
            '',
            $contents,
        ) ?? $contents;

        foreach ([
            'phone' => '/->phone\b(?!_hash|_verified_at|_suspect_at)/u',
            'recipient' => '/->recipient_phone\b/u',
        ] as $field => $pattern) {
            if (preg_match($pattern, $stripped) === 1) {
                $violations[] = $file->getRelativePathname().': '.$field;
            }
        }
    }

    expect($violations)->toBe([]);
});
