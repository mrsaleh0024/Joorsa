<?php

declare(strict_types=1);
use Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature');

// Architecture tests (tests/Arch) run without the Laravel TestCase.
