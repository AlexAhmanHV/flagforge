<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('environment_releases', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('environment_id')->constrained('environments')->cascadeOnDelete();
            $table->unsignedInteger('draft_version')->default(1);
            $table->unsignedInteger('published_version')->default(1);
            $table->timestamps();
            $table->unique('environment_id');
        });

        Schema::table('flag_rules', function (Blueprint $table): void {
            $table->boolean('is_published')->default(true)->after('environment_id');
            $table->json('conditions')->nullable()->after('salt');
            $table->dropUnique('flag_rules_flag_id_environment_id_unique');
            $table->unique(['flag_id', 'environment_id', 'is_published'], 'flag_rules_flag_env_pub_unique');
        });

        Schema::table('flag_targets', function (Blueprint $table): void {
            $table->boolean('is_published')->default(true)->after('environment_id');
            $table->dropUnique('flag_targets_flag_id_environment_id_user_key_unique');
            $table->unique(['flag_id', 'environment_id', 'user_key', 'is_published'], 'flag_targets_flag_env_user_pub_unique');
        });

        Schema::table('flag_segment_rules', function (Blueprint $table): void {
            $table->boolean('is_published')->default(true)->after('environment_id');
            $table->dropUnique('flag_segment_rules_flag_id_environment_id_segment_id_unique');
            $table->unique(['flag_id', 'environment_id', 'segment_id', 'is_published'], 'flag_segment_rules_flag_env_segment_pub_unique');
        });

        DB::table('environment_releases')->insertUsing(
            ['environment_id', 'draft_version', 'published_version', 'created_at', 'updated_at'],
            DB::table('environments')->selectRaw('id, 1, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP')
        );

        DB::statement('
            INSERT INTO flag_rules (flag_id, environment_id, is_published, enabled, rollout_percentage, salt, conditions, updated_by_user_id, created_at, updated_at)
            SELECT flag_id, environment_id, false, enabled, rollout_percentage, salt, conditions, updated_by_user_id, created_at, updated_at
            FROM flag_rules WHERE is_published = true
        ');
        DB::statement('
            INSERT INTO flag_targets (flag_id, environment_id, is_published, user_key, value, created_at)
            SELECT flag_id, environment_id, false, user_key, value, created_at
            FROM flag_targets WHERE is_published = true
        ');
        DB::statement('
            INSERT INTO flag_segment_rules (flag_id, environment_id, is_published, segment_id, value, priority, created_at)
            SELECT flag_id, environment_id, false, segment_id, value, priority, created_at
            FROM flag_segment_rules WHERE is_published = true
        ');
    }

    public function down(): void
    {
        DB::table('flag_segment_rules')->where('is_published', false)->delete();
        DB::table('flag_targets')->where('is_published', false)->delete();
        DB::table('flag_rules')->where('is_published', false)->delete();

        Schema::table('flag_segment_rules', function (Blueprint $table): void {
            $table->dropUnique('flag_segment_rules_flag_env_segment_pub_unique');
            $table->unique(['flag_id', 'environment_id', 'segment_id']);
            $table->dropColumn('is_published');
        });
        Schema::table('flag_targets', function (Blueprint $table): void {
            $table->dropUnique('flag_targets_flag_env_user_pub_unique');
            $table->unique(['flag_id', 'environment_id', 'user_key']);
            $table->dropColumn('is_published');
        });
        Schema::table('flag_rules', function (Blueprint $table): void {
            $table->dropUnique('flag_rules_flag_env_pub_unique');
            $table->unique(['flag_id', 'environment_id']);
            $table->dropColumn(['is_published', 'conditions']);
        });

        Schema::dropIfExists('environment_releases');
    }
};
