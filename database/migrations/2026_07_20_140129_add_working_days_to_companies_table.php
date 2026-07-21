<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The working days are stored as ISO-8601 weekday numbers (1 = Monday
     * … 7 = Sunday), used to place generated test dates on a working day.
     */
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table): void {
            $table->json('working_days')->nullable()->after('name');
        });
    }
};
