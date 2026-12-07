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
        Schema::table('recipient_stores', function (Blueprint $table) {
            Schema::table('recipient_stores', function (Blueprint $table) {
                $table->string('submission_token', 36)->nullable()->unique();
            });
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('recipient_stores', function (Blueprint $table) {
            Schema::table('recipient_stores', function (Blueprint $table) {
                $table->dropUnique(['submission_token']);
                $table->dropColumn('submission_token');
            });
        });
    }
};
