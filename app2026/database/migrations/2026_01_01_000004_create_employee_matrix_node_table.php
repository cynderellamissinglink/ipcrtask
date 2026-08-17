<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_matrix_node', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('matrix_node_id')->constrained('matrix_nodes')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['employee_id', 'matrix_node_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_matrix_node');
    }
};