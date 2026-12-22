<?php

namespace Tests;

use App\Models\Instelling;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Instelling::vergeet(); // geen instellingen uit een vorige test onthouden
    }
}
