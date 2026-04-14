<?php

namespace Tests\Unit;

use App\Models\Locale;
use App\Models\Tag;
use App\Models\Translation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TagModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_tag_has_many_translations(): void
    {
        $locale = Locale::create(['code' => 'en', 'name' => 'English']);
        $tag = Tag::create(['name' => 'web']);
        $t1 = Translation::factory()->create(['locale_id' => $locale->id]);
        $t2 = Translation::factory()->create(['locale_id' => $locale->id]);

        $tag->translations()->attach([$t1->id, $t2->id]);

        $this->assertCount(2, $tag->translations);
        $this->assertInstanceOf(Translation::class, $tag->translations->first());
    }

    public function test_tag_has_fillable_attributes(): void
    {
        $tag = Tag::create(['name' => 'mobile']);

        $this->assertEquals('mobile', $tag->name);
    }

    public function test_tag_name_is_unique(): void
    {
        Tag::create(['name' => 'web']);

        $this->expectException(\Illuminate\Database\QueryException::class);

        Tag::create(['name' => 'web']);
    }

    public function test_tag_factory_creates_valid_model(): void
    {
        $tag = Tag::factory()->create();

        $this->assertNotNull($tag->id);
        $this->assertNotEmpty($tag->name);
    }
}
