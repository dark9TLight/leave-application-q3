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
        Schema::create('leave_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('leave_type_id')->constrained()->restrictOnDelete();
            $table->date('application_date');
            $table->string('other_leave_description')->nullable();
            $table->string('status', 20)->default('pending');
            $table->timestamp('employee_signed_at')->nullable();
            $table->decimal('total_days', 6, 2)->default(0);
            $table->text('remarks_comments')->nullable();
            $table->timestamps();

            $table->index(['status', 'application_date']);
            $table->index(['employee_id', 'leave_type_id']);
            $table->index(['application_date', 'id']);
            $table->index(['status', 'id']);
            $table->index('total_days');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leave_applications');
    }
};
