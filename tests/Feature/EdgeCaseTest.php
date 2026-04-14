<?php

namespace Tests\Feature;

use App\Models\Locale;
use App\Models\Tag;
use App\Models\Translation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EdgeCaseTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Locale $locale;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);

        $this->locale = Locale::create(['code' => 'en', 'name' => 'English']);
    }

    // -------------------------------------------------------
    // PAGINATION EDGE CASES
    // -------------------------------------------------------

    public function test_per_page_is_capped_at_100(): void
    {
        Translation::factory()->count(5)->create(['locale_id' => $this->locale->id]);

        $response = $this->getJson('/api/translations?per_page=500');

        $response->assertOk();
        // per_page should be capped at 100
        $this->assertLessThanOrEqual(100, $response->json('meta.per_page'));
    }

    public function test_empty_translations_returns_empty_data(): void
    {
        $response = $this->getJson('/api/translations');

        $response->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_search_with_no_criteria_returns_all(): void
    {
        Translation::factory()->count(3)->create(['locale_id' => $this->locale->id]);

        $response = $this->getJson('/api/translations/search');

        $response->assertOk();
        $this->assertCount(3, $response->json('data'));
    }

    // -------------------------------------------------------
    // TRANSLATION UNIQUE CONSTRAINT
    // -------------------------------------------------------

    public function test_cannot_create_duplicate_translation_same_locale_group_key(): void
    {
        Translation::create([
            'locale_id' => $this->locale->id,
            'group' => 'messages',
            'key' => 'hello',
            'value' => 'Hello',
        ]);

        $response = $this->postJson('/api/translations', [
            'locale_id' => $this->locale->id,
            'group' => 'messages',
            'key' => 'hello',
            'value' => 'Hello Again',
        ]);

        $response->assertStatus(409)
            ->assertJson([
                'message' => 'A translation with this locale, group, and key already exists.',
            ]);
    }

    public function test_same_key_different_locale_is_allowed(): void
    {
        $fr = Locale::create(['code' => 'fr', 'name' => 'French']);

        Translation::create([
            'locale_id' => $this->locale->id,
            'group' => 'messages',
            'key' => 'hello',
            'value' => 'Hello',
        ]);

        $response = $this->postJson('/api/translations', [
            'locale_id' => $fr->id,
            'group' => 'messages',
            'key' => 'hello',
            'value' => 'Bonjour',
        ]);

        $response->assertStatus(201);
    }

    public function test_same_key_different_group_is_allowed(): void
    {
        Translation::create([
            'locale_id' => $this->locale->id,
            'group' => 'messages',
            'key' => 'hello',
            'value' => 'Hello',
        ]);

        $response = $this->postJson('/api/translations', [
            'locale_id' => $this->locale->id,
            'group' => 'auth',
            'key' => 'hello',
            'value' => 'Hello Auth',
        ]);

        $response->assertStatus(201);
    }

    // -------------------------------------------------------
    // CASCADING DELETES
    // -------------------------------------------------------

    public function test_deleting_locale_cascades_to_translations(): void
    {
        $translation = Translation::factory()->create(['locale_id' => $this->locale->id]);

        $this->deleteJson('/api/locales/' . $this->locale->id);

        $this->assertDatabaseMissing('translations', ['id' => $translation->id]);
    }

    public function test_deleting_tag_removes_pivot_entries(): void
    {
        $tag = Tag::create(['name' => 'web']);
        $translation = Translation::factory()->create(['locale_id' => $this->locale->id]);
        $translation->tags()->attach($tag->id);

        $this->deleteJson('/api/tags/' . $tag->id);

        $this->assertDatabaseMissing('tag_translation', ['tag_id' => $tag->id]);
    }

    // -------------------------------------------------------
    // SEARCH EDGE CASES
    // -------------------------------------------------------

    public function test_search_with_comma_separated_tags(): void
    {
        $webTag = Tag::create(['name' => 'web']);
        $mobileTag = Tag::create(['name' => 'mobile']);

        $t1 = Translation::factory()->create(['locale_id' => $this->locale->id]);
        $t1->tags()->attach($webTag->id);

        $t2 = Translation::factory()->create(['locale_id' => $this->locale->id]);
        $t2->tags()->attach($mobileTag->id);

        $t3 = Translation::factory()->create(['locale_id' => $this->locale->id]);

        $response = $this->getJson('/api/translations/search?tags=web,mobile');

        $response->assertOk();
        $this->assertCount(2, $response->json('data'));
    }

    public function test_search_with_empty_result(): void
    {
        Translation::factory()->count(3)->create(['locale_id' => $this->locale->id]);

        $response = $this->getJson('/api/translations/search?key=nonexistent_xyz_key');

        $response->assertOk();
        $this->assertCount(0, $response->json('data'));
    }

    // -------------------------------------------------------
    // EXPORT EDGE CASES
    // -------------------------------------------------------

    public function test_export_with_multiple_groups(): void
    {
        Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'group' => 'auth',
            'key' => 'login',
            'value' => 'Login',
        ]);
        Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'group' => 'messages',
            'key' => 'welcome',
            'value' => 'Welcome',
        ]);
        Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'group' => 'errors',
            'key' => 'not_found',
            'value' => 'Not Found',
        ]);

        $response = $this->getJson('/api/export/en');

        $response->assertOk();
        $data = $response->json('data');
        $this->assertCount(3, $data);
        $this->assertArrayHasKey('auth', $data);
        $this->assertArrayHasKey('messages', $data);
        $this->assertArrayHasKey('errors', $data);
    }

    public function test_export_after_delete_reflects_change(): void
    {
        $translation = Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'group' => 'messages',
            'key' => 'temp',
            'value' => 'Temporary',
        ]);

        // First export
        $response1 = $this->getJson('/api/export/en');
        $this->assertEquals('Temporary', $response1->json('data.messages.temp'));

        // Delete the translation
        $this->deleteJson('/api/translations/' . $translation->id);

        // Export should no longer include deleted translation
        $response2 = $this->getJson('/api/export/en');
        $this->assertNull($response2->json('data.messages.temp'));
    }

    // -------------------------------------------------------
    // AUTH EDGE CASES
    // -------------------------------------------------------

    public function test_register_requires_password_confirmation(): void
    {
        $this->app['auth']->forgetGuards();

        $response = $this->postJson('/api/register', [
            'name' => 'Test',
            'email' => 'test@test.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    public function test_register_password_minimum_length(): void
    {
        $this->app['auth']->forgetGuards();

        $response = $this->postJson('/api/register', [
            'name' => 'Test',
            'email' => 'test@test.com',
            'password' => 'short',
            'password_confirmation' => 'short',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    public function test_multiple_tokens_can_be_created(): void
    {
        $user = User::factory()->create(['password' => bcrypt('password123')]);
        $this->app['auth']->forgetGuards();

        // Login twice to get two tokens
        $response1 = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);
        $response1->assertOk();

        $response2 = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);
        $response2->assertOk();

        // Tokens should be different
        $this->assertNotEquals($response1->json('token'), $response2->json('token'));
    }

    // -------------------------------------------------------
    // LOCALE VALIDATION EDGE CASES
    // -------------------------------------------------------

    public function test_locale_code_max_length(): void
    {
        $response = $this->postJson('/api/locales', [
            'code' => 'this_code_is_way_too_long',
            'name' => 'Test',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['code']);
    }

    public function test_tag_name_max_length(): void
    {
        $longName = str_repeat('a', 101);

        $response = $this->postJson('/api/tags', [
            'name' => $longName,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    // -------------------------------------------------------
    // UNAUTHENTICATED ACCESS
    // -------------------------------------------------------

    public function test_unauthenticated_cannot_access_tags(): void
    {
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/tags')->assertStatus(401);
    }

    public function test_unauthenticated_cannot_access_translations(): void
    {
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/translations')->assertStatus(401);
    }

    public function test_unauthenticated_cannot_access_export(): void
    {
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/export/en')->assertStatus(401);
    }

    public function test_unauthenticated_cannot_create_translation(): void
    {
        $this->app['auth']->forgetGuards();

        $this->postJson('/api/translations', [
            'locale_id' => $this->locale->id,
            'key' => 'test',
            'value' => 'Test',
        ])->assertStatus(401);
    }
}
