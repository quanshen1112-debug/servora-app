<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/**
 * One place that talks to an AI company, so every AI feature can use Claude OR DeepSeek.
 *
 * Choose the provider in .env:
 *   AI_PROVIDER=claude                (default for every feature)
 *   SERVORA_DIAGNOSE_PROVIDER=deepseek (optional: a different one for the problem finder)
 *
 * It never throws: when the key is missing or the call fails it returns null, and the caller
 * falls back to its normal (non-AI) behaviour.
 */
class AiClient
{
    public const PROVIDERS = ['claude', 'deepseek'];

    /** Which provider a feature should use ("diagnose", ...). */
    public static function providerFor(string $feature): string
    {
        $provider = strtolower((string) config("servora.ai.features.{$feature}", config('servora.ai.provider', 'claude')));

        return in_array($provider, self::PROVIDERS, true) ? $provider : 'claude';
    }

    public static function available(string $provider): bool
    {
        return in_array($provider, self::PROVIDERS, true) && (bool) config("servora.ai.{$provider}.key");
    }

    /** Sends one system + user prompt and returns the AI's text, or null. */
    public static function ask(string $system, string $prompt, int $maxTokens = 600, ?string $provider = null): ?string
    {
        $provider ??= (string) config('servora.ai.provider', 'claude');

        if (! self::available($provider)) {
            return null;
        }

        $cfg     = config("servora.ai.{$provider}");
        $timeout = (int) config('servora.ai.timeout', 15);

        try {
            if ($provider === 'deepseek') {
                $response = Http::withToken($cfg['key'])->timeout($timeout)->post($cfg['url'], [
                    'model'           => $cfg['model'],
                    'max_tokens'      => $maxTokens,
                    'temperature'     => 0.2,
                    'response_format' => ['type' => 'json_object'],
                    'messages'        => [
                        ['role' => 'system', 'content' => $system],
                        ['role' => 'user', 'content' => $prompt],
                    ],
                ]);
                $text = $response->json('choices.0.message.content');
            } else {
                $response = Http::withHeaders([
                    'x-api-key'         => $cfg['key'],
                    'anthropic-version' => '2023-06-01',
                ])->timeout($timeout)->post($cfg['url'], [
                    'model'      => $cfg['model'],
                    'max_tokens' => $maxTokens,
                    'system'     => $system,
                    'messages'   => [['role' => 'user', 'content' => $prompt]],
                ]);
                // Newer models may put a "thinking" block first, so join every "text" block.
                $text = collect($response->json('content', []))->where('type', 'text')->pluck('text')->implode('');
            }

            if (! $response->successful()) {
                report(new \RuntimeException("AI call to {$provider} failed with HTTP " . $response->status()));

                return null;
            }

            $text = trim((string) $text);

            return $text === '' ? null : $text;
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }
}
