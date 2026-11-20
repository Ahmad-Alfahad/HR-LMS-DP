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

        Schema::create('employee_assignments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('company_id');
            $table->foreignId('employee_id');
            $table->foreignId('organizational_unit_id');
            $table->foreignId('organizational_position_id')->nullable();

            $table->date('start_date');
            $table->date('end_date')->nullable();

            $table->timestampsTz();

            // Employee must belong to the same company.
            $table->foreign(['company_id', 'employee_id'])
                ->references(['company_id', 'id'])
                ->on('employees')
                ->restrictOnDelete();

            // Organizational unit must belong to the same company.
            $table->foreign(['company_id', 'organizational_unit_id'])
                ->references(['company_id', 'id'])
                ->on('organizational_units')
                ->restrictOnDelete();

            // Position must belong to the selected organizational unit.
            $table->foreign([
                'organizational_unit_id',
                'organizational_position_id',
            ])
                ->references(['organizational_unit_id', 'id'])
                ->on('organizational_positions')
                ->restrictOnDelete();

            $table->index(['company_id', 'organizational_unit_id']);
            $table->index('organizational_position_id');

            // $table->check(
            //     'end_date IS NULL OR end_date > start_date'
            // );
        });

        // Prevent overlapping assignments for the same employee.
        DB::statement("
            ALTER TABLE employee_assignments
            ADD CONSTRAINT employee_assignments_no_employee_overlap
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

        // Prevent two employees from occupying the same position
        // during overlapping periods.
        DB::statement("
            ALTER TABLE employee_assignments
            ADD CONSTRAINT employee_assignments_no_position_overlap
            EXCLUDE USING gist (
                organizational_position_id WITH =,
                daterange(
                    start_date,
                    COALESCE(end_date, 'infinity'::date),
                    '[)'
                ) WITH &&
            )
            WHERE (organizational_position_id IS NOT NULL)
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_assignments');
    }
};
