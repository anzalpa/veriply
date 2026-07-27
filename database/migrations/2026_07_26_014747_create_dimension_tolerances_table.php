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
     * The tolerances a finished board is measured against, one row per
     * dimension of the standard's tolerance table (IS 303 Table 3, clause
     * 8.4). Thickness carries a different tolerance either side of 6 mm, so
     * a dimension may have more than one row, each covering a thickness band.
     */
    public function up(): void
    {
        Schema::create('dimension_tolerances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('standard_id')->constrained()->cascadeOnDelete();
            $table->string('attribute');
            // Signed, in the row's unit: -3 with +6 reads as "+6 mm, -3 mm".
            // A null lower bound marks a maximum rather than a range, where
            // any deviation from zero up to the upper bound passes.
            $table->decimal('lower_tolerance', 6, 3)->nullable();
            $table->decimal('upper_tolerance', 6, 3);
            $table->string('unit');
            // The thickness band this row covers: from `min_thickness_mm`
            // inclusive up to `max_thickness_mm` exclusive, where null means
            // no upper limit. Rows that apply at every thickness sit in the
            // band that starts at zero and never ends.
            $table->decimal('min_thickness_mm', 4, 1)->default(0);
            $table->decimal('max_thickness_mm', 4, 1)->nullable();
            $table->timestamps();

            $table->unique(['standard_id', 'attribute', 'min_thickness_mm']);
        });
    }
};
