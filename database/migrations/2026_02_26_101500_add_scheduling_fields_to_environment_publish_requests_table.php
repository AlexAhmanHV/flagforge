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
        Schema::table('environment_publish_requests', function (Blueprint $table): void {
            $table->timestamp('scheduled_for')->nullable()->after('required_approvals');
            $table->timestamp('published_at')->nullable()->after('reviewed_at');
            $table->foreignId('published_by_user_id')->nullable()->after('published_at')->constrained('users')->nullOnDelete();

            $table->index(['status', 'scheduled_for'], 'publish_requests_status_scheduled_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('environment_publish_requests', function (Blueprint $table): void {
            $table->dropIndex('publish_requests_status_scheduled_idx');
            $table->dropConstrainedForeignId('published_by_user_id');
            $table->dropColumn(['scheduled_for', 'published_at']);
        });
    }
};
