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
        Schema::create('licenses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('qc_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('bending_class_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('standard_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('cml_number')->nullable()->unique();
            $table->string('name')->nullable();
            $table->string('scale')->nullable();
            $table->date('granted_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();
        });
    }
};
