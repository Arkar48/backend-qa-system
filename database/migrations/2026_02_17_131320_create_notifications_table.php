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
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->text('content');
            $table->unsignedBigInteger('receiver_id')->nullable();
            $table->enum('status', ['PENDING', 'SENT', 'FAILED']);
            $table->unsignedBigInteger('idea_id')->nullable();
            $table->unsignedBigInteger('comment_id')->nullable();
            $table->enum('type', ['IDEA_SUBMITTED', 'NEW_COMMENT', 'SYSTEM']);
            $table->boolean('is_deleted')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->foreign('receiver_id')->references('id')->on('users');
            $table->foreign('idea_id')->references('id')->on('ideas');
            $table->foreign('comment_id')->references('id')->on('comments');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
