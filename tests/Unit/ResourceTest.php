<?php

namespace Tests\Unit;

use App\Http\Resources\LocaleResource;
use App\Http\Resources\TagResource;
use App\Http\Resources\TranslationResource;
use App\Models\Locale;
use App\Models\Tag;
use App\Models\Translation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class ResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_locale_resource_returns_correct_structure(): void
    {
        $locale = Locale::create(['code' => 'en', 'name' => 'English']);

        $resource = (new LocaleResource($locale))->toArray(new Request());

        $this->assertArrayHasKey('id', $resource);
        $this->assertArrayHasKey('code', $resource);
        $this->assertArrayHasKey('name', $resource);
        $this->assertEquals('en', $resource['code']);
        $this->assertEquals('English', $resource['name']);
    }

    public function test_tag_resource_returns_correct_structure(): void
    {
        $tag = Tag::create(['name' => 'web']);

        $resource = (new TagResource($tag))->toArray(new Request());

        $this->assertArrayHasKey('id', $resource);
        $this->assertArrayHasKey('name', $resource);
        $this->assertEquals('web', $resource['name']);
    }

    public function test_translation_resource_returns_correct_structure(): void
    {
        $locale = Locale::create(['code' => 'en', 'name' => 'English']);
        $tag = Tag::create(['name' => 'web']);
        $translation = Translation::create([
            'locale_id' => $locale->id,
            'group' => 'messages',
            'key' => 'hello',
            'value' => 'Hello!',
        ]);
        $translation->tags()->attach($tag->id);
        $translation->load(['locale', 'tags']);

        $resource = (new TranslationResource($translation))->toArray(new Request());

        $this->assertArrayHasKey('id', $resource);
        $this->assertArrayHasKey('group', $resource);
        $this->assertArrayHasKey('key', $resource);
        $this->assertArrayHasKey('value', $resource);
        $this->assertArrayHasKey('created_at', $resource);
        $this->assertArrayHasKey('updated_at', $resource);
        $this->assertEquals('messages', $resource['group']);
        $this->assertEquals('hello', $resource['key']);
        $this->assertEquals('Hello!', $resource['value']);
    }

    public function test_translation_resource_includes_locale(): void
    {
        $locale = Locale::create(['code' => 'fr', 'name' => 'French']);
        $translation = Translation::factory()->create(['locale_id' => $locale->id]);
        $translation->load('locale');

        $resource = (new TranslationResource($translation))->toArray(new Request());

        $this->assertInstanceOf(LocaleResource::class, $resource['locale']);
    }

    public function test_translation_resource_timestamps_are_iso8601(): void
    {
        $locale = Locale::create(['code' => 'en', 'name' => 'English']);
        $translation = Translation::factory()->create(['locale_id' => $locale->id]);
        $translation->load(['locale', 'tags']);

        $resource = (new TranslationResource($translation))->toArray(new Request());

        // ISO 8601 format check
        $this->assertMatchesRegularExpression(
            '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}/',
            $resource['created_at']
        );
        $this->assertMatchesRegularExpression(
            '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}/',
            $resource['updated_at']
        );
    }
}
