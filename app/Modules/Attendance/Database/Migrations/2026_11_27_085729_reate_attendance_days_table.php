<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_days', function (Blueprint $table) {
            $table->id();

            $table->foreignId('company_id');

            $table->unsignedBigInteger('employee_id');

            $table->date('attendance_date');

            $table->string('status', 30);

            $table->timestampTz('scheduled_start_at');
            $table->timestampTz('scheduled_end_at');

            $table->timestampTz('first_punch_at')->nullable();
            $table->timestampTz('last_punch_at')->nullable();

            $table->unsignedInteger('scheduled_minutes')->default(0);
            $table->unsignedInteger('worked_minutes')->default(0);

            $table->unsignedInteger('late_minutes')->default(0);
            $table->unsignedInteger('early_leave_minutes')->default(0);
            $table->unsignedInteger('overtime_minutes')->default(0);

            $table->timestampTz('calculated_at')->nullable();

            $table->timestampsTz();

            $table->foreign(['company_id', 'employee_id'])
                ->references(['company_id', 'id'])
                ->on('employees')
                ->restrictOnDelete();
                
            $table->unique(['company_id', 'id']);

            $table->unique([
                'company_id',
                'employee_id',
                'attendance_date',
            ]);

            $table->index([
                'company_id',
                'attendance_date',
                'status',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_days');
    }
};
