<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reported_entities', function (Blueprint $table) {
            // Only filled for links (e.g. "bri-hadiah.xyz"), so a reported site can be
            // recognised even when the path differs.
            $table->string('domain')->nullable()->after('value_normalized')->index();
        });
    }

    public function down(): void
    {
        Schema::table('reported_entities', function (Blueprint $table) {
            $table->dropIndex(['domain']);
            $table->dropColumn('domain');
        });
    }
};
