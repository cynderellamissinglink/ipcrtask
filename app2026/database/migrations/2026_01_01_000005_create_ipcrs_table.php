<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ipcrs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->string('generated_by')->nullable();
            $table->timestamps();
        });

        Schema::create('ipcr_line_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ipcr_id')->constrained('ipcrs')->cascadeOnDelete();

            $table->enum('type', [
                'major_section',
                'category_header',
                'numbered_header',
                'line_item',
                'total_row',
                'comments',
            ])->default('line_item');

            $table->text('output')->nullable();
            $table->text('success_indicator')->nullable();
            $table->text('actual_accomplishment')->nullable();

            $table->unsignedTinyInteger('quality')->nullable();
            $table->unsignedTinyInteger('efficiency')->nullable();
            $table->unsignedTinyInteger('time')->nullable();
            $table->decimal('average', 4, 2)->nullable();

            $table->text('remarks')->nullable();
            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();

            $table->index(['ipcr_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ipcr_line_items');
        Schema::dropIfExists('ipcrs');
    }
};