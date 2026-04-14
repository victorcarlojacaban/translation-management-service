<?php

namespace Tests\Feature;

use App\Models\Locale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LocaleControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);
    }

    public function test_can_list_locales(): void
    {
        Locale::create(['code' => 'en', 'name' => 'English']);
        Locale::create(['code' => 'fr', 'name' => 'French']);

        $response = $this->getJson('/api/locales');

        $response->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_can_create_locale(): void
    {
        $response = $this->postJson('/api/locales', [
            'code' => 'en',
            'name' => 'English',
        ]);

        $response->assertStatus(201)
            ->assertJsonFragment(['code' => 'en', 'name' => 'English']);

        $this->assertDatabaseHas('locales', ['code' => 'en']);
    }

    public function test_cannot_create_locale_with_duplicate_code(): void
    {
        Locale::create(['code' => 'en', 'name' => 'English']);

        $response = $this->postJson('/api/locales', [
            'code' => 'en',
            'name' => 'English Duplicate',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['code']);
    }

    public function test_cannot_create_locale_without_required_fields(): void
    {
        $response = $this->postJson('/api/locales', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['code', 'name']);
    }

    public function test_can_view_single_locale(): void
    {
        $locale = Locale::create(['code' => 'en', 'name' => 'English']);

        $response = $this->getJson('/api/locales/' . $locale->id);

        $response->assertOk()
            ->assertJsonFragment(['code' => 'en']);
    }

    public function test_can_update_locale(): void
    {
        $locale = Locale::create(['code' => 'en', 'name' => 'English']);

        $response = $this->putJson('/api/locales/' . $locale->id, [
            'name' => 'American English',
        ]);

        $response->assertOk()
            ->assertJsonFragment(['name' => 'American English']);
    }

    public function test_can_delete_locale(): void
    {
        $locale = Locale::create(['code' => 'en', 'name' => 'English']);

        $response = $this->deleteJson('/api/locales/' . $locale->id);

        $response->assertOk()
            ->assertJson(['message' => 'Locale deleted successfully.']);

        $this->assertDatabaseMissing('locales', ['id' => $locale->id]);
    }

    public function test_unauthenticated_user_cannot_access_locales(): void
    {
        // Create a fresh request without the Sanctum token
        $this->app['auth']->forgetGuards();

        $response = $this->getJson('/api/locales');
        $response->assertStatus(401);
    }
}
