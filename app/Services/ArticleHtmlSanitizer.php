<?php

namespace App\Services;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class ArticleHtmlSanitizer
{
    private HtmlSanitizer $sanitizer;

    public function __construct()
    {
        $config = (new HtmlSanitizerConfig)
            ->allowSafeElements()
            ->dropElement('img')
            ->allowRelativeLinks()
            ->withMaxInputLength(400_000);

        $this->sanitizer = new HtmlSanitizer($config);
    }

    public function sanitize(string $content): string
    {
        if (! preg_match('/<\/?[a-z][^>]*>/i', $content)) {
            $paragraphs = preg_split('/(?:\r\n|\r|\n){2,}/', trim($content)) ?: [];
            $content = implode('', array_map(
                static fn (string $paragraph): string => '<p>'.nl2br(e($paragraph)).'</p>',
                array_filter($paragraphs, static fn (string $paragraph): bool => trim($paragraph) !== ''),
            ));
        }

        return $this->sanitizer->sanitize($content);
    }
}
