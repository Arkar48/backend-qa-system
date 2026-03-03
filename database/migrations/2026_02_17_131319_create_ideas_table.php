<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ideas', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('academic_year_id')->constrained('academic_years');

            $table->string('title', 200);
            $table->text('content')->nullable();

            $table->boolean('is_annoymous')->default(false);

            $table->enum('status', ['ACTIVE', 'CLOSED'])->default('ACTIVE');
            $table->boolean('is_deleted')->default(false);
            $table->integer('view_count')->default(0);

            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ideas');
    }
};
