<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The color picked for the letter chip shown in the header breadcrumb,
     * one of the App\Enums\ChipColor values. Null falls back to a color
     * derived from the name.
     */
    public function up(): void
    {
        Schema::table('organisations', function (Blueprint $table): void {
            $table->string('color')->nullable()->after('name');
        });

        Schema::table('companies', function (Blueprint $table): void {
            $table->string('color')->nullable()->after('name');
        });

        Schema::table('licenses', function (Blueprint $table): void {
            $table->string('color')->nullable()->after('name');
        });
    }
};
