<?php

namespace App\Http\Controllers;

use App\Models\WebArticle;
use App\Models\WebComment;
use App\Services\CaptchaChallenge;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PublicWebCommentController extends Controller
{
    public function store(Request $request, string $slug, CaptchaChallenge $captcha): RedirectResponse
    {
        $article = WebArticle::query()
            ->where('slug', $slug)
            ->where('status', WebArticle::STATUS_PUBLISHED)
            ->where('published_at', '<=', now())
            ->where('comments_enabled', true)
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->firstOrFail();

        $data = $request->validate([
            'author_name' => ['required', 'string', 'max:80'],
            'author_email' => ['nullable', 'email', 'max:254'],
            'author_phone' => ['nullable', 'string', 'max:32'],
            'body' => ['required', 'string', 'max:5000'],
            'captcha_token' => ['required', 'string', 'size:48'],
            'captcha_answer' => ['required', 'digits_between:1,2'],
        ]);
        $captcha->assertValid($request, 'article-comment:'.$article->id);
        unset($data['captcha_token'], $data['captcha_answer']);

        WebComment::create([
            ...$data,
            'article_id' => $article->id,
            'status' => WebComment::STATUS_PENDING,
        ]);

        return redirect()
            ->to(rtrim((string) $request->attributes->get('village_home_path'), '/').'/artikel/'.$article->slug)
            ->with('comment_status', 'Komentar terkirim dan menunggu moderasi.')
            ->withFragment('komentar');
    }
}
