<?php

declare(strict_types=1);

it('boots the test suite with strict types', function () {
    expect((string) ini_get('zend.assertions'))->not->toBe('');
});
