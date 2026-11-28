<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');

        Schema::create('employee_work_schedules', function (Blueprint $table) {
            $table->id();

            $table->foreignId('company_id');

            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('work_schedule_id');

            $table->date('start_date');
            $table->date('end_date')->nullable();

            $table->timestampsTz();

            $table->foreign(['company_id', 'employee_id'])
                ->references(['company_id', 'id'])
                ->on('employees')
                ->restrictOnDelete();

            $table->foreign(['company_id', 'work_schedule_id'])
                ->references(['company_id', 'id'])
                ->on('work_schedules')
                ->restrictOnDelete();

            $table->index(['company_id', 'employee_id']);
            $table->index(['company_id', 'work_schedule_id']);
        });

        DB::statement("
            ALTER TABLE employee_work_schedules
            ADD CONSTRAINT employee_work_schedules_no_overlap
            EXCLUDE USING gist (
                company_id WITH =,
                employee_id WITH =,
                daterange(
                    start_date,
                    COALESCE(end_date, 'infinity'::date),
                    '[)'
                ) WITH &&
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_work_schedules');
    }
};