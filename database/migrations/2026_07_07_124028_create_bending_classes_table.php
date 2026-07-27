<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bending_classes', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->decimal('moe_min_average', 8, 2);
            $table->decimal('moe_min_individual', 8, 2);
            $table->decimal('mor_min_average', 8, 2);
            $table->decimal('mor_min_individual', 8, 2);
            $table->timestamps();
        });
    }
};
