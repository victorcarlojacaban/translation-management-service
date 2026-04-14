<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeedTranslationsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_seed_command_creates_locales(): void
    {
        $this->artisan('translations:seed', ['--count' => 100, '--chunk' => 50])
            ->assertSuccessful();

        $this->assertDatabaseCount('locales', 10);
    }

    public function test_seed_command_creates_tags(): void
    {
        $this->artisan('translations:seed', ['--count' => 100, '--chunk' => 50])
            ->assertSuccessful();

        $this->assertDatabaseCount('tags', 10);
    }

    public function test_seed_command_creates_specified_number_of_translations(): void
    {
        $this->artisan('translations:seed', ['--count' => 200, '--chunk' => 100])
            ->assertSuccessful();

        $this->assertDatabaseCount('translations', 200);
    }

    public function test_seed_command_creates_tag_translation_pivots(): void
    {
        $this->artisan('translations:seed', ['--count' => 50, '--chunk' => 50])
            ->assertSuccessful();

        // Each translation gets 1-3 tags, so pivot count >= 50
        $pivotCount = \Illuminate\Support\Facades\DB::table('tag_translation')->count();
        $this->assertGreaterThanOrEqual(50, $pivotCount);
    }

    public function test_seed_command_is_idempotent_for_locales_and_tags(): void
    {
        // Run twice
        $this->artisan('translations:seed', ['--count' => 50, '--chunk' => 50])
            ->assertSuccessful();
        $this->artisan('translations:seed', ['--count' => 50, '--chunk' => 50])
            ->assertSuccessful();

        // Locales and tags should not be duplicated (firstOrCreate)
        $this->assertDatabaseCount('locales', 10);
        $this->assertDatabaseCount('tags', 10);

        // Translations should be cumulative
        $this->assertDatabaseCount('translations', 100);
    }

    public function test_seed_command_outputs_progress(): void
    {
        $this->artisan('translations:seed', ['--count' => 50, '--chunk' => 50])
            ->expectsOutputToContain('Seeding 50 translations')
            ->expectsOutputToContain('Created 10 locales')
            ->expectsOutputToContain('Created 10 tags')
            ->expectsOutputToContain('Successfully seeded 50 translation records')
            ->assertSuccessful();
    }

    public function test_seed_command_default_count_is_100000(): void
    {
        // We just test that the command signature has the default
        // Without actually seeding 100k in tests
        $command = $this->app->make(\App\Console\Commands\SeedTranslations::class);
        $definition = $command->getDefinition();

        $this->assertEquals('100000', $definition->getOption('count')->getDefault());
    }
}
