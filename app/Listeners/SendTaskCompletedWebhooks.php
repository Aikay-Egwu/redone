<?php

namespace App\Listeners;

use App\Events\TaskCompleted;
use App\Models\Webhook;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * POSTs a signed `task.completed` payload to every active webhook owned by
 * the organisation behind the completed task's project.
 */
class SendTaskCompletedWebhooks
{
    public function handle(TaskCompleted $event): void
    {
        $project = $event->task->project;

        if ($project === null) {
            return;
        }

        $webhooks = Webhook::query()
            ->where('organisation_id', $project->organisation_id)
            ->where('event', 'task.completed')
            ->where('is_active', true)
            ->get();

        if ($webhooks->isEmpty()) {
            return;
        }

        $payload = [
            'event' => 'task.completed',
            'sent_at' => now()->toIso8601String(),
            'task' => [
                'id' => $event->task->id,
                'title' => $event->task->title,
                'status' => $event->task->status,
                'priority' => $event->task->priority,
                'completed_at' => $event->task->completed_at?->toIso8601String(),
                'project' => $project->only(['id', 'name']),
                'team' => $event->task->team?->only(['id', 'name']),
            ],
            'actor' => ['id' => $event->actor->id, 'name' => $event->actor->name],
        ];

        $body = (string) json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        foreach ($webhooks as $webhook) {
            $this->deliver($webhook, $body);
        }
    }

    private function deliver(Webhook $webhook, string $body): void
    {
        $signature = hash_hmac('sha256', $body, $webhook->secret);

        try {
            $response = Http::timeout(5)
                ->withHeaders([
                    'X-Webhook-Event' => 'task.completed',
                    'X-Webhook-Signature' => 'sha256='.$signature,
                    'Content-Type' => 'application/json',
                ])
                ->withBody($body, 'application/json')
                ->post($webhook->url);

            $webhook->forceFill([
                'last_triggered_at' => now(),
                'last_status' => $response->status(),
            ])->save();
        } catch (ConnectionException $exception) {
            Log::warning('Task webhook delivery failed', [
                'webhook_id' => $webhook->id,
                'url' => $webhook->url,
                'error' => $exception->getMessage(),
            ]);

            // 0 marks an unreachable endpoint so the UI can show attention.
            $webhook->forceFill([
                'last_triggered_at' => now(),
                'last_status' => 0,
            ])->save();
        }
    }
}
