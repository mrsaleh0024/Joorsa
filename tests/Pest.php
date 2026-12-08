<?php

declare(strict_types=1);

use Tests\TestCase;

require_once __DIR__.'/Support/helpers.php';
require_once __DIR__.'/Support/TenancyHelpers.php';

pest()->extend(TestCase::class)->in('Feature');

// Architecture tests (tests/Arch) run without the Laravel TestCase.
