<?php

namespace Tests\Feature;

use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TagControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);
    }

    public function test_can_list_tags(): void
    {
        Tag::create(['name' => 'web']);
        Tag::create(['name' => 'mobile']);

        $response = $this->getJson('/api/tags');

        $response->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_can_create_tag(): void
    {
        $response = $this->postJson('/api/tags', [
            'name' => 'desktop',
        ]);

        $response->assertStatus(201)
            ->assertJsonFragment(['name' => 'desktop']);

        $this->assertDatabaseHas('tags', ['name' => 'desktop']);
    }

    public function test_cannot_create_tag_with_duplicate_name(): void
    {
        Tag::create(['name' => 'web']);

        $response = $this->postJson('/api/tags', [
            'name' => 'web',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_cannot_create_tag_without_name(): void
    {
        $response = $this->postJson('/api/tags', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    }

    public function test_can_view_single_tag(): void
    {
        $tag = Tag::create(['name' => 'web']);

        $response = $this->getJson('/api/tags/' . $tag->id);

        $response->assertOk()
            ->assertJsonFragment(['name' => 'web']);
    }

    public function test_can_update_tag(): void
    {
        $tag = Tag::create(['name' => 'web']);

        $response = $this->putJson('/api/tags/' . $tag->id, [
            'name' => 'website',
        ]);

        $response->assertOk()
            ->assertJsonFragment(['name' => 'website']);
    }

    public function test_can_delete_tag(): void
    {
        $tag = Tag::create(['name' => 'web']);

        $response = $this->deleteJson('/api/tags/' . $tag->id);

        $response->assertOk()
            ->assertJson(['message' => 'Tag deleted successfully.']);

        $this->assertDatabaseMissing('tags', ['id' => $tag->id]);
    }
}
