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
        Schema::create('organizational_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignId('parent_id')->nullable();

            $table->string('name', 150);
            $table->string('code', 30);

            $table->string('type', 30);
            $table->string('status', 20)->default('active');

            $table->date('start_date');
            $table->date('end_date')->nullable();


            $table->timestampsTz();

            $table->unique(['company_id', 'code']);

            $table->unique(['company_id', 'id']);

            $table->foreign(['company_id', 'parent_id'])
                ->references(['company_id', 'id'])
                ->on('organizational_units')
                ->restrictOnDelete();

            $table->index(['company_id', 'parent_id']);
            $table->index(['company_id', 'type', 'status']);

            // $table->check('end_date IS NULL OR end_date > start_date');
            // $table->check('parent_id IS NULL OR parent_id <> id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('organizational_units');
    }
};
