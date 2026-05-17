<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->text('description');
            $table->string('priority')->default('medium')->index();
            $table->string('status')->default('pending')->index();
            $table->date('due_date')->nullable()->index();
            $table->foreignId('assigned_to')->constrained('users')->cascadeOnDelete();
            $table->text('ai_summary')->nullable();
            $table->string('ai_priority')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
