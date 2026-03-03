<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::table('votes', function (Blueprint $table) {
            // Type is now defined in the create_votes_table migration.
        });
    }

    public function down()
    {
        Schema::table('votes', function (Blueprint $table) {
            // No-op: nothing to rollback because no column was added here.
        });
    }
};
