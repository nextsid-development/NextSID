<?php

namespace App\Http\Middleware;

use App\Models\ResidentServiceAccount;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureResidentServiceAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $accountId = $request->session()->get('resident_service_account_id');
        $account = $accountId
            ? ResidentServiceAccount::query()->with('resident')->find($accountId)
            : null;

        if ($account === null || $account->status !== 'approved') {
            $request->session()->forget('resident_service_account_id');

            return redirect()->to($this->servicePath($request).'/masuk');
        }

        $request->attributes->set('resident_service_account', $account);

        return $next($request);
    }

    private function servicePath(Request $request): string
    {
        return rtrim((string) $request->attributes->get('village_home_path'), '/').'/layanan-mandiri';
    }
}
