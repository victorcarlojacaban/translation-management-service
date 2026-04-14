<?php

namespace Tests\Unit;

use App\Contracts\TranslationRepositoryInterface;
use App\Models\Locale;
use App\Models\Tag;
use App\Models\Translation;
use App\Repositories\TranslationRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TranslationRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private TranslationRepositoryInterface $repository;
    private Locale $locale;
    private Tag $tag;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = new TranslationRepository();
        $this->locale = Locale::create(['code' => 'en', 'name' => 'English']);
        $this->tag = Tag::create(['name' => 'web']);
    }

    public function test_get_paginated_returns_paginator(): void
    {
        Translation::factory()->count(5)->create(['locale_id' => $this->locale->id]);

        $result = $this->repository->getPaginated();

        $this->assertEquals(5, $result->total());
    }

    public function test_get_paginated_respects_per_page(): void
    {
        Translation::factory()->count(15)->create(['locale_id' => $this->locale->id]);

        $result = $this->repository->getPaginated([], 5);

        $this->assertCount(5, $result->items());
        $this->assertEquals(15, $result->total());
    }

    public function test_get_paginated_filters_by_locale_id(): void
    {
        $fr = Locale::create(['code' => 'fr', 'name' => 'French']);
        Translation::factory()->count(3)->create(['locale_id' => $this->locale->id]);
        Translation::factory()->count(2)->create(['locale_id' => $fr->id]);

        $result = $this->repository->getPaginated(['locale_id' => $this->locale->id]);

        $this->assertEquals(3, $result->total());
    }

    public function test_get_paginated_filters_by_group(): void
    {
        Translation::factory()->create(['locale_id' => $this->locale->id, 'group' => 'auth']);
        Translation::factory()->create(['locale_id' => $this->locale->id, 'group' => 'messages']);

        $result = $this->repository->getPaginated(['group' => 'auth']);

        $this->assertEquals(1, $result->total());
    }

    public function test_get_paginated_filters_by_tag(): void
    {
        $t1 = Translation::factory()->create(['locale_id' => $this->locale->id]);
        $t2 = Translation::factory()->create(['locale_id' => $this->locale->id]);
        $t1->tags()->attach($this->tag->id);

        $result = $this->repository->getPaginated(['tag' => 'web']);

        $this->assertEquals(1, $result->total());
    }

    public function test_find_by_id_returns_translation(): void
    {
        $translation = Translation::factory()->create(['locale_id' => $this->locale->id]);

        $result = $this->repository->findById($translation->id);

        $this->assertNotNull($result);
        $this->assertEquals($translation->id, $result->id);
        $this->assertTrue($result->relationLoaded('locale'));
        $this->assertTrue($result->relationLoaded('tags'));
    }

    public function test_find_by_id_returns_null_for_nonexistent(): void
    {
        $result = $this->repository->findById(99999);

        $this->assertNull($result);
    }

    public function test_create_stores_translation(): void
    {
        $result = $this->repository->create([
            'locale_id' => $this->locale->id,
            'group' => 'messages',
            'key' => 'hello',
            'value' => 'Hello!',
            'tags' => [$this->tag->id],
        ]);

        $this->assertDatabaseHas('translations', [
            'key' => 'hello',
            'value' => 'Hello!',
        ]);
        $this->assertDatabaseHas('tag_translation', [
            'translation_id' => $result->id,
            'tag_id' => $this->tag->id,
        ]);
    }

    public function test_create_uses_default_group(): void
    {
        $result = $this->repository->create([
            'locale_id' => $this->locale->id,
            'key' => 'test',
            'value' => 'Test',
        ]);

        $this->assertEquals('general', $result->group);
    }

    public function test_update_modifies_translation(): void
    {
        $translation = Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'key' => 'old',
            'value' => 'Old value',
        ]);

        $result = $this->repository->update($translation->id, [
            'key' => 'new',
            'value' => 'New value',
        ]);

        $this->assertEquals('new', $result->key);
        $this->assertEquals('New value', $result->value);
    }

    public function test_update_syncs_tags(): void
    {
        $tag2 = Tag::create(['name' => 'mobile']);
        $translation = Translation::factory()->create(['locale_id' => $this->locale->id]);
        $translation->tags()->attach($this->tag->id);

        $this->repository->update($translation->id, [
            'tags' => [$tag2->id],
        ]);

        $this->assertDatabaseMissing('tag_translation', [
            'translation_id' => $translation->id,
            'tag_id' => $this->tag->id,
        ]);
        $this->assertDatabaseHas('tag_translation', [
            'translation_id' => $translation->id,
            'tag_id' => $tag2->id,
        ]);
    }

    public function test_delete_removes_translation(): void
    {
        $translation = Translation::factory()->create(['locale_id' => $this->locale->id]);

        $result = $this->repository->delete($translation->id);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('translations', ['id' => $translation->id]);
    }

    public function test_delete_throws_for_nonexistent(): void
    {
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);

        $this->repository->delete(99999);
    }

    public function test_search_by_key(): void
    {
        Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'key' => 'welcome_message',
        ]);
        Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'key' => 'goodbye_message',
        ]);

        $result = $this->repository->search(['key' => 'welcome']);

        $this->assertEquals(1, $result->total());
    }

    public function test_search_by_value(): void
    {
        Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'value' => 'Hello World',
        ]);
        Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'value' => 'Goodbye World',
        ]);

        $result = $this->repository->search(['value' => 'Hello']);

        $this->assertEquals(1, $result->total());
    }

    public function test_search_by_locale(): void
    {
        $fr = Locale::create(['code' => 'fr', 'name' => 'French']);
        Translation::factory()->create(['locale_id' => $this->locale->id]);
        Translation::factory()->create(['locale_id' => $fr->id]);

        $result = $this->repository->search(['locale' => 'fr']);

        $this->assertEquals(1, $result->total());
    }

    public function test_search_by_tags(): void
    {
        $t1 = Translation::factory()->create(['locale_id' => $this->locale->id]);
        Translation::factory()->create(['locale_id' => $this->locale->id]);
        $t1->tags()->attach($this->tag->id);

        $result = $this->repository->search(['tags' => 'web']);

        $this->assertEquals(1, $result->total());
    }

    public function test_search_by_group(): void
    {
        Translation::factory()->create(['locale_id' => $this->locale->id, 'group' => 'auth']);
        Translation::factory()->create(['locale_id' => $this->locale->id, 'group' => 'messages']);

        $result = $this->repository->search(['group' => 'auth']);

        $this->assertEquals(1, $result->total());
    }

    public function test_export_returns_grouped_translations(): void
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

        $result = $this->repository->export('en');

        $this->assertArrayHasKey('messages', $result);
        $this->assertArrayHasKey('auth', $result);
        $this->assertEquals('Hello', $result['messages']['hello']);
        $this->assertEquals('Login', $result['auth']['login']);
    }

    public function test_export_filters_by_group(): void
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

        $result = $this->repository->export('en', ['group' => 'messages']);

        $this->assertArrayHasKey('messages', $result);
        $this->assertArrayNotHasKey('auth', $result);
    }

    public function test_export_returns_empty_for_unknown_locale(): void
    {
        $result = $this->repository->export('xx');

        $this->assertEmpty($result);
    }
}
