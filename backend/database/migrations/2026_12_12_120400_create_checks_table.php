<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('checks', function (Blueprint $table) {
            $table->id();
            // Nullable: checking does not require login.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('input_text');
            $table->string('risk_level', 20); // App\Enums\RiskLevel
            $table->string('source', 20); // App\Enums\CheckSource
            $table->json('ai_result')->nullable();
            $table->timestamps();
        });

        Schema::create('check_entities', function (Blueprint $table) {
            $table->foreignId('check_id')->constrained()->cascadeOnDelete();
            $table->foreignId('entity_id')->constrained('reported_entities')->cascadeOnDelete();

            $table->primary(['check_id', 'entity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('check_entities');
        Schema::dropIfExists('checks');
    }
};
