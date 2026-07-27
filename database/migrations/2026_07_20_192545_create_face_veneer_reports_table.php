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
        Schema::create('face_veneer_reports', function (Blueprint $table): void {
            $table->id();
            // One face veneer report per invoice.
            $table->foreignId('invoice_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('species_id')->nullable()->constrained()->nullOnDelete();
            $table->date('date');
            $table->decimal('thickness', 5, 2);
            $table->decimal('thickness_observed', 5, 2);
            $table->decimal('moisture_content', 5, 2);
            $table->boolean('passed');
            $table->timestamps();
        });
    }
};
