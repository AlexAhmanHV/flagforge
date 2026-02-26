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
        Schema::create('environment_publish_request_approvals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('publish_request_id')->constrained('environment_publish_requests')->cascadeOnDelete();
            $table->foreignId('approved_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['publish_request_id', 'approved_by_user_id'], 'publish_request_unique_approver');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('environment_publish_request_approvals');
    }
};
