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
            // The vote column no longer exists on votes.
        });
    }

    public function down()
    {
        Schema::table('votes', function (Blueprint $table) {
            // No-op: nothing to rollback because no column was dropped here.
        });
    }
};
