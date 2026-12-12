<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reported_entities', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20); // App\Enums\EntityType
            $table->string('value_normalized', 500)->index();
            $table->string('bank_name')->nullable();
            // Only incremented when a report is approved, never on creation.
            $table->unsignedInteger('verified_report_count')->default(0);
            $table->timestamps();

            $table->unique(['type', 'value_normalized']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reported_entities');
    }
};
