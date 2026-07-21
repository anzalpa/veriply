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
     * The pattern (e.g. "APB-X") marks where the sequential number goes
     * with an "X", so the next invoice number can be generated for the
     * license. Null disables auto-numbering.
     */
    public function up(): void
    {
        Schema::table('licenses', function (Blueprint $table): void {
            $table->string('invoice_number_pattern')->nullable()->after('name');
        });
    }
};
