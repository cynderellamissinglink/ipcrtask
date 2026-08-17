<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('matrix_standards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('matrix_node_id')->constrained('matrix_nodes')->cascadeOnDelete();
            $table->enum('standard_type', ['quality', 'efficiency', 'time']);
            $table->unsignedTinyInteger('rating');
            $table->string('min_value')->nullable();
            $table->string('max_value')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['matrix_node_id', 'standard_type', 'rating'], 'matrix_standards_unique_cell');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('matrix_standards');
    }
};