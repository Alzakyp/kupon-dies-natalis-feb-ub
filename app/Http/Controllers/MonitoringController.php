<?php

namespace App\Http\Controllers;

use App\Models\PendingRegistration;
use App\Models\StudentRegistry;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class MonitoringController extends Controller
{
    public function authenticate(Request $request)
    {
        $data = $request->validate(['password' => 'required|string']);
        if (!hash_equals('febub2026', $data['password'])) return back()->withErrors(['password' => 'Password monitoring tidak valid.']);
        $request->session()->regenerate();
        $request->session()->put('monitoring_authenticated', true);
        return redirect(url('/monitoring'));
    }

    public function dashboard(Request $request)
    {
        if ($request->session()->get('monitoring_authenticated') !== true) return view('monitoring.login');
        $term = strtolower(trim($request->string('q')->value()));
        $type = $request->get('type'); $mail = $request->get('mail'); $scan = $request->get('scan');
        $tickets = Ticket::with('studentRegistry')->get()->map(fn ($row) => $this->item($row, true));
        $pending = PendingRegistration::with('studentRegistry')->get()->map(fn ($row) => $this->item($row, false));
        $items = $tickets->concat($pending)->filter(function ($item) use ($term, $type, $mail, $scan) {
            if ($term && !str_contains(strtolower($item->name.' '.$item->nim.' '.$item->email), $term)) return false;
            if (in_array($type, ['alumni', 'active_student', 'civitas_ub'], true) && $item->registration_type !== $type) return false;
            if ($mail === 'sent' && !$item->emailed_at) return false;
            if ($mail === 'pending' && $item->emailed_at) return false;
            if ($scan === 'scanned' && !$item->checked_in_at) return false;
            if ($scan === 'unscanned' && (!$item->verified || $item->checked_in_at)) return false;
            return true;
        })->sortByDesc(fn ($item) => sprintf('%s-%010d', $item->created_at->format('Y-m-d H:i:s.u'), $item->id))->values();
        $page = LengthAwarePaginator::resolveCurrentPage();
        $participants = new LengthAwarePaginator($items->forPage($page, 10), $items->count(), 10, $page, ['path' => $request->url(), 'query' => $request->query()]);
        return view('monitoring.dashboard', [
            'tickets' => $participants, 'total' => Ticket::count(),
            'active' => StudentRegistry::where('registration_type', 'active_student')->count(),
            'alumni' => StudentRegistry::where('registration_type', 'alumni')->count(),
            'sent' => Ticket::whereNotNull('emailed_at')->count(), 'civitas' => Ticket::where('registration_type', 'civitas_ub')->count(), 'pendingOtp' => PendingRegistration::count(),
        ]);
    }

    private function item(Ticket|PendingRegistration $row, bool $verified): object
    {
        return (object) [
            'id' => $row->id, 'name' => $row->studentRegistry?->name ?? data_get($row->manual_identity, 'name', '—'),
            'nim' => $row->nim ?? $row->studentRegistry?->nim ?? '—', 'registration_type' => $row->registration_type,
            'study_program' => $row->registration_type === 'civitas_ub' ? data_get($row->manual_identity, 'unit', '—') : ($row->studentRegistry?->study_program ?? data_get($row->manual_identity, 'study_program', '—')),
            'email' => $row->email, 'phone' => $row->phone, 'verified' => $verified,
            'emailed_at' => $verified ? $row->emailed_at : null, 'otp_expires_at' => $verified ? null : $row->otp_expires_at,
            'otp_bypassed_at' => $verified ? $row->otp_bypassed_at : null,
            'checked_in_at' => $verified ? $row->checked_in_at : null, 'created_at' => $row->created_at,
        ];
    }

    public function retryCivitas(Request $request)
    {
        abort_unless($request->session()->get('monitoring_authenticated') === true, 403);
        $tickets = Ticket::where('registration_type', 'civitas_ub')->where('email', 'like', '%@ub.ac.id')->whereNull('emailed_at')->latest()->get();
        if ($request->isMethod('post')) {
            $ticket = $tickets->firstWhere('id', (int) $request->input('ticket_id'));
            // Retry otomatis bisa mendahului klik staf pada daftar yang belum dimuat ulang.
            if (!$ticket && Ticket::whereKey((int) $request->input('ticket_id'))->where('registration_type', 'civitas_ub')->where('email', 'like', '%@ub.ac.id')->whereNotNull('emailed_at')->exists())
                return back()->with('success', 'Tiket ini sudah terkirim.');
            abort_unless($ticket, 404);
            \App\Jobs\RetryCivitasTicket::dispatch($ticket->id)->onConnection('database')->onQueue('civitas-retry');
            return back()->with('success', 'Kirim ulang masuk antrean.');
        }
        return view('monitoring.civitas-retry', compact('tickets'));
    }

    public function issueExpiredCivitas(Request $request)
    {
        abort_unless($request->session()->get('monitoring_authenticated') === true, 403);
        $pending = PendingRegistration::where('registration_type', 'civitas_ub')->where('email', 'like', '%@ub.ac.id')->where('otp_expires_at', '<', now())->get();
        foreach ($pending as $row) \App\Jobs\IssueExpiredCivitasTicket::dispatch($row->id)->onConnection('database')->onQueue('campaign');
        return redirect(url('/monitoring'))->with('success', $pending->count().' penerbitan tiket Civitas UB masuk antrean.');
    }

    public function logout(Request $request) { $request->session()->forget('monitoring_authenticated'); return redirect(url('/monitoring')); }
}
