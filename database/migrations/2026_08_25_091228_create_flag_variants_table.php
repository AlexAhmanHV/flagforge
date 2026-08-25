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
        Schema::create('flag_variants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('flag_id')->constrained('feature_flags')->cascadeOnDelete();
            $table->foreignId('environment_id')->constrained('environments')->cascadeOnDelete();
            $table->boolean('is_published')->default(false);
            $table->string('value');
            $table->unsignedTinyInteger('weight')->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['flag_id', 'environment_id', 'is_published', 'value']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('flag_variants');
    }
};
