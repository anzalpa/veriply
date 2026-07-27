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
        Schema::create('production_reports', function (Blueprint $table): void {
            $table->id();
            // One production report per invoice.
            $table->foreignId('invoice_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('license_id')->constrained()->cascadeOnDelete();
            // Copied from the license as it stood when the report was
            // written, so a later change to the license leaves the reports
            // already recorded as they were.
            $table->foreignId('bending_class_id')->nullable()->constrained()->nullOnDelete();
            // The face veneer species of the boards pressed.
            $table->foreignId('species_id')->nullable()->constrained()->nullOnDelete();
            // The running number behind the control unit, counted per
            // license, and the number as it is printed (e.g. "APB/01").
            $table->unsignedInteger('sequence');
            $table->string('control_unit');
            $table->date('date');
            $table->string('adhesive_constituent');
            $table->string('core_species');
            $table->string('construction');
            $table->decimal('moisture_content', 5, 2);
            $table->boolean('glue_adhesion_passed');
            $table->boolean('squareness_passed');
            // The plywoods sold on the invoice, all of which are inspected.
            $table->unsignedInteger('inspected');
            $table->unsignedInteger('passed');
            $table->unsignedInteger('rejected');
            $table->string('type_grade');
            $table->string('formaldehyde_content');
            $table->timestamps();

            $table->unique(['license_id', 'sequence']);
        });
    }
};
