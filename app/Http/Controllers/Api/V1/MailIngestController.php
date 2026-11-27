<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Tasks\CreateTaskAction;
use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Turns an inbound email into a task.
 *
 * The route is permanently signed and registered with the mail provider
 * (Postmark, Mailgun, SES or a local relay), which posts the parsed message.
 * The recipient address carries the capture token: `tasks+{token}@domain`.
 */
class MailIngestController extends Controller
{
    public function __invoke(Request $request, CreateTaskAction $createTask): JsonResponse
    {
        $request->validate([
            'subject' => ['nullable', 'string', 'max:255'],
            'Subject' => ['nullable', 'string', 'max:255'],
            'text' => ['nullable', 'string', 'max:100000'],
            'TextBody' => ['nullable', 'string', 'max:100000'],
            'body-plain' => ['nullable', 'string', 'max:100000'],
            'ingest_token' => ['nullable', 'string', 'max:64'],
        ]);

        $subject = trim((string) ($request->input('subject') ?? $request->input('Subject') ?? ''));
        $body = (string) ($request->input('text') ?? $request->input('TextBody') ?? $request->input('body-plain') ?? '');

        if ($subject === '' && trim($body) === '') {
            abort(422, 'The message has no subject or body.');
        }

        $token = $this->resolveToken($request);

        if ($token === null) {
            abort(422, 'No ingest token found on the message.');
        }

        $user = User::query()->where('ingest_token', $token)->first();
        $project = $user === null
            ? Project::query()->where('ingest_token', $token)->first()
            : null;

        /** @var User|null $actor */
        $actor = $user ?? $project?->creator;

        if ($actor === null) {
            abort(422, 'Unknown ingest token.');
        }

        $task = $createTask->execute($actor, [
            'title' => Str::limit($subject !== '' ? $subject : 'Task from email', 255, ''),
            'notes' => trim($body) !== '' ? $body : null,
            'project_id' => $project?->id,
        ]);

        return response()->json(['data' => $task], 201);
    }

    /**
     * Pull the capture token from an explicit field or the recipient list.
     */
    private function resolveToken(Request $request): ?string
    {
        $explicit = $request->input('ingest_token');

        if (is_string($explicit) && $explicit !== '') {
            return $explicit;
        }

        $addresses = [];

        foreach (['To', 'to', 'recipient', 'Recipient'] as $key) {
            foreach ((array) $request->input($key) as $value) {
                if (is_string($value)) {
                    $addresses[] = $value;
                }
            }
        }

        foreach ((array) $request->input('ToFull', []) as $entry) {
            if (is_array($entry) && isset($entry['Email']) && is_string($entry['Email'])) {
                $addresses[] = $entry['Email'];
            }
        }

        foreach ($addresses as $address) {
            if (preg_match('/tasks\+([A-Za-z0-9]{8,64})@/', $address, $matches) === 1) {
                return $matches[1];
            }
        }

        return null;
    }
}
