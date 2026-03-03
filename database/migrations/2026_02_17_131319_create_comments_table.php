<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comments', function (Blueprint $table) {
            $table->id();

            // Define column now, add foreign key in a later migration
            $table->unsignedBigInteger('idea_id');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');

            $table->text('content');

            $table->boolean('is_annoymous')->default(false);
            $table->boolean('is_deleted')->default(false);

            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comments');
    }
};
