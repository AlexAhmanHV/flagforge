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
        Schema::table('flag_rules', function (Blueprint $table): void {
            // Value returned for STRING-type flags when disabled or when no
            // target/segment/rollout variant matches. Unused for BOOLEAN flags.
            $table->string('default_value')->nullable()->after('salt');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('flag_rules', function (Blueprint $table): void {
            $table->dropColumn('default_value');
        });
    }
};
