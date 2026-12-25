<?php

namespace Tests\Feature\Parents;

use App\Enums\Avatar;
use App\Models\ChildProfile;
use App\Models\Consent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ChildProfileTest extends TestCase
{
    use Concerns;
    use RefreshDatabase;

    public function test_only_the_allowed_child_data_is_stored(): void
    {
        $this->assertEqualsCanonicalizing(
            ['id', 'user_id', 'class_id', 'nickname', 'avatar', 'created_at', 'updated_at'],
            Schema::getColumnListing('child_profiles'),
        );
    }

    public function test_a_parent_adds_changes_and_deletes_a_child(): void
    {
        $this->actingAs($this->parentWithConsent());

        $this->get('/parent/children/create')->assertOk();
        $this->post('/parent/children', $this->childInput(['nickname' => '  ছোট   মিঠু ']))->assertRedirect('/parent');
        $child = ChildProfile::sole();
        $this->assertSame('ছোট মিঠু', $child->nickname);
        $this->assertSame(Avatar::Doel, $child->avatar);

        $this->get("/parent/children/{$child->id}/edit")->assertOk()->assertSee('ছোট মিঠু');
        $this->put("/parent/children/{$child->id}", $this->childInput(['nickname' => 'রবি']))->assertRedirect('/parent');
        $this->assertSame('রবি', $child->fresh()?->nickname);

        $this->get("/parent/children/{$child->id}/delete")->assertOk()->assertSee('রবি');
        $this->assertModelExists($child);
        $this->delete("/parent/children/{$child->id}")->assertRedirect('/parent');
        $this->assertModelMissing($child);
    }

    #[DataProvider('badInput')]
    public function test_bad_input_is_refused(string $field, mixed $value): void
    {
        $this->actingAs($this->parentWithConsent());

        $this->post('/parent/children', $this->childInput([$field => $value]))->assertSessionHasErrors($field);
        $this->assertDatabaseCount('child_profiles', 0);
    }

    /**
     * @return array<string, array{string, mixed}>
     */
    public static function badInput(): array
    {
        return [
            'no nickname' => ['nickname', ''],
            'long nickname' => ['nickname', str_repeat('ক', 21)],
            'phone number' => ['nickname', 'রবি 01700000000'],
            'bangla phone number' => ['nickname', 'রবি ০১৭০০০০০০০০'],
            'email address' => ['nickname', 'robi@example.test'],
            'html' => ['nickname', '<b>রবি</b>'],
            'list' => ['nickname', ['রবি']],
            'unknown avatar' => ['avatar', 'photo.jpg'],
            'unknown class' => ['class_id', 999999],
            'huge class' => ['class_id', '99999999999999999999'],
        ];
    }

    #[DataProvider('goodNicknames')]
    public function test_real_nicknames_are_accepted(string $nickname): void
    {
        $this->actingAs($this->parentWithConsent());

        $this->post('/parent/children', $this->childInput(['nickname' => $nickname]))->assertSessionHasNoErrors();
        $this->assertSame($nickname, ChildProfile::sole()->nickname);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function goodNicknames(): array
    {
        return [
            'chandrabindu' => ['চাঁদ'],
            'conjunct' => ['শ্রেয়া'],
            'zero width joiner' => ["র\u{200D}্যাম্বো"],
            'english' => ['Tuli-Moni'],
        ];
    }

    public function test_a_parent_can_have_six_children_at_most(): void
    {
        $parent = $this->parentWithConsent();
        ChildProfile::factory()->count(ChildProfile::MAX_PER_PARENT)->for($parent)->create();
        $this->actingAs($parent);

        $this->get('/parent')->assertOk()->assertSee(__('parents.children.limit'))->assertDontSee('/parent/children/create');
        $this->get('/parent/children/create')->assertRedirect('/parent');
        $this->post('/parent/children', $this->childInput())->assertSessionHasErrors('nickname');
        $this->assertDatabaseCount('child_profiles', ChildProfile::MAX_PER_PARENT);
    }

    public function test_no_child_without_consent(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/parent/children/create')->assertRedirect('/parent/consent');
        $this->post('/parent/children', $this->childInput())->assertForbidden();
        $this->assertDatabaseCount('child_profiles', 0);
    }

    public function test_an_old_consent_must_be_given_again_before_changes(): void
    {
        $parent = User::factory()->create();
        $parent->consents()->create(['version' => '2020-01-01', 'given_at' => now()]);
        $child = ChildProfile::factory()->for($parent)->create();
        $this->actingAs($parent);

        $this->get("/parent/children/{$child->id}/edit")->assertRedirect('/parent/consent');
        $this->put("/parent/children/{$child->id}", $this->childInput())->assertForbidden();
        $this->post('/parent/children', $this->childInput())->assertForbidden();
        // Deleting is always possible.
        $this->delete("/parent/children/{$child->id}")->assertRedirect('/parent');
        $this->assertModelMissing($child);
    }

    public function test_consent_needs_the_box_ticked_and_is_kept_once(): void
    {
        $parent = User::factory()->create();
        $this->actingAs($parent);

        $this->get('/parent/consent')->assertOk()->assertSee(__('parents.consent.agree'));
        $this->post('/parent/consent')->assertSessionHasErrors('agree');
        $this->assertDatabaseCount('consents', 0);

        $this->post('/parent/consent', ['agree' => '1'])->assertRedirect('/parent/children/create');
        $this->post('/parent/consent', ['agree' => '1']);
        $consent = Consent::sole();
        $this->assertSame($parent->id, $consent->user_id);
        $this->assertSame(Consent::CURRENT_VERSION, $consent->version);
    }

    public function test_withdrawing_consent_deletes_only_this_parents_children(): void
    {
        $parent = $this->parentWithConsent();
        $other = $this->parentWithConsent();
        ChildProfile::factory()->count(2)->for($parent)->create();
        $kept = ChildProfile::factory()->for($other)->create();
        $this->actingAs($parent);

        $this->delete('/parent/consent')->assertSessionHasErrors('confirm');
        $this->assertDatabaseCount('child_profiles', 3);

        $this->delete('/parent/consent', ['confirm' => '1'])->assertRedirect('/parent');
        $this->assertSame([$kept->id], ChildProfile::pluck('id')->all());
        $this->assertFalse($parent->hasCurrentConsent());
        $this->assertTrue($other->hasCurrentConsent());
        $this->assertNotNull($parent->consents()->sole()->withdrawn_at);

        // It can be given again.
        $this->post('/parent/consent', ['agree' => '1'])->assertSessionHasNoErrors();
        $this->assertTrue($parent->hasCurrentConsent());
    }
}
