<?php

namespace App\Services;

use App\Models\LetterFormat;
use Illuminate\Validation\ValidationException;

class LetterTemplateRenderer
{
    public function __construct(private readonly ArticleHtmlSanitizer $sanitizer) {}

    /**
     * @param  array<string, string|int|null>  $values
     */
    public function render(LetterFormat $format, array $values): string
    {
        $template = preg_replace_callback(
            '/\{\{\s*([a-z][a-z0-9_]*)\s*\}\}/',
            static function (array $matches) use ($values): string {
                if (! array_key_exists($matches[1], $values)) {
                    throw ValidationException::withMessages([
                        'template' => "Nilai template [{$matches[1]}] tidak tersedia.",
                    ]);
                }

                return e((string) ($values[$matches[1]] ?? ''));
            },
            $format->template,
        );

        if ($template === null) {
            throw new \RuntimeException('Template surat tidak dapat diproses.');
        }

        return $this->sanitizer->sanitize($template);
    }
}
