<?php

namespace Database\Factories;

use App\Models\Locale;
use App\Models\Translation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Translation>
 */
class TranslationFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Translation>
     */
    protected $model = Translation::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $groups = [
            'general', 'auth', 'validation', 'pagination',
            'passwords', 'messages', 'labels', 'buttons',
            'errors', 'navigation', 'dashboard', 'settings',
        ];

        return [
            'locale_id' => Locale::factory(),
            'group' => $this->faker->randomElement($groups),
            'key' => $this->faker->unique()->bothify('????.?????.#####'),
            'value' => $this->faker->sentence(),
        ];
    }
}
