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
        Schema::create('organizational_positions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('organizational_unit_id');
            $table->string('title', 150);
            $table->string('code', 30);
            $table->text('description')->nullable();
            $table->string('status', 20)->default('active');

            $table->timestampsTz();

            $table->unique(['organizational_unit_id', 'code']);
            $table->unique(['organizational_unit_id', 'id']);

            $table->foreign('organizational_unit_id')
                ->references('id')
                ->on('organizational_units')
                ->restrictOnDelete();

            $table->index(['organizational_unit_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('organizational_positions');
    }
};
