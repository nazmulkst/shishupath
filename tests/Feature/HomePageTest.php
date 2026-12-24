<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomePageTest extends TestCase
{
    public function test_home_page_shows_the_bangla_app_name(): void
    {
        config(['app.name' => 'শিশুপাঠ']);
        $this->withoutVite();

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('lang="bn"', false);
        $response->assertSee('শিশুপাঠ');
    }
}
