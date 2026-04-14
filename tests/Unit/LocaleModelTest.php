<?php

namespace Tests\Unit;

use App\Models\Locale;
use App\Models\Translation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_locale_has_many_translations(): void
    {
        $locale = Locale::create(['code' => 'en', 'name' => 'English']);
        Translation::factory()->count(3)->create(['locale_id' => $locale->id]);

        $this->assertCount(3, $locale->translations);
        $this->assertInstanceOf(Translation::class, $locale->translations->first());
    }

    public function test_locale_has_fillable_attributes(): void
    {
        $locale = Locale::create(['code' => 'en', 'name' => 'English']);

        $this->assertEquals('en', $locale->code);
        $this->assertEquals('English', $locale->name);
    }

    public function test_locale_code_is_unique(): void
    {
        Locale::create(['code' => 'en', 'name' => 'English']);

        $this->expectException(\Illuminate\Database\QueryException::class);

        Locale::create(['code' => 'en', 'name' => 'English Duplicate']);
    }

    public function test_locale_factory_creates_valid_model(): void
    {
        $locale = Locale::factory()->create();

        $this->assertNotNull($locale->id);
        $this->assertNotEmpty($locale->code);
        $this->assertNotEmpty($locale->name);
    }
}
