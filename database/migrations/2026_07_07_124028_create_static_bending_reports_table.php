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
        Schema::create('static_bending_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('license_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bending_class_id')->constrained()->restrictOnDelete();
            $table->decimal('moe_along_average', 8, 2);
            $table->decimal('moe_along_minimum', 8, 2);
            $table->decimal('moe_across_average', 8, 2);
            $table->decimal('moe_across_minimum', 8, 2);
            $table->decimal('mor_along_average', 8, 2);
            $table->decimal('mor_along_minimum', 8, 2);
            $table->decimal('mor_across_average', 8, 2);
            $table->decimal('mor_across_minimum', 8, 2);
            $table->timestamps();
        });
    }
};
