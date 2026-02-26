<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('feature_flags', function (Blueprint $table): void {
            $table->boolean('is_critical')->default(false)->after('type');
        });

        Schema::create('environment_policies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('environment_id')->constrained('environments')->cascadeOnDelete();
            $table->unsignedTinyInteger('required_approvals')->default(1);
            $table->boolean('require_two_person_for_critical')->default(true);
            $table->boolean('require_break_glass')->default(true);
            $table->timestamps();
            $table->unique(['project_id', 'environment_id']);
        });

        Schema::table('environment_publish_requests', function (Blueprint $table): void {
            $table->boolean('includes_critical_changes')->default(false)->after('required_approvals');
        });

        Schema::create('environment_release_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('environment_id')->constrained('environments')->cascadeOnDelete();
            $table->foreignId('publish_request_id')->nullable()->constrained('environment_publish_requests')->nullOnDelete();
            $table->foreignId('snapshot_id')->nullable()->constrained('environment_release_snapshots')->nullOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event_type', 80);
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['environment_id', 'created_at']);
            $table->index(['event_type', 'created_at']);
        });

        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->string('previous_checksum', 64)->nullable()->after('after');
            $table->string('checksum', 64)->nullable()->after('previous_checksum');
            $table->index('checksum');
        });

        $previous = null;
        DB::table('audit_logs')->orderBy('id')->get()->each(function ($row) use (&$previous): void {
            $payload = json_encode([
                'actor_user_id' => $row->actor_user_id,
                'action' => $row->action,
                'entity_type' => $row->entity_type,
                'entity_id' => $row->entity_id,
                'before' => json_decode((string) ($row->before ?? 'null'), true),
                'after' => json_decode((string) ($row->after ?? 'null'), true),
                'created_at' => $row->created_at,
            ], JSON_UNESCAPED_SLASHES);
            $checksum = hash('sha256', ($previous ?: 'GENESIS').'|'.$payload);

            DB::table('audit_logs')->where('id', $row->id)->update([
                'previous_checksum' => $previous,
                'checksum' => $checksum,
            ]);
            $previous = $checksum;
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->dropIndex(['checksum']);
            $table->dropColumn(['previous_checksum', 'checksum']);
        });

        Schema::dropIfExists('environment_release_events');

        Schema::table('environment_publish_requests', function (Blueprint $table): void {
            $table->dropColumn('includes_critical_changes');
        });

        Schema::dropIfExists('environment_policies');

        Schema::table('feature_flags', function (Blueprint $table): void {
            $table->dropColumn('is_critical');
        });
    }
};
