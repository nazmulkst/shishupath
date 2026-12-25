<?php

namespace Tests\Feature\Parents;

use App\Models\ChildProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Phase 11 works when Parent A cannot see Parent B's child.
 */
class ChildProfileOwnershipTest extends TestCase
{
    use Concerns;
    use RefreshDatabase;

    public function test_a_parent_sees_only_their_own_children(): void
    {
        $a = $this->parentWithConsent();
        $b = $this->parentWithConsent();
        ChildProfile::factory()->for($a)->create(['nickname' => 'কমলা']);
        ChildProfile::factory()->for($b)->create(['nickname' => 'সবুজ']);

        $this->actingAs($a)->get('/parent')->assertOk()->assertSee('কমলা')->assertDontSee('সবুজ');
        $this->actingAs($b)->get('/parent')->assertOk()->assertSee('সবুজ')->assertDontSee('কমলা');
    }

    #[DataProvider('childActions')]
    public function test_another_parents_child_is_not_found(string $method, string $suffix): void
    {
        $child = ChildProfile::factory()->for($this->parentWithConsent())->create(['nickname' => 'সবুজ', 'avatar' => 'fish']);

        $response = $this->actingAs($this->parentWithConsent())
            ->call($method, "/parent/children/{$child->id}{$suffix}", $this->childInput());

        $response->assertNotFound()->assertDontSee('সবুজ');
        $this->assertSame('সবুজ', $child->fresh()?->nickname);
        // Exactly the same as a child that doesn't exist.
        $this->call($method, "/parent/children/999999{$suffix}", $this->childInput())->assertNotFound();
    }

    #[DataProvider('childActions')]
    public function test_guests_and_staff_cannot_reach_a_child(string $method, string $suffix): void
    {
        $child = ChildProfile::factory()->for($this->parentWithConsent())->create(['nickname' => 'সবুজ']);
        $url = "/parent/children/{$child->id}{$suffix}";

        $this->call($method, $url, $this->childInput())->assertRedirect('/login');

        foreach (['admin', 'reviewer', 'editor'] as $role) {
            $staff = User::factory()->{$role}()->create();
            $this->actingAs($staff)->call($method, $url, $this->childInput())->assertRedirect('/admin');

            foreach (['update', 'delete'] as $ability) {
                $this->assertFalse($staff->can($ability, $child), "{$role} {$ability}");
            }
            $this->assertFalse($staff->can('create', ChildProfile::class));
        }

        $this->assertSame('সবুজ', $child->fresh()?->nickname);
    }

    public function test_the_owner_cannot_be_chosen_in_the_form(): void
    {
        $a = $this->parentWithConsent();
        $b = $this->parentWithConsent();

        $this->actingAs($a)->post('/parent/children', $this->childInput(['user_id' => $b->id]))->assertRedirect('/parent');
        $child = ChildProfile::sole();
        $this->assertSame($a->id, $child->user_id);

        $this->put("/parent/children/{$child->id}", $this->childInput(['user_id' => $b->id, 'nickname' => 'মিঠু']))->assertRedirect('/parent');
        $this->assertSame($a->id, $child->fresh()?->user_id);
        $this->assertSame('মিঠু', $child->fresh()->nickname);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function childActions(): array
    {
        return [
            'edit page' => ['GET', '/edit'],
            'update' => ['PUT', ''],
            'delete page' => ['GET', '/delete'],
            'delete' => ['DELETE', ''],
        ];
    }
}
