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
        Schema::table('flag_targets', function (Blueprint $table): void {
            $table->string('string_value')->nullable()->after('value');
            $table->boolean('value')->nullable()->default(null)->change();
        });

        Schema::table('flag_segment_rules', function (Blueprint $table): void {
            $table->string('string_value')->nullable()->after('value');
            $table->boolean('value')->nullable()->default(null)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('flag_targets', function (Blueprint $table): void {
            $table->dropColumn('string_value');
        });

        Schema::table('flag_segment_rules', function (Blueprint $table): void {
            $table->dropColumn('string_value');
        });
    }
};
