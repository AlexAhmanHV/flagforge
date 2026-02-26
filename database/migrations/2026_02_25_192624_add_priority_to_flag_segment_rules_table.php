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
        Schema::table('flag_segment_rules', function (Blueprint $table): void {
            $table->unsignedSmallInteger('priority')->default(100)->after('value');
            $table->index(['flag_id', 'environment_id', 'priority'], 'ff_segment_priority_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('flag_segment_rules', function (Blueprint $table): void {
            $table->dropIndex('ff_segment_priority_idx');
            $table->dropColumn('priority');
        });
    }
};
