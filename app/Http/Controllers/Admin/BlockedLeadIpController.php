<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\LeadIpBlocker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BlockedLeadIpController extends Controller
{
    public function index(): Response
    {
        $blockedIps = DB::table('blocked_lead_ips')->orderByDesc('id')->get();

        return response()->view('admin.blocked-ips', compact('blockedIps'))
            ->header('Cache-Control', 'private, no-store, max-age=0');
    }

    public function store(Request $request, LeadIpBlocker $ipBlocker): RedirectResponse
    {
        $data = $request->validate(['ip_address' => ['required', 'ip']]);
        $ipAddress = $ipBlocker->normalize($data['ip_address']);

        if ($ipAddress === null) {
            throw ValidationException::withMessages(['ip_address' => 'Indirizzo IP non valido.']);
        }

        DB::table('blocked_lead_ips')->insertOrIgnore([
            'ip_address' => $ipAddress,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('status', 'Indirizzo IP bloccato per tutte le landing.');
    }

    public function destroy(int $blockedIp): RedirectResponse
    {
        $deleted = DB::table('blocked_lead_ips')->where('id', $blockedIp)->delete();

        abort_if($deleted === 0, 404);

        return back()->with('status', 'Indirizzo IP sbloccato.');
    }
}
