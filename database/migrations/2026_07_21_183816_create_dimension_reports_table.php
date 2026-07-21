<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('dimension_reports', function (Blueprint $table): void {
            $table->id();
            // One row per sheet size sold on the invoice, since every size
            // is measured separately.
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('dimension_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->decimal('length_observed', 8, 2);
            $table->decimal('width_observed', 8, 2);
            // The thickness is reported as the range measured across the
            // sampled sheets.
            $table->decimal('thickness_observed_min', 6, 2);
            $table->decimal('thickness_observed_max', 6, 2);
            $table->decimal('edge_straightness', 6, 2);
            $table->decimal('squareness', 6, 2);
            $table->string('workmanship');
            $table->string('remark');
            $table->timestamps();

            $table->unique(['invoice_id', 'dimension_id']);
        });
    }
};
