<?php

namespace Tests\Feature\Parents;

use App\Models\Consent;
use App\Models\SchoolClass;
use App\Models\User;

trait Concerns
{
    protected function parentWithConsent(): User
    {
        $parent = User::factory()->create();
        $parent->consents()->create(['version' => Consent::CURRENT_VERSION, 'given_at' => now()]);

        return $parent;
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    protected function childInput(array $changes = []): array
    {
        $class = SchoolClass::query()->firstOrCreate(['level' => 4], ['name' => 'চতুর্থ শ্রেণি']);

        return [...['nickname' => 'তুলি', 'avatar' => 'doel', 'class_id' => $class->id], ...$changes];
    }
}
