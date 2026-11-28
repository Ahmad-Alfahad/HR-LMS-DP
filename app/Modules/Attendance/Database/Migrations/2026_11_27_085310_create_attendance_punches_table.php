<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_punches', function (Blueprint $table) {
            $table->id();

            $table->foreignId('company_id');

            $table->unsignedBigInteger('employee_id');

            $table->foreignId('recorded_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestampTz('punched_at');

            $table->string('type', 10);

            $table->string('source', 20);

            $table->string('source_reference', 150)->nullable();

            $table->text('notes')->nullable();

            $table->timestampsTz();

            $table->foreign(['company_id', 'employee_id'])
                ->references(['company_id', 'id'])
                ->on('employees')
                ->restrictOnDelete();

            $table->index([
                'company_id',
                'employee_id',
                'punched_at',
            ]);

            $table->index([
                'company_id',
                'punched_at',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_punches');
    }
};