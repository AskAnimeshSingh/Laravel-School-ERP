<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Uploads and generated documents must not land in the real public folder.
        $this->app->usePublicPath(storage_path('framework/testing/public'));
        $this->withoutVite();

        // The service worker is served from the public folder.
        if (! is_file(public_path('sw.js'))) {
            @mkdir(public_path(), 0755, true);
            copy(base_path('public/sw.js'), public_path('sw.js'));
        }
    }
}
