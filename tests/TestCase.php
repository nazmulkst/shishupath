<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // An admin page rendered by an earlier test leaves Livewire ready to
        // inject its scripts into the next HTML page. A real request always
        // starts clean, so every test does too.
        app('livewire')->flushState();
    }
}
