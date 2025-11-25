<?php

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

// Extend the TestCase class that is part of Laravel
pest()->extend(BaseTestCase::class)
    ->use(RefreshDatabase::class)  // Ensures RefreshDatabase is used
    ->in('Feature');  // This ensures it applies to the 'Feature' directory for feature tests

/*
|---------------------------------------------------------------------------
| Expectations
|---------------------------------------------------------------------------
|
| You can extend Pest's expectations here if needed.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|---------------------------------------------------------------------------
| Functions
|---------------------------------------------------------------------------
|
| You can expose project-specific helpers here.
|
*/

function something()
{
    // ..
}
