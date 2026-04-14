<?php

namespace App\Console\Commands;

use App\Models\Locale;
use App\Models\Tag;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SeedTranslations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'translations:seed
        {--count=100000 : Number of translation records to create}
        {--chunk=5000 : Insert chunk size}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Seed the database with translation records for performance testing';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $count = (int) $this->option('count');
        $chunkSize = (int) $this->option('chunk');

        $this->info("Seeding {$count} translations...");

        // Create locales
        $locales = $this->createLocales();
        $this->info('Created ' . count($locales) . ' locales.');

        // Create tags
        $tags = $this->createTags();
        $this->info('Created ' . count($tags) . ' tags.');

        // Create translations in chunks for performance
        $this->createTranslations($locales, $tags, $count, $chunkSize);

        $this->info("Successfully seeded {$count} translation records.");
        return Command::SUCCESS;
    }

    /**
     * Create locale records.
     *
     * @return array<int, int>
     */
    private function createLocales(): array
    {
        $localeData = [
            ['code' => 'en', 'name' => 'English'],
            ['code' => 'fr', 'name' => 'French'],
            ['code' => 'es', 'name' => 'Spanish'],
            ['code' => 'de', 'name' => 'German'],
            ['code' => 'it', 'name' => 'Italian'],
            ['code' => 'pt', 'name' => 'Portuguese'],
            ['code' => 'nl', 'name' => 'Dutch'],
            ['code' => 'ja', 'name' => 'Japanese'],
            ['code' => 'zh', 'name' => 'Chinese'],
            ['code' => 'ko', 'name' => 'Korean'],
        ];

        $ids = [];
        foreach ($localeData as $data) {
            $locale = Locale::firstOrCreate(
                ['code' => $data['code']],
                ['name' => $data['name']]
            );
            $ids[] = $locale->id;
        }

        return $ids;
    }

    /**
     * Create tag records.
     *
     * @return array<int, int>
     */
    private function createTags(): array
    {
        $tagNames = [
            'mobile', 'desktop', 'web', 'api', 'email',
            'notification', 'admin', 'frontend', 'backend', 'common',
        ];

        $ids = [];
        foreach ($tagNames as $name) {
            $tag = Tag::firstOrCreate(['name' => $name]);
            $ids[] = $tag->id;
        }

        return $ids;
    }

    /**
     * Create translations in bulk chunks.
     *
     * @param array<int, int> $localeIds
     * @param array<int, int> $tagIds
     */
    private function createTranslations(array $localeIds, array $tagIds, int $count, int $chunkSize): void
    {
        $groups = [
            'general', 'auth', 'validation', 'pagination',
            'passwords', 'messages', 'labels', 'buttons',
            'errors', 'navigation', 'dashboard', 'settings',
        ];

        $bar = $this->output->createProgressBar($count);
        $bar->start();

        $now = now()->toDateTimeString();
        $translations = [];
        $pivotData = [];

        for ($i = 0; $i < $count; $i++) {
            $localeId = $localeIds[array_rand($localeIds)];
            $group = $groups[array_rand($groups)];

            $translations[] = [
                'locale_id' => $localeId,
                'group' => $group,
                'key' => $group . '.' . 'key_' . $i . '_' . bin2hex(random_bytes(4)),
                'value' => 'Translation value for key ' . $i . ' - ' . bin2hex(random_bytes(8)),
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($translations) >= $chunkSize) {
                $this->insertChunk($translations, $tagIds, $pivotData);
                $bar->advance(count($translations));
                $translations = [];
                $pivotData = [];
            }
        }

        // Insert remaining records
        if (!empty($translations)) {
            $this->insertChunk($translations, $tagIds, $pivotData);
            $bar->advance(count($translations));
        }

        $bar->finish();
        $this->newLine();
    }

    /**
     * Insert a chunk of translations and their tag relationships.
     *
     * @param array<int, array<string, mixed>> $translations
     * @param array<int, int> $tagIds
     * @param array<int, array<string, int>> $pivotData
     */
    private function insertChunk(array $translations, array $tagIds, array &$pivotData): void
    {
        DB::table('translations')->insert($translations);

        // Get the IDs of the inserted translations
        $lastId = (int) DB::table('translations')->max('id');
        $firstId = $lastId - count($translations) + 1;

        // Assign 1-3 random tags per translation
        $pivotInserts = [];
        for ($id = $firstId; $id <= $lastId; $id++) {
            $numTags = random_int(1, 3);
            $selectedTags = array_rand(array_flip($tagIds), min($numTags, count($tagIds)));
            if (!is_array($selectedTags)) {
                $selectedTags = [$selectedTags];
            }

            foreach ($selectedTags as $tagId) {
                $pivotInserts[] = [
                    'translation_id' => $id,
                    'tag_id' => $tagId,
                ];
            }

            // Insert pivot data in chunks too
            if (count($pivotInserts) >= 5000) {
                DB::table('tag_translation')->insert($pivotInserts);
                $pivotInserts = [];
            }
        }

        if (!empty($pivotInserts)) {
            DB::table('tag_translation')->insert($pivotInserts);
        }
    }
}
