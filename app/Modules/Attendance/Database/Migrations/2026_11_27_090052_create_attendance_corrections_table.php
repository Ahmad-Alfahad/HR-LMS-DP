<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_corrections', function (Blueprint $table) {
            $table->id();

            $table->foreignId('company_id');

            $table->unsignedBigInteger('attendance_day_id');

            $table->foreignId('requested_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestampTz('requested_first_punch_at')->nullable();
            $table->timestampTz('requested_last_punch_at')->nullable();

            $table->text('reason');

            $table->string('status', 20)->default('pending');

            $table->timestampTz('reviewed_at')->nullable();

            $table->text('review_notes')->nullable();

            $table->timestampsTz();

            $table->foreign(['company_id', 'attendance_day_id'])
                ->references(['company_id', 'id'])
                ->on('attendance_days')
                ->restrictOnDelete();

            $table->index([
                'company_id',
                'status',
                'created_at',
            ]);

            $table->index('attendance_day_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_corrections');
    }
};