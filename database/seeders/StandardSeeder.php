<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Standard;
use Illuminate\Database\Seeder;

final class StandardSeeder extends Seeder
{
    /**
     * The Indian Standards that licenses are issued under.
     *
     * @var list<array{code: string, name: string}>
     */
    private array $standards = [
        ['code' => 'IS 303', 'name' => 'Plywood for General Purposes'],
        ['code' => 'IS 710', 'name' => 'Marine Plywood'],
    ];

    /**
     * Seed the Indian Standards shared across licenses.
     */
    public function run(): void
    {
        Standard::query()->upsert($this->standards, ['code'], ['name']);
    }
}
