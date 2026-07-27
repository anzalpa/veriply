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
        Schema::create('invoices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('license_id')->constrained()->cascadeOnDelete();
            $table->foreignId('consignee_id')->constrained()->restrictOnDelete();
            $table->date('date');
            $table->string('invoice_no');
            $table->unsignedInteger('quantity');
            $table->decimal('square_meter', 12, 4);
            // The taxable value (excluding tax), the total tax, and the
            // payable total (including tax and the printed round-off).
            $table->decimal('amount', 14, 2);
            $table->decimal('tax', 14, 2);
            $table->decimal('grand_total', 14, 2);
            // Null for invoices entered manually instead of uploaded.
            $table->string('path')->nullable();
            $table->timestamps();
        });
    }
};
