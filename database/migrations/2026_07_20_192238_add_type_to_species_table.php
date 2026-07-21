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
     * Species are split by what they are used for: core veneer or face
     * veneer. Existing rows were all core veneer. The name is unique per
     * company and type, so the same species can appear under both.
     */
    public function up(): void
    {
        Schema::table('species', function (Blueprint $table): void {
            $table->string('type')->default('core_veneer')->after('name');
        });

        Schema::table('species', function (Blueprint $table): void {
            $table->dropUnique(['company_id', 'name']);
            $table->unique(['company_id', 'type', 'name']);
        });
    }
};
