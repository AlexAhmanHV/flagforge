<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('environments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('key', 20);
            $table->string('name');
            $table->timestamps();
            $table->unique(['project_id', 'key']);
        });

        Schema::create('api_keys', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('prefix', 20);
            $table->string('key_hash', 64)->unique();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('feature_flags', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('key');
            $table->text('description')->nullable();
            $table->string('type', 20)->default('BOOLEAN');
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->unique(['project_id', 'key']);
        });

        Schema::create('flag_rules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('flag_id')->constrained('feature_flags')->cascadeOnDelete();
            $table->foreignId('environment_id')->constrained('environments')->cascadeOnDelete();
            $table->boolean('enabled')->default(false);
            $table->unsignedTinyInteger('rollout_percentage')->default(0);
            $table->string('salt', 120);
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['flag_id', 'environment_id']);
        });

        Schema::create('flag_targets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('flag_id')->constrained('feature_flags')->cascadeOnDelete();
            $table->foreignId('environment_id')->constrained('environments')->cascadeOnDelete();
            $table->string('user_key');
            $table->boolean('value');
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['flag_id', 'environment_id', 'user_key']);
        });

        Schema::create('segments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();
            $table->unique(['project_id', 'name']);
        });

        Schema::create('segment_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('segment_id')->constrained('segments')->cascadeOnDelete();
            $table->string('user_key');
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['segment_id', 'user_key']);
        });

        Schema::create('flag_segment_rules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('flag_id')->constrained('feature_flags')->cascadeOnDelete();
            $table->foreignId('environment_id')->constrained('environments')->cascadeOnDelete();
            $table->foreignId('segment_id')->constrained('segments')->cascadeOnDelete();
            $table->boolean('value')->default(true);
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['flag_id', 'environment_id', 'segment_id']);
        });

        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action');
            $table->string('entity_type');
            $table->string('entity_id');
            $table->jsonb('before')->nullable();
            $table->jsonb('after')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('flag_segment_rules');
        Schema::dropIfExists('segment_members');
        Schema::dropIfExists('segments');
        Schema::dropIfExists('flag_targets');
        Schema::dropIfExists('flag_rules');
        Schema::dropIfExists('feature_flags');
        Schema::dropIfExists('api_keys');
        Schema::dropIfExists('environments');
        Schema::dropIfExists('projects');
    }
};
