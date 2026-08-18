<?php

namespace AlexKassel\LaravelWorklogManager\Http\Controllers;

use DateTimeImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use AlexKassel\LaravelWorklogManager\Facades\WorklogManager;
use AlexKassel\LaravelWorklogManager\Services\SignalNormalizer;

class WorklogWebhookController extends Controller
{
    public function __construct(
        protected SignalNormalizer $normalizer
    ) {}

    public function handle(Request $request): JsonResponse
    {
        $secret = config('worklog-manager.webhook.secret', '');
        $signature = $request->header('X-Worklog-Signature');
        $rawPayload = $request->getContent();

        // 1. Verify HMAC signature if secret is configured
        if (!empty($secret)) {
            if (empty($signature)) {
                return response()->json(['error' => 'Missing X-Worklog-Signature header'], 401);
            }

            $expectedSignature = hash_hmac('sha256', $rawPayload, $secret);
            if (!hash_equals($expectedSignature, $signature)) {
                return response()->json(['error' => 'Invalid HMAC SHA-256 signature'], 401);
            }
        }

        $data = $request->json()->all();
        if (empty($data) || !isset($data['event']) || !isset($data['user_id'])) {
            return response()->json(['error' => 'Invalid payload schema: missing event or user_id'], 422);
        }

        // 2. Verify timestamp freshness (replay protection)
        if (isset($data['timestamp'])) {
            try {
                $payloadTime = new DateTimeImmutable($data['timestamp']);
                $tolerance = (int) config('worklog-manager.webhook.tolerance_seconds', 300);
                $diff = abs(time() - $payloadTime->getTimestamp());

                if ($diff > $tolerance) {
                    return response()->json(['error' => 'Timestamp freshness check failed (replay protection)'], 401);
                }
            } catch (\Throwable $e) {
                return response()->json(['error' => 'Invalid timestamp format'], 422);
            }
        }

        // 3. Dispatch signal to WorklogManager based on event
        $userId = (string) $data['user_id'];
        $clientSlug = (string) ($data['client_slug'] ?? 'default');
        $event = (string) $data['event'];
        $payload = (array) ($data['payload'] ?? []);

        switch ($event) {
            case 'session.started':
                $context = WorklogManager::startSession(
                    userId: $userId,
                    scope: (string) ($data['scope'] ?? 'global'),
                    boundary: $payload['boundary'] ?? null,
                    clientSlug: $clientSlug
                );
                break;

            case 'session.paused':
                $context = WorklogManager::pauseSession(
                    userId: $userId,
                    reason: $payload['reason'] ?? null,
                    clientSlug: $clientSlug
                );
                break;

            case 'session.resumed':
                $context = WorklogManager::resumeSession(
                    userId: $userId,
                    clientSlug: $clientSlug
                );
                break;

            case 'session.closed':
                $context = WorklogManager::closeSession(
                    userId: $userId,
                    outcome: $payload['outcome'] ?? 'Webhook closed session',
                    nextAction: $payload['next_action'] ?? null,
                    clientSlug: $clientSlug,
                    metrics: (array) ($payload['metrics'] ?? [])
                );
                break;

            default:
                return response()->json(['error' => "Unsupported event '{$event}'"], 422);
        }

        return response()->json([
            'status' => 'accepted',
            'session_id' => $context->sessionId,
            'session_status' => $context->status,
        ], 202);
    }
}
