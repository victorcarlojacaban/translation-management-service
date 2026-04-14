<?php

namespace Tests\Feature;

use App\Models\Locale;
use App\Models\Tag;
use App\Models\Translation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TranslationExportTest extends TestCase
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

    public function test_can_export_translations_for_locale(): void
    {
        Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'group' => 'messages',
            'key' => 'welcome',
            'value' => 'Welcome!',
        ]);
        Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'group' => 'messages',
            'key' => 'goodbye',
            'value' => 'Goodbye!',
        ]);
        Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'group' => 'auth',
            'key' => 'login',
            'value' => 'Login',
        ]);

        $response = $this->getJson('/api/export/en');

        $response->assertOk()
            ->assertJsonStructure([
                'locale',
                'data' => [
                    'messages' => ['welcome', 'goodbye'],
                    'auth' => ['login'],
                ],
            ])
            ->assertJsonFragment(['locale' => 'en'])
            ->assertJsonFragment(['welcome' => 'Welcome!'])
            ->assertJsonFragment(['login' => 'Login']);
    }

    public function test_export_returns_empty_data_for_unknown_locale(): void
    {
        $response = $this->getJson('/api/export/xx');

        $response->assertOk()
            ->assertJson([
                'locale' => 'xx',
                'data' => [],
            ]);
    }

    public function test_export_can_filter_by_group(): void
    {
        Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'group' => 'messages',
            'key' => 'hello',
            'value' => 'Hello',
        ]);
        Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'group' => 'auth',
            'key' => 'login',
            'value' => 'Login',
        ]);

        $response = $this->getJson('/api/export/en?group=messages');

        $response->assertOk();
        $data = $response->json('data');
        $this->assertArrayHasKey('messages', $data);
        $this->assertArrayNotHasKey('auth', $data);
    }

    public function test_export_can_filter_by_tags(): void
    {
        $webTag = Tag::create(['name' => 'web']);
        $mobileTag = Tag::create(['name' => 'mobile']);

        $t1 = Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'group' => 'messages',
            'key' => 'web_only',
            'value' => 'Web only',
        ]);
        $t1->tags()->attach($webTag->id);

        $t2 = Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'group' => 'messages',
            'key' => 'mobile_only',
            'value' => 'Mobile only',
        ]);
        $t2->tags()->attach($mobileTag->id);

        $response = $this->getJson('/api/export/en?tags=web');

        $response->assertOk();
        $data = $response->json('data');
        $this->assertEquals('Web only', $data['messages']['web_only']);
        $this->assertArrayNotHasKey('mobile_only', $data['messages'] ?? []);
    }

    public function test_export_does_not_include_other_locales(): void
    {
        $fr = Locale::create(['code' => 'fr', 'name' => 'French']);

        Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'group' => 'messages',
            'key' => 'hello',
            'value' => 'Hello',
        ]);
        Translation::factory()->create([
            'locale_id' => $fr->id,
            'group' => 'messages',
            'key' => 'hello',
            'value' => 'Bonjour',
        ]);

        $response = $this->getJson('/api/export/en');

        $response->assertOk();
        $this->assertEquals('Hello', $response->json('data.messages.hello'));
    }

    public function test_export_sets_cache_headers(): void
    {
        $response = $this->getJson('/api/export/en');

        $response->assertOk()
            ->assertHeader('Cache-Control')
            ->assertHeader('CDN-Cache-Control');
    }

    public function test_export_returns_updated_translations(): void
    {
        // Create initial translation
        $translation = Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'group' => 'messages',
            'key' => 'greeting',
            'value' => 'Hello',
        ]);

        // First export
        $response1 = $this->getJson('/api/export/en');
        $response1->assertOk();
        $this->assertEquals('Hello', $response1->json('data.messages.greeting'));

        // Update the translation via API (which clears cache)
        $this->putJson('/api/translations/' . $translation->id, [
            'value' => 'Hi there!',
        ]);

        // Second export should reflect the update
        $response2 = $this->getJson('/api/export/en');
        $response2->assertOk();
        $this->assertEquals('Hi there!', $response2->json('data.messages.greeting'));
    }

    public function test_export_response_time_is_acceptable(): void
    {
        // Create a moderate dataset
        Translation::factory()->count(100)->create(['locale_id' => $this->locale->id]);

        $start = microtime(true);
        $this->getJson('/api/export/en');
        $elapsed = (microtime(true) - $start) * 1000;

        $this->assertLessThan(500, $elapsed, "Export response took {$elapsed}ms, expected < 500ms");
    }
}
