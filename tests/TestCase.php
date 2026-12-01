<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

abstract class TestCase extends BaseTestCase
{
    private ?string $tenantFixturePath = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantFixturePath = storage_path('framework/testing/tenant-configs/'.Str::uuid());
        config([
            'app.url' => 'http://nextsid.example.test',
            'villages.default' => 'desa-contoh',
            'villages.path' => $this->tenantFixturePath,
        ]);
        $this->withServerVariables([
            'HTTP_HOST' => 'nextsid.example.test',
            'SERVER_NAME' => 'nextsid.example.test',
        ]);

        foreach ([
            'desa-contoh' => [
                'name' => 'Desa Contoh',
                'database' => 'nextsid_desa_contoh',
                'domains' => ['desa-contoh.example.test'],
            ],
            'desa-kedua' => [
                'name' => 'Desa Kedua',
                'database' => 'nextsid_desa_kedua',
                'domains' => ['desa-kedua.example.test'],
            ],
        ] as $slug => $village) {
            $directory = $this->tenantFixturePath.DIRECTORY_SEPARATOR.$slug;
            File::ensureDirectoryExists($directory);
            File::put($directory.DIRECTORY_SEPARATOR.'village.json', json_encode($village, JSON_THROW_ON_ERROR));
        }
    }

    protected function tearDown(): void
    {
        if ($this->tenantFixturePath !== null && is_dir($this->tenantFixturePath)) {
            File::deleteDirectory($this->tenantFixturePath);
        }

        parent::tearDown();
    }

    /**
     * Load a CAPTCHA form and submit its answer, keeping auth/comment tests realistic.
     */
    protected function postWithCaptcha(string $uri, array $data, bool $correctAnswer = true): TestResponse
    {
        $formUri = parse_url($uri, PHP_URL_PATH);
        if (! is_string($formUri)) {
            throw new \InvalidArgumentException('A valid form URL is required.');
        }
        if (str_ends_with($formUri, '/komentar')) {
            $formUri = substr($formUri, 0, -strlen('/komentar'));
        }

        $form = $this->get($formUri)->assertOk();
        $sessionCookie = collect($form->headers->getCookies())
            ->first(fn ($cookie): bool => $cookie->getName() === config('session.cookie'));
        if ($sessionCookie !== null) {
            $this->withCookie($sessionCookie->getName(), $sessionCookie->getValue())
                ->disableCookieEncryption();
        }
        $html = $form->getContent();
        preg_match('/name="captcha_token"\s+value="([^"]+)"/', $html, $tokenMatch);
        preg_match('/data-captcha-question[^>]*>(.*?)<\//s', $html, $questionMatch);
        $question = html_entity_decode(strip_tags($questionMatch[1] ?? ''), ENT_QUOTES | ENT_HTML5);
        preg_match('/(\d+)\s*\+\s*(\d+)/', $question, $numbers);

        $this->assertNotEmpty($tokenMatch[1] ?? null, 'The form did not render a CAPTCHA token.');
        $this->assertCount(3, $numbers, 'The form did not render a readable CAPTCHA question.');
        $challenge = $this->app['session.store']->get('nextsid.captcha_challenges', []);
        $this->assertArrayHasKey($tokenMatch[1], $challenge, 'The form did not store its CAPTCHA challenge.');

        return $this->post($uri, array_merge($data, [
            'captcha_token' => $tokenMatch[1],
            'captcha_answer' => (string) ((int) $numbers[1] + (int) $numbers[2] + ($correctAnswer ? 0 : 1)),
        ]));
    }
}
