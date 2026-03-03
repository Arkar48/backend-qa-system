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
        // No-op: department_id foreign key is defined in the users table creation migration.
    }

    /**
     * Reverse the migrations.
     */
    public function down()
    {
        // No-op: nothing to rollback as we didn't add the foreign key here.
    }
};
