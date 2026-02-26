<?php

namespace Database\Seeders;

use App\Models\ApiKey;
use App\Models\EnvironmentRelease;
use App\Models\EnvironmentReleaseSnapshot;
use App\Models\EnvironmentPolicy;
use App\Models\FeatureFlag;
use App\Models\FlagRule;
use App\Models\FlagSegmentRule;
use App\Models\FlagTarget;
use App\Models\Project;
use App\Models\ProjectMembership;
use App\Models\Segment;
use App\Models\SegmentMember;
use App\Models\User;
use App\Support\ApiKeyGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class FlagForgeSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@flagforge.local'],
            ['name' => 'Admin User', 'password' => Hash::make('password'), 'role' => 'ADMIN', 'email_verified_at' => now()]
        );
        $editor = User::query()->updateOrCreate(
            ['email' => 'editor@flagforge.local'],
            ['name' => 'Editor User', 'password' => Hash::make('password'), 'role' => 'EDITOR', 'email_verified_at' => now()]
        );
        $viewer = User::query()->updateOrCreate(
            ['email' => 'viewer@flagforge.local'],
            ['name' => 'Viewer User', 'password' => Hash::make('password'), 'role' => 'VIEWER', 'email_verified_at' => now()]
        );

        $project = Project::query()->firstOrCreate(['name' => 'storefront']);
        ProjectMembership::query()->updateOrCreate(['project_id' => $project->id, 'user_id' => $admin->id], ['role' => 'ADMIN']);
        ProjectMembership::query()->updateOrCreate(['project_id' => $project->id, 'user_id' => $editor->id], ['role' => 'EDITOR']);
        ProjectMembership::query()->updateOrCreate(['project_id' => $project->id, 'user_id' => $viewer->id], ['role' => 'VIEWER']);

        $dev = $project->environments()->firstOrCreate(['key' => 'dev'], ['name' => 'Development']);
        $staging = $project->environments()->firstOrCreate(['key' => 'staging'], ['name' => 'Staging']);
        $prod = $project->environments()->firstOrCreate(['key' => 'prod'], ['name' => 'Production']);
        foreach ([$dev, $staging, $prod] as $env) {
            EnvironmentRelease::query()->firstOrCreate(
                ['environment_id' => $env->id],
                ['draft_version' => 1, 'published_version' => 1]
            );
            EnvironmentPolicy::query()->firstOrCreate(
                ['project_id' => $project->id, 'environment_id' => $env->id],
                [
                    'required_approvals' => $env->key === 'prod' ? 2 : 1,
                    'require_two_person_for_critical' => true,
                    'require_break_glass' => true,
                ]
            );
        }

        $disabled = FeatureFlag::query()->firstOrCreate(
            ['project_id' => $project->id, 'key' => 'search_v2'],
            ['type' => 'BOOLEAN', 'description' => 'Disabled feature sample']
        );
        $rollout = FeatureFlag::query()->firstOrCreate(
            ['project_id' => $project->id, 'key' => 'new_checkout'],
            ['type' => 'BOOLEAN', 'description' => '25 percent rollout sample', 'is_critical' => true]
        );
        $targeted = FeatureFlag::query()->firstOrCreate(
            ['project_id' => $project->id, 'key' => 'special_banner'],
            ['type' => 'BOOLEAN', 'description' => 'Target override sample']
        );

        foreach ([$disabled, $rollout, $targeted] as $flag) {
            foreach ([$dev, $staging, $prod] as $env) {
                FlagRule::query()->firstOrCreate(
                    ['flag_id' => $flag->id, 'environment_id' => $env->id, 'is_published' => true],
                    ['enabled' => false, 'rollout_percentage' => 0, 'salt' => bin2hex(random_bytes(8)), 'conditions' => null]
                );
                FlagRule::query()->firstOrCreate(
                    ['flag_id' => $flag->id, 'environment_id' => $env->id, 'is_published' => false],
                    ['enabled' => false, 'rollout_percentage' => 0, 'salt' => bin2hex(random_bytes(8)), 'conditions' => null]
                );
            }
        }

        FlagRule::query()->where('flag_id', $rollout->id)->where('environment_id', $prod->id)->where('is_published', true)->update(['enabled' => true, 'rollout_percentage' => 25]);
        FlagRule::query()->where('flag_id', $rollout->id)->where('environment_id', $prod->id)->where('is_published', false)->update(['enabled' => true, 'rollout_percentage' => 25]);
        FlagRule::query()->where('flag_id', $targeted->id)->where('environment_id', $prod->id)->where('is_published', true)->update(['enabled' => true, 'rollout_percentage' => 0]);
        FlagRule::query()->where('flag_id', $targeted->id)->where('environment_id', $prod->id)->where('is_published', false)->update(['enabled' => true, 'rollout_percentage' => 0]);

        FlagTarget::query()->updateOrCreate(
            ['flag_id' => $targeted->id, 'environment_id' => $prod->id, 'user_key' => 'user-123', 'is_published' => true],
            ['value' => true]
        );
        FlagTarget::query()->updateOrCreate(
            ['flag_id' => $targeted->id, 'environment_id' => $prod->id, 'user_key' => 'user-123', 'is_published' => false],
            ['value' => true]
        );

        $beta = Segment::query()->firstOrCreate(['project_id' => $project->id, 'name' => 'beta-testers']);
        $vip = Segment::query()->firstOrCreate(['project_id' => $project->id, 'name' => 'vip-customers']);

        SegmentMember::query()->firstOrCreate(['segment_id' => $beta->id, 'user_key' => 'user-beta-1']);
        SegmentMember::query()->firstOrCreate(['segment_id' => $beta->id, 'user_key' => 'user-beta-2']);
        SegmentMember::query()->firstOrCreate(['segment_id' => $vip->id, 'user_key' => 'user-vip-1']);

        FlagSegmentRule::query()->firstOrCreate([
            'flag_id' => $rollout->id,
            'environment_id' => $prod->id,
            'segment_id' => $beta->id,
            'is_published' => true,
        ], ['value' => true, 'priority' => 10]);
        FlagSegmentRule::query()->firstOrCreate([
            'flag_id' => $rollout->id,
            'environment_id' => $prod->id,
            'segment_id' => $beta->id,
            'is_published' => false,
        ], ['value' => true, 'priority' => 10]);

        $plainApiKey = ApiKeyGenerator::generatePlaintext();
        ApiKey::query()->updateOrCreate(
            ['project_id' => $project->id, 'name' => 'seeded-client'],
            ['prefix' => ApiKeyGenerator::prefix($plainApiKey), 'key_hash' => ApiKeyGenerator::hash($plainApiKey)]
        );

        if ($this->command) {
            $this->command->warn('Seed API key (shown once): '.$plainApiKey);
            $this->command->line('Admin login: admin@flagforge.local / password');
            $this->command->line('Editor login: editor@flagforge.local / password');
            $this->command->line('Viewer login: viewer@flagforge.local / password');
        }

        foreach ([$dev, $staging, $prod] as $env) {
            EnvironmentReleaseSnapshot::query()->updateOrCreate(
                ['environment_id' => $env->id, 'version' => 1],
                [
                    'project_id' => $project->id,
                    'created_by_user_id' => $admin->id,
                    'payload' => [
                        'rules' => FlagRule::query()->where('environment_id', $env->id)->where('is_published', true)->get(['flag_id', 'enabled', 'rollout_percentage', 'salt', 'conditions', 'updated_by_user_id'])->toArray(),
                        'targets' => FlagTarget::query()->where('environment_id', $env->id)->where('is_published', true)->get(['flag_id', 'user_key', 'value'])->toArray(),
                        'segment_rules' => FlagSegmentRule::query()->where('environment_id', $env->id)->where('is_published', true)->get(['flag_id', 'segment_id', 'value', 'priority'])->toArray(),
                    ],
                ]
            );
        }
    }
}
