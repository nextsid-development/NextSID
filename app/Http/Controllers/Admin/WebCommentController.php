<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WebComment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WebCommentController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', '');
        abort_unless(in_array($status, ['', WebComment::STATUS_PENDING, WebComment::STATUS_APPROVED, WebComment::STATUS_HIDDEN], true), 404);

        return view('admin.web.comments.index', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'status' => $status,
            'comments' => WebComment::query()
                ->with('article')
                ->whereNull('parent_id')
                ->when($status !== '', fn ($query) => $query->where('status', $status))
                ->latest()
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    public function edit(Request $request, WebComment $comment): View
    {
        return view('admin.web.comments.form', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'comment' => $comment,
        ]);
    }

    public function update(Request $request, WebComment $comment): RedirectResponse
    {
        $data = $request->validate([
            'author_name' => ['required', 'string', 'max:80'],
            'author_email' => ['nullable', 'email', 'max:254'],
            'author_phone' => ['nullable', 'string', 'max:32'],
            'body' => ['required', 'string', 'max:5000'],
            'status' => ['required', Rule::in([
                WebComment::STATUS_PENDING,
                WebComment::STATUS_APPROVED,
                WebComment::STATUS_HIDDEN,
            ])],
        ]);

        $comment->update($data);

        return $this->redirectToIndex($request, 'Komentar berhasil diperbarui.');
    }

    public function show(Request $request, WebComment $comment): View
    {
        abort_if($comment->parent_id !== null, 404);

        return view('admin.web.comments.show', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'publicPath' => rtrim((string) $request->attributes->get('village_home_path'), '/'),
            'comment' => $comment->load(['article', 'children']),
        ]);
    }

    public function reply(Request $request, WebComment $comment): RedirectResponse
    {
        abort_if($comment->parent_id !== null, 404);
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);

        WebComment::create([
            'article_id' => $comment->article_id,
            'parent_id' => $comment->id,
            'created_by' => $request->user()->getAuthIdentifier(),
            'author_name' => $request->user()->name,
            'body' => $data['body'],
            'status' => WebComment::STATUS_APPROVED,
            'is_admin_reply' => true,
        ]);

        if ($comment->status !== WebComment::STATUS_APPROVED) {
            $comment->update(['status' => WebComment::STATUS_APPROVED]);
        }

        return redirect()
            ->to($request->attributes->get('admin_path').'/admin-web/komentar/'.$comment->id)
            ->with('status', 'Balasan berhasil dikirim.');
    }

    public function updateStatus(Request $request, WebComment $comment): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([
                WebComment::STATUS_PENDING,
                WebComment::STATUS_APPROVED,
                WebComment::STATUS_HIDDEN,
            ])],
        ]);
        $comment->update(['status' => $data['status']]);

        return $this->redirectToIndex($request, 'Status komentar berhasil diperbarui.');
    }

    public function destroy(Request $request, WebComment $comment): RedirectResponse
    {
        $comment->delete();

        return $this->redirectToIndex($request, 'Komentar berhasil dihapus.');
    }

    private function redirectToIndex(Request $request, string $message): RedirectResponse
    {
        return redirect()
            ->to($request->attributes->get('admin_path').'/admin-web/komentar')
            ->with('status', $message);
    }
}
