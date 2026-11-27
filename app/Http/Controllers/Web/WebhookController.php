<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWebhookRequest;
use App\Models\Organisation;
use App\Models\Webhook;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Organisation-admin tooling for outbound automation endpoints.
 */
class WebhookController extends Controller
{
    public function store(StoreWebhookRequest $request, Organisation $organisation): RedirectResponse
    {
        $this->authorize('update', $organisation);

        $organisation->webhooks()->create([
            'created_by' => $request->user()->id,
            'name' => $request->validated('name'),
            'url' => $request->validated('url'),
            'secret' => Str::random(48),
            'event' => 'task.completed',
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Webhook added.');
    }

    public function destroy(Request $request, Organisation $organisation, Webhook $webhook): RedirectResponse
    {
        $this->authorize('update', $organisation);
        $this->ensureBelongs($organisation, $webhook);

        $webhook->delete();

        return back()->with('success', 'Webhook removed.');
    }

    /**
     * Send a signed sample payload so admins can verify their endpoint.
     */
    public function test(Request $request, Organisation $organisation, Webhook $webhook): RedirectResponse
    {
        $this->authorize('update', $organisation);
        $this->ensureBelongs($organisation, $webhook);

        $body = (string) json_encode([
            'event' => 'webhook.test',
            'sent_at' => now()->toIso8601String(),
            'organisation' => ['id' => $organisation->id, 'name' => $organisation->name],
            'actor' => ['id' => $request->user()->id, 'name' => $request->user()->name],
        ], JSON_UNESCAPED_SLASHES);

        $status = 0;

        try {
            $response = Http::timeout(5)
                ->withHeaders([
                    'X-Webhook-Event' => 'webhook.test',
                    'X-Webhook-Signature' => 'sha256='.hash_hmac('sha256', $body, $webhook->secret),
                    'Content-Type' => 'application/json',
                ])
                ->withBody($body, 'application/json')
                ->post($webhook->url);

            $status = $response->status();
        } catch (Throwable) {
            $status = 0;
        }

        $webhook->forceFill([
            'last_triggered_at' => now(),
            'last_status' => $status,
        ])->save();

        return back()->with(
            $status >= 200 && $status < 300 ? 'success' : 'error',
            $status === 0
                ? 'The endpoint could not be reached.'
                : 'Test delivery returned HTTP '.$status.'.',
        );
    }

    private function ensureBelongs(Organisation $organisation, Webhook $webhook): void
    {
        abort_unless($webhook->organisation_id === $organisation->id, 404);
    }
}
