<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Country;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Country>
 */
final class CountryFactory extends Factory
{
    /**
     * Number of distinct two-letter codes, i.e. 'AA' through 'ZZ'.
     */
    private const int CODE_SPACE = 26 * 26;

    /**
     * Rolling position within the two-letter code space.
     *
     * Static because a batched create() builds every model before saving any
     * of them, so the database alone cannot keep one batch from repeating a
     * code. Advancing per call guarantees each model gets its own.
     */
    private static int $iso2Position = 0;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->country(),
            'iso2' => $this->unusedIso2(),
        ];
    }

    /**
     * Take the next two-letter code that no country row already holds.
     *
     * Faker's unique() only tracks values it generated itself, so it will
     * happily hand out a code that the LocationSeeder already inserted.
     */
    private function unusedIso2(): string
    {
        do {
            $iso2 = $this->iso2At(self::$iso2Position++);
        } while (Country::query()->where('iso2', $iso2)->exists());

        return $iso2;
    }

    /**
     * Map a position in the code space onto its two-letter code.
     */
    private function iso2At(int $position): string
    {
        $position %= self::CODE_SPACE;

        return chr(ord('A') + intdiv($position, 26)).chr(ord('A') + $position % 26);
    }
}
