<?php

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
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
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->dateTime('due_date')->nullable();
            $table->enum('status', array_column(TaskStatus::cases(), 'value'))
                ->default(TaskStatus::NOT_DONE->value);
            $table->enum('priority', array_column(TaskPriority::cases(), 'value'))
                ->nullable();
            $table->string('category', 255)->nullable();
            $table->timestamps();

            $table->index('title');
            $table->index('due_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
