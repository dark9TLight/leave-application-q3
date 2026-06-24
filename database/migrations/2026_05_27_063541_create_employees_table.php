<?php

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
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('staff_no')->unique();
            $table->string('full_name');
            $table->string('phone_no')->nullable();
            $table->foreignId('designation_id')->constrained()->restrictOnDelete();
            $table->timestamps();

            $table->index(['designation_id', 'full_name']);
            $table->index('full_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
