<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CaptchaChallenge
{
    private const SESSION_KEY = 'nextsid.captcha_challenges';

    private const LIFETIME_SECONDS = 900;

    public function issue(Request $request, string $context): array
    {
        $token = Str::random(48);
        $left = random_int(1, 9);
        $right = random_int(1, 9);
        $challenges = $request->session()->get(self::SESSION_KEY, []);
        $challenges = array_filter(
            $challenges,
            fn (array $challenge): bool => ($challenge['expires_at'] ?? 0) > now()->timestamp,
        );
        if (count($challenges) >= 8) {
            $challenges = array_slice($challenges, -7, null, true);
        }

        $challenges[$token] = [
            'context' => $context,
            'answer' => $this->hashAnswer((string) ($left + $right)),
            'expires_at' => now()->timestamp + self::LIFETIME_SECONDS,
        ];
        $request->session()->put(self::SESSION_KEY, $challenges);

        return [
            'token' => $token,
            'question' => "{$left} + {$right} = ?",
        ];
    }

    public function assertValid(Request $request, string $context): void
    {
        $token = $request->string('captcha_token')->toString();
        $answer = $request->string('captcha_answer')->trim()->toString();
        $challenges = $request->session()->get(self::SESSION_KEY, []);
        $challenge = $challenges[$token] ?? null;
        unset($challenges[$token]);
        $request->session()->put(self::SESSION_KEY, $challenges);

        if (
            ! is_array($challenge)
            || ($challenge['context'] ?? null) !== $context
            || ($challenge['expires_at'] ?? 0) <= now()->timestamp
            || ! is_string($challenge['answer'] ?? null)
            || ! hash_equals($challenge['answer'], $this->hashAnswer($answer))
        ) {
            throw ValidationException::withMessages([
                'captcha_answer' => 'Jawaban verifikasi tidak sesuai atau sudah kedaluwarsa. Muat ulang halaman dan coba lagi.',
            ]);
        }
    }

    private function hashAnswer(string $answer): string
    {
        return hash_hmac('sha256', $answer, (string) config('app.key'));
    }
}
