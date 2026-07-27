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
     * Squareness and edge straightness are stated by IS 303 Table 3 as a
     * percentage ("2 mm/1 000 mm or 0.2 percent"), and are now recorded that
     * way rather than as the millimetres measured on one board, so the unit
     * belongs in the column name.
     */
    public function up(): void
    {
        Schema::table('dimension_reports', function (Blueprint $table): void {
            $table->renameColumn('squareness', 'squareness_percent');
            $table->renameColumn('edge_straightness', 'edge_straightness_percent');
        });
    }
};
