<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ResidentServiceAccount;
use App\Models\ResidentServiceMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ResidentServiceMessageAdminController extends Controller
{
    public function index(Request $request): View
    {
        $box = (string) $request->query('box', 'inbox');
        if (! in_array($box, ['inbox', 'outbox', 'archived'], true)) {
            $box = 'inbox';
        }
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');

        $messages = ResidentServiceMessage::query()
            ->with('account.resident')
            ->when($box === 'inbox', fn ($query) => $query
                ->where('sender_type', ResidentServiceMessage::SENDER_RESIDENT)
                ->where('is_archived', false))
            ->when($box === 'outbox', fn ($query) => $query
                ->where('sender_type', ResidentServiceMessage::SENDER_VILLAGE)
                ->where('is_archived', false))
            ->when($box === 'archived', fn ($query) => $query->where('is_archived', true))
            ->when(in_array($status, ['unread', 'read'], true), fn ($query) => $query->where('is_read', $status === 'read'))
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                $query->where('subject', 'like', '%'.$search.'%')
                    ->orWhere('body', 'like', '%'.$search.'%')
                    ->orWhereHas('account.resident', fn ($query) => $query
                        ->where('name', 'like', '%'.$search.'%')
                        ->orWhere('nik', 'like', '%'.$search.'%'));
            }))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.service-messages.index', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'messages' => $messages,
            'box' => $box,
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function compose(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $accounts = $search === ''
            ? collect()
            : ResidentServiceAccount::query()
                ->with('resident')
                ->where('status', 'approved')
                ->whereHas('resident', fn ($query) => $query
                    ->where('name', 'like', '%'.$search.'%')
                    ->orWhere('nik', 'like', '%'.$search.'%'))
                ->orderBy('id')
                ->limit(30)
                ->get();

        return view('admin.service-messages.compose', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'search' => $search,
            'accounts' => $accounts,
        ]);
    }

    public function send(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'account_id' => ['required', 'integer', 'exists:resident_service_accounts,id'],
            'subject' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'min:2', 'max:5000'],
        ]);
        $account = ResidentServiceAccount::query()
            ->where('status', 'approved')
            ->findOrFail($data['account_id']);

        $account->messages()->create([
            'sender_type' => ResidentServiceMessage::SENDER_VILLAGE,
            'subject' => trim($data['subject']),
            'body' => trim($data['body']),
        ]);

        return redirect()
            ->to($request->attributes->get('admin_path').'/kotak-pesan?box=outbox')
            ->with('status', 'Pesan berhasil dikirim kepada warga.');
    }

    public function show(Request $request, ResidentServiceMessage $message): View
    {
        $message->load('account.resident');

        if ($message->sender_type === ResidentServiceMessage::SENDER_RESIDENT && ! $message->is_read) {
            $message->update(['is_read' => true, 'read_at' => now()]);
        }

        return view('admin.service-messages.show', [
            'village' => $request->attributes->get('village'),
            'adminPath' => $request->attributes->get('admin_path'),
            'message' => $message,
        ]);
    }

    public function reply(Request $request, ResidentServiceMessage $message): RedirectResponse
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'min:2', 'max:5000'],
        ]);
        $message->account->messages()->create([
            'sender_type' => ResidentServiceMessage::SENDER_VILLAGE,
            'subject' => trim($data['subject']),
            'body' => trim($data['body']),
        ]);

        return redirect()
            ->to($request->attributes->get('admin_path').'/kotak-pesan/'.$message->id)
            ->with('status', 'Balasan berhasil dikirim kepada warga.');
    }

    public function archive(Request $request, ResidentServiceMessage $message): RedirectResponse
    {
        $message->update(['is_archived' => true]);

        return redirect()
            ->to($request->attributes->get('admin_path').'/kotak-pesan?box=archived')
            ->with('status', 'Pesan berhasil diarsipkan.');
    }
}
