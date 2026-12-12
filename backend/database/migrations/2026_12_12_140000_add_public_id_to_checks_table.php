<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('checks', function (Blueprint $table) {
            // Random, unguessable id used in URLs (/hasil/{public_id}) so nobody can
            // browse other people's pasted messages by counting 1, 2, 3, ...
            $table->ulid('public_id')->nullable()->after('id')->unique();
        });
    }

    public function down(): void
    {
        Schema::table('checks', function (Blueprint $table) {
            $table->dropUnique(['public_id']);
            $table->dropColumn('public_id');
        });
    }
};
