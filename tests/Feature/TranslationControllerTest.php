<?php

namespace Tests\Feature;

use App\Models\Locale;
use App\Models\Tag;
use App\Models\Translation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TranslationControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Locale $locale;
    private Tag $tag;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);

        $this->locale = Locale::create(['code' => 'en', 'name' => 'English']);
        $this->tag = Tag::create(['name' => 'web']);
    }

    // -------------------------------------------------------
    // INDEX
    // -------------------------------------------------------

    public function test_can_list_translations(): void
    {
        Translation::factory()->count(5)->create(['locale_id' => $this->locale->id]);

        $response = $this->getJson('/api/translations');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'locale', 'group', 'key', 'value', 'tags', 'created_at', 'updated_at'],
                ],
                'links',
                'meta',
            ]);
    }

    public function test_can_list_translations_with_pagination(): void
    {
        Translation::factory()->count(25)->create(['locale_id' => $this->locale->id]);

        $response = $this->getJson('/api/translations?per_page=10');

        $response->assertOk();
        $this->assertCount(10, $response->json('data'));
        $this->assertEquals(25, $response->json('meta.total'));
    }

    public function test_can_filter_translations_by_locale(): void
    {
        $fr = Locale::create(['code' => 'fr', 'name' => 'French']);
        Translation::factory()->count(3)->create(['locale_id' => $this->locale->id]);
        Translation::factory()->count(2)->create(['locale_id' => $fr->id]);

        $response = $this->getJson('/api/translations?locale_id=' . $this->locale->id);

        $response->assertOk();
        $this->assertCount(3, $response->json('data'));
    }

    public function test_can_filter_translations_by_group(): void
    {
        Translation::factory()->create(['locale_id' => $this->locale->id, 'group' => 'auth']);
        Translation::factory()->create(['locale_id' => $this->locale->id, 'group' => 'messages']);

        $response = $this->getJson('/api/translations?group=auth');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
    }

    public function test_can_filter_translations_by_tag(): void
    {
        $t1 = Translation::factory()->create(['locale_id' => $this->locale->id]);
        $t2 = Translation::factory()->create(['locale_id' => $this->locale->id]);
        $t1->tags()->attach($this->tag->id);

        $response = $this->getJson('/api/translations?tag=web');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
    }

    // -------------------------------------------------------
    // STORE
    // -------------------------------------------------------

    public function test_can_create_translation(): void
    {
        $response = $this->postJson('/api/translations', [
            'locale_id' => $this->locale->id,
            'group' => 'messages',
            'key' => 'welcome',
            'value' => 'Welcome to our application',
            'tags' => [$this->tag->id],
        ]);

        $response->assertStatus(201)
            ->assertJsonFragment([
                'key' => 'welcome',
                'value' => 'Welcome to our application',
                'group' => 'messages',
            ]);

        $this->assertDatabaseHas('translations', [
            'key' => 'welcome',
            'value' => 'Welcome to our application',
        ]);

        $this->assertDatabaseHas('tag_translation', [
            'tag_id' => $this->tag->id,
        ]);
    }

    public function test_can_create_translation_with_default_group(): void
    {
        $response = $this->postJson('/api/translations', [
            'locale_id' => $this->locale->id,
            'key' => 'hello',
            'value' => 'Hello World',
        ]);

        $response->assertStatus(201)
            ->assertJsonFragment(['group' => 'general']);
    }

    public function test_cannot_create_translation_without_required_fields(): void
    {
        $response = $this->postJson('/api/translations', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['locale_id', 'key', 'value']);
    }

    public function test_cannot_create_translation_with_invalid_locale(): void
    {
        $response = $this->postJson('/api/translations', [
            'locale_id' => 9999,
            'key' => 'test',
            'value' => 'Test',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['locale_id']);
    }

    public function test_cannot_create_translation_with_invalid_tags(): void
    {
        $response = $this->postJson('/api/translations', [
            'locale_id' => $this->locale->id,
            'key' => 'test',
            'value' => 'Test',
            'tags' => [9999],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['tags.0']);
    }

    // -------------------------------------------------------
    // SHOW
    // -------------------------------------------------------

    public function test_can_view_single_translation(): void
    {
        $translation = Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'key' => 'greeting',
            'value' => 'Hello!',
        ]);

        $response = $this->getJson('/api/translations/' . $translation->id);

        $response->assertOk()
            ->assertJsonFragment([
                'key' => 'greeting',
                'value' => 'Hello!',
            ]);
    }

    public function test_returns_404_for_nonexistent_translation(): void
    {
        $response = $this->getJson('/api/translations/99999');

        $response->assertStatus(404);
    }

    // -------------------------------------------------------
    // UPDATE
    // -------------------------------------------------------

    public function test_can_update_translation(): void
    {
        $translation = Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'key' => 'old_key',
            'value' => 'Old value',
        ]);

        $response = $this->putJson('/api/translations/' . $translation->id, [
            'key' => 'new_key',
            'value' => 'New value',
        ]);

        $response->assertOk()
            ->assertJsonFragment([
                'key' => 'new_key',
                'value' => 'New value',
            ]);

        $this->assertDatabaseHas('translations', [
            'id' => $translation->id,
            'key' => 'new_key',
            'value' => 'New value',
        ]);
    }

    public function test_can_update_translation_tags(): void
    {
        $tag2 = Tag::create(['name' => 'mobile']);
        $translation = Translation::factory()->create(['locale_id' => $this->locale->id]);
        $translation->tags()->attach($this->tag->id);

        $response = $this->putJson('/api/translations/' . $translation->id, [
            'tags' => [$tag2->id],
        ]);

        $response->assertOk();

        $this->assertDatabaseMissing('tag_translation', [
            'translation_id' => $translation->id,
            'tag_id' => $this->tag->id,
        ]);
        $this->assertDatabaseHas('tag_translation', [
            'translation_id' => $translation->id,
            'tag_id' => $tag2->id,
        ]);
    }

    public function test_returns_404_when_updating_nonexistent_translation(): void
    {
        $response = $this->putJson('/api/translations/99999', [
            'value' => 'New value',
        ]);

        $response->assertStatus(404);
    }

    // -------------------------------------------------------
    // DELETE
    // -------------------------------------------------------

    public function test_can_delete_translation(): void
    {
        $translation = Translation::factory()->create(['locale_id' => $this->locale->id]);

        $response = $this->deleteJson('/api/translations/' . $translation->id);

        $response->assertOk()
            ->assertJson(['message' => 'Translation deleted successfully.']);

        $this->assertDatabaseMissing('translations', [
            'id' => $translation->id,
        ]);
    }

    public function test_returns_404_when_deleting_nonexistent_translation(): void
    {
        $response = $this->deleteJson('/api/translations/99999');

        $response->assertStatus(404);
    }

    public function test_deleting_translation_also_removes_tag_pivot(): void
    {
        $translation = Translation::factory()->create(['locale_id' => $this->locale->id]);
        $translation->tags()->attach($this->tag->id);

        $this->deleteJson('/api/translations/' . $translation->id);

        $this->assertDatabaseMissing('tag_translation', [
            'translation_id' => $translation->id,
        ]);
    }

    // -------------------------------------------------------
    // SEARCH
    // -------------------------------------------------------

    public function test_can_search_translations_by_key(): void
    {
        Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'key' => 'welcome_message',
        ]);
        Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'key' => 'goodbye_message',
        ]);

        $response = $this->getJson('/api/translations/search?key=welcome');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertStringContainsString('welcome', $response->json('data.0.key'));
    }

    public function test_can_search_translations_by_value(): void
    {
        Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'value' => 'Hello World',
        ]);
        Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'value' => 'Goodbye World',
        ]);

        $response = $this->getJson('/api/translations/search?value=Hello');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
    }

    public function test_can_search_translations_by_locale(): void
    {
        $fr = Locale::create(['code' => 'fr', 'name' => 'French']);
        Translation::factory()->create(['locale_id' => $this->locale->id]);
        Translation::factory()->create(['locale_id' => $fr->id]);

        $response = $this->getJson('/api/translations/search?locale=fr');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
    }

    public function test_can_search_translations_by_tags(): void
    {
        $t1 = Translation::factory()->create(['locale_id' => $this->locale->id]);
        $t2 = Translation::factory()->create(['locale_id' => $this->locale->id]);
        $t1->tags()->attach($this->tag->id);

        $response = $this->getJson('/api/translations/search?tags=web');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
    }

    public function test_can_search_translations_by_group(): void
    {
        Translation::factory()->create(['locale_id' => $this->locale->id, 'group' => 'auth']);
        Translation::factory()->create(['locale_id' => $this->locale->id, 'group' => 'messages']);

        $response = $this->getJson('/api/translations/search?group=auth');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
    }

    public function test_can_combine_search_criteria(): void
    {
        Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'group' => 'auth',
            'key' => 'login_title',
            'value' => 'Please login',
        ]);
        Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'group' => 'auth',
            'key' => 'register_title',
            'value' => 'Register here',
        ]);
        Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'group' => 'messages',
            'key' => 'login_success',
            'value' => 'Login successful',
        ]);

        $response = $this->getJson('/api/translations/search?group=auth&key=login');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
    }

    // -------------------------------------------------------
    // RESPONSE TIME
    // -------------------------------------------------------

    public function test_index_response_time_is_acceptable(): void
    {
        Translation::factory()->count(50)->create(['locale_id' => $this->locale->id]);

        $start = microtime(true);
        $this->getJson('/api/translations');
        $elapsed = (microtime(true) - $start) * 1000;

        $this->assertLessThan(200, $elapsed, "Index response took {$elapsed}ms, expected < 200ms");
    }

    public function test_search_response_time_is_acceptable(): void
    {
        Translation::factory()->count(50)->create(['locale_id' => $this->locale->id]);

        $start = microtime(true);
        $this->getJson('/api/translations/search?key=test');
        $elapsed = (microtime(true) - $start) * 1000;

        $this->assertLessThan(200, $elapsed, "Search response took {$elapsed}ms, expected < 200ms");
    }
}
