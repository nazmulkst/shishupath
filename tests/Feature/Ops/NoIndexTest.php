<?php

namespace Tests\Feature\Ops;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NoIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_test_site_asks_search_engines_not_to_index_any_page(): void
    {
        config(['shishupath.search_indexing' => false]);

        $this->withoutVite();

        foreach (['/', '/up', '/admin/login'] as $url) {
            $this->get($url)->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        }
    }

    public function test_the_real_site_allows_indexing_by_default(): void
    {
        $this->assertTrue(config('shishupath.search_indexing'));

        $this->withoutVite()->get('/')->assertOk()->assertHeaderMissing('X-Robots-Tag');
    }
}
