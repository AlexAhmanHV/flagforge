<?php

namespace App\Services;

use App\Mail\PublishRequestNotificationMail;
use App\Models\EnvironmentPublishRequest;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class PublishRequestNotificationService
{
    public function notifyRequested(EnvironmentPublishRequest $request): void
    {
        $recipients = $this->projectAdminEmails($request);
        $subject = "FlagForge: Publish request #{$request->id} pending";
        $body = "Project {$request->project->name}, environment {$request->environment->key}. Requested by {$request->requestedBy?->email}.";

        $this->sendMail($recipients, $subject, 'Publish Request Pending', $body);
        $this->sendWebhook('PUBLISH_REQUESTED', $subject, $request, [
            'requested_by' => $request->requestedBy?->email,
            'note' => $request->note,
            'required_approvals' => $request->required_approvals,
        ]);
    }

    public function notifyApproved(EnvironmentPublishRequest $request, User $approver, bool $final): void
    {
        $subject = $final
            ? "FlagForge: Publish request #{$request->id} approved and published"
            : "FlagForge: Publish request #{$request->id} approval recorded";
        $body = "{$approver->email} approved request #{$request->id} ({$request->approvals()->count()}/{$request->required_approvals}).";

        $recipients = collect($this->projectAdminEmails($request))
            ->merge([$request->requestedBy?->email])
            ->filter()
            ->unique()
            ->values()
            ->all();

        $this->sendMail($recipients, $subject, 'Publish Approval Update', $body);
        $this->sendWebhook($final ? 'PUBLISH_APPROVED_FINAL' : 'PUBLISH_APPROVED_STEP', $subject, $request, [
            'approved_by' => $approver->email,
            'final' => $final,
            'approval_count' => $request->approvals()->count(),
            'required_approvals' => $request->required_approvals,
        ]);
    }

    public function notifyRejected(EnvironmentPublishRequest $request, User $reviewer): void
    {
        $subject = "FlagForge: Publish request #{$request->id} rejected";
        $body = "{$reviewer->email} rejected request #{$request->id}.";
        $recipients = collect($this->projectAdminEmails($request))
            ->merge([$request->requestedBy?->email])
            ->filter()
            ->unique()
            ->values()
            ->all();

        $this->sendMail($recipients, $subject, 'Publish Request Rejected', $body);
        $this->sendWebhook('PUBLISH_REJECTED', $subject, $request, [
            'rejected_by' => $reviewer->email,
            'note' => $request->note,
        ]);
    }

    private function projectAdminEmails(EnvironmentPublishRequest $request): array
    {
        return \App\Models\ProjectMembership::query()
            ->where('project_id', $request->project_id)
            ->where('role', 'ADMIN')
            ->with('user:id,email')
            ->get()
            ->pluck('user.email')
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function sendMail(array $emails, string $subject, string $headline, string $body): void
    {
        if ($emails === []) {
            return;
        }

        try {
            Mail::to($emails)->queue(new PublishRequestNotificationMail($subject, $headline, $body));
        } catch (\Throwable $e) {
            Log::warning('flagforge.notification.mail_failed', ['message' => $e->getMessage()]);
        }
    }

    private function sendWebhook(string $event, string $text, EnvironmentPublishRequest $request, array $extra = []): void
    {
        $url = (string) config('flagforge.approval.webhook_url');
        if ($url === '') {
            return;
        }

        try {
            Http::timeout(5)->post($url, [
                'event' => $event,
                'text' => $text,
                'project' => $request->project->name,
                'environment' => $request->environment->key,
                'publish_request_id' => $request->id,
                'status' => $request->status,
                'extra' => $extra,
            ]);
        } catch (\Throwable $e) {
            Log::warning('flagforge.notification.webhook_failed', ['message' => $e->getMessage()]);
        }
    }
}
