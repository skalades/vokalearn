<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyVokaTrackApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('vokalearn.vokatrack.api_token');
        $provided = (string) ($request->bearerToken() ?: $request->header('X-VokaTrack-Token', ''));

        if ($expected === '' || ! hash_equals($expected, $provided)) {
            return response()->json([
                'message' => 'Unauthorized VokaTrack API token.',
            ], 401);
        }

        if (! $request->isMethodSafe()) {
            $webhookSecret = (string) config('vokalearn.vokatrack.webhook_secret', '');
            if (app()->isProduction() && $webhookSecret === '') {
                return response()->json([
                    'message' => 'VokaTrack webhook secret is not configured.',
                ], 503);
            }

            if ($webhookSecret !== '') {
                $timestamp = (string) $request->header('X-VokaTrack-Timestamp', '');
                if ($timestamp !== '' && (! ctype_digit($timestamp) || abs(now()->timestamp - (int) $timestamp) > 300)) {
                    return response()->json([
                        'message' => 'Expired VokaTrack webhook timestamp.',
                    ], 401);
                }

                $signature = (string) $request->header('X-VokaTrack-Signature', '');
                $rawPayload = $timestamp !== ''
                    ? "{$timestamp}.".(string) $request->getContent()
                    : (string) $request->getContent();
                $computed = hash_hmac('sha256', $rawPayload, $webhookSecret);
                if ($signature === '' || ! hash_equals($computed, $signature)) {
                    return response()->json([
                        'message' => 'Invalid VokaTrack webhook signature.',
                    ], 401);
                }
            }
        }

        return $next($request);
    }
}
