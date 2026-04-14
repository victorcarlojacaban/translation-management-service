<?php

namespace Tests\Unit;

use App\Models\Locale;
use App\Models\Tag;
use App\Models\Translation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TranslationModelTest extends TestCase
{
    use RefreshDatabase;

    private Locale $locale;

    protected function setUp(): void
    {
        parent::setUp();

        $this->locale = Locale::create(['code' => 'en', 'name' => 'English']);
    }

    public function test_translation_belongs_to_locale(): void
    {
        $translation = Translation::factory()->create(['locale_id' => $this->locale->id]);

        $this->assertInstanceOf(Locale::class, $translation->locale);
        $this->assertEquals($this->locale->id, $translation->locale->id);
    }

    public function test_translation_has_many_tags(): void
    {
        $translation = Translation::factory()->create(['locale_id' => $this->locale->id]);
        $tag1 = Tag::create(['name' => 'web']);
        $tag2 = Tag::create(['name' => 'mobile']);

        $translation->tags()->attach([$tag1->id, $tag2->id]);

        $this->assertCount(2, $translation->tags);
        $this->assertInstanceOf(Tag::class, $translation->tags->first());
    }

    public function test_translation_has_fillable_attributes(): void
    {
        $translation = Translation::create([
            'locale_id' => $this->locale->id,
            'group' => 'messages',
            'key' => 'hello',
            'value' => 'Hello World',
        ]);

        $this->assertEquals('messages', $translation->group);
        $this->assertEquals('hello', $translation->key);
        $this->assertEquals('Hello World', $translation->value);
    }

    public function test_translation_factory_creates_valid_model(): void
    {
        $translation = Translation::factory()->create(['locale_id' => $this->locale->id]);

        $this->assertNotNull($translation->id);
        $this->assertNotEmpty($translation->key);
        $this->assertNotEmpty($translation->value);
        $this->assertNotEmpty($translation->group);
    }
}
