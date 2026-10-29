<?php

namespace Tests;

use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // SiteSetting::current() keeps the settings for the request in a static
        // property; each test starts from a fresh database, so start fresh too.
        SiteSetting::flushMemo();
    }
}
