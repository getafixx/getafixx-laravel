<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // No test may reach TMDB, Trakt or SoundCloud for real.
        Http::preventStrayRequests();

        // Pages render without a Vite build in tests.
        $this->withoutVite();
    }
}
