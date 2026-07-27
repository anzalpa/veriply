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
     * A static bending report recorded through book keep belongs to the
     * invoice of that entry and names the sheet size it was tested on.
     * Both stay nullable for the reports recorded straight against a
     * license, which have neither.
     */
    public function up(): void
    {
        Schema::table('static_bending_reports', function (Blueprint $table): void {
            $table->foreignId('invoice_id')->nullable()->after('license_id')->constrained()->cascadeOnDelete();
            $table->foreignId('dimension_id')->nullable()->after('invoice_id')->constrained()->restrictOnDelete();
        });
    }
};
