<?php

namespace Tests\Unit;

use App\Http\Requests\StoreTranslationRequest;
use App\Http\Requests\UpdateTranslationRequest;
use Tests\TestCase;

class FormRequestTest extends TestCase
{
    public function test_store_translation_request_requires_locale_id(): void
    {
        $request = new StoreTranslationRequest();
        $rules = $request->rules();

        $this->assertArrayHasKey('locale_id', $rules);
        $this->assertContains('required', $rules['locale_id']);
    }

    public function test_store_translation_request_requires_key(): void
    {
        $request = new StoreTranslationRequest();
        $rules = $request->rules();

        $this->assertArrayHasKey('key', $rules);
        $this->assertContains('required', $rules['key']);
    }

    public function test_store_translation_request_requires_value(): void
    {
        $request = new StoreTranslationRequest();
        $rules = $request->rules();

        $this->assertArrayHasKey('value', $rules);
        $this->assertContains('required', $rules['value']);
    }

    public function test_store_translation_request_group_is_optional(): void
    {
        $request = new StoreTranslationRequest();
        $rules = $request->rules();

        $this->assertArrayHasKey('group', $rules);
        $this->assertContains('sometimes', $rules['group']);
    }

    public function test_store_translation_request_tags_are_optional(): void
    {
        $request = new StoreTranslationRequest();
        $rules = $request->rules();

        $this->assertArrayHasKey('tags', $rules);
        $this->assertContains('sometimes', $rules['tags']);
    }

    public function test_store_translation_request_validates_locale_exists(): void
    {
        $request = new StoreTranslationRequest();
        $rules = $request->rules();

        $this->assertContains('exists:locales,id', $rules['locale_id']);
    }

    public function test_store_translation_request_validates_tags_exist(): void
    {
        $request = new StoreTranslationRequest();
        $rules = $request->rules();

        $this->assertArrayHasKey('tags.*', $rules);
        $this->assertContains('exists:tags,id', $rules['tags.*']);
    }

    public function test_store_translation_request_is_authorized(): void
    {
        $request = new StoreTranslationRequest();
        $this->assertTrue($request->authorize());
    }

    public function test_update_translation_request_all_fields_optional(): void
    {
        $request = new UpdateTranslationRequest();
        $rules = $request->rules();

        $this->assertContains('sometimes', $rules['locale_id']);
        $this->assertContains('sometimes', $rules['group']);
        $this->assertContains('sometimes', $rules['key']);
        $this->assertContains('sometimes', $rules['value']);
        $this->assertContains('sometimes', $rules['tags']);
    }

    public function test_update_translation_request_is_authorized(): void
    {
        $request = new UpdateTranslationRequest();
        $this->assertTrue($request->authorize());
    }

    public function test_store_translation_request_key_max_length(): void
    {
        $request = new StoreTranslationRequest();
        $rules = $request->rules();

        $this->assertContains('max:255', $rules['key']);
    }

    public function test_store_translation_request_group_max_length(): void
    {
        $request = new StoreTranslationRequest();
        $rules = $request->rules();

        $this->assertContains('max:100', $rules['group']);
    }
}
