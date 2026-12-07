<?php

namespace App\Http\Controllers;

use App\Models\PendingRegistration;
use App\Models\StudentRegistry;
use App\Models\Ticket;
use App\Services\RegistrationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RegistrationController extends Controller
{
    private function open(): void
    {
        if (!config('app.registration_open') || !config('app.registration_mail_verified')) abort(404);
    }

    public function form(Request $request)
    {
        if ($request->query('reset')) {
            $type = $request->query('type');
            $request->session()->forget(['student_registry_id', 'registration_type', 'registration_pending', 'alumni_nim']);
            return redirect($type ? url('/daftar?type='.$type) : url('/daftar'));
        }

        if (!config('app.registration_open') || !config('app.registration_mail_verified')) return view('registration.closed');

        $registry = $request->session()->get('student_registry_id');
        return view('registration.form', [
            'available' => RegistrationService::available(),
            'student' => $registry ? StudentRegistry::find($registry) : null,
            'manualAlumni' => session('registration_type') === 'alumni' && !$registry ? ['nim' => session('alumni_nim')] : null,
            'studyPrograms' => StudentRegistry::whereNotNull('study_program')->distinct()->orderBy('study_program')->pluck('study_program'),
            'pending' => ($pendingId = $request->session()->get('registration_pending')) ? PendingRegistration::find($pendingId) : null,
            'hasAlumniData' => StudentRegistry::where('registration_type', 'alumni')->exists(),
            'activeStudentCount' => StudentRegistry::where('registration_type', 'active_student')->count(),
            'alumniCount' => StudentRegistry::where('registration_type', 'alumni')->count(),
        ]);
    }

    public function lookup(Request $request, RegistrationService $service)
    {
        $this->open();
        $data = $request->validate([
            'type' => ['required', Rule::in(['active_student', 'alumni'])],
            'nim' => 'required|string|max:30',
        ]);
        $nim = StudentRegistry::normalizeNim($data['nim']);
        $key = 'nim:'.$request->ip().':'.sha1($data['type'].'|'.$nim);
        if (RateLimiter::tooManyAttempts($key, 10)) throw ValidationException::withMessages(['nim' => 'Terlalu banyak percobaan. Coba lagi nanti.']);
        RateLimiter::hit($key, 600);
        $student = StudentRegistry::where('registration_type', $data['type'])->where('nim', $nim)->first();
        $existing = Ticket::where('nim', $nim)->with('studentRegistry')->first();
        if ($existing) {
            [$local, $domain] = explode('@', $existing->email, 2);
            $request->session()->forget(['registration_pending', 'student_registry_id', 'registration_type', 'alumni_nim']);
            $request->session()->flash('existing_registration', [
                'name' => $existing->studentRegistry?->name ?? data_get($existing->manual_identity, 'name', 'Peserta'),
                'nim' => $nim, 'type' => $existing->registration_type,
                'program' => $existing->studentRegistry?->study_program ?? data_get($existing->manual_identity, 'study_program', '—'),
                'email' => mb_substr($local, 0, 2).'***@'.$domain,
                'mail_sent' => (bool) $existing->emailed_at,
            ]);
            return redirect(url('/daftar'))->with('success', 'NIM sudah terdaftar.');
        }
        if (!$student && $data['type'] === 'alumni') {
            $request->session()->put(['student_registry_id' => null, 'registration_type' => 'alumni', 'alumni_nim' => $nim]);
            return redirect(url('/daftar'))->with('success', 'NIM alumni belum ditemukan. Bagi Alumni angkatan 2003 ke bawah silahkan untuk mengisi data pendaftaran secara manual.');
        }
        if (!$student) throw ValidationException::withMessages(['nim' => 'NIM tidak ditemukan untuk kategori pendaftaran ini.']);
        $request->session()->put(['student_registry_id' => $student->id, 'registration_type' => $student->registration_type]);
        $pending = PendingRegistration::where('student_registry_id', $student->id)->latest()->first();
        if ($pending) {
            $request->session()->put('registration_pending', $pending->id);
            if ($pending->otp_expires_at->isPast() && $pending->otp_sent_at->lte(now()->subSeconds(60))) {
                $pending = $service->requestOtp($pending->email, $pending->phone, $student->id, $student->registration_type);
                $request->session()->put('registration_pending', $pending->id);
                return redirect(url('/daftar'))->with('success', 'OTP baru telah dikirim ke email Anda.');
            }
            return redirect(url('/daftar'))->with('success', 'OTP masih aktif. Masukkan kode dari email atau tunggu countdown untuk mengirim ulang.');
        }
        return redirect(url('/daftar'))->with('success', 'Data ditemukan. Silakan lanjutkan pendaftaran.');
    }

    public function civitasOtp(Request $request, RegistrationService $service)
    {
        $this->open();
        $data = $request->validate(['name' => 'required|string|max:150', 'unit' => 'required|string|max:150', 'email' => 'required|email|max:254', 'phone' => 'required|string|max:30']);
        $email = RegistrationService::email($data['email']);
        if (Ticket::where('email', $email)->exists()) throw ValidationException::withMessages(['email' => 'Email sudah digunakan untuk pendaftaran.']);
        $existingPending = PendingRegistration::where('email', $email)->first();
        if ($existingPending) {
            if ($existingPending->registration_type !== 'civitas_ub' || $existingPending->phone !== RegistrationService::phone($data['phone'])) throw ValidationException::withMessages(['email' => 'Email atau nomor HP sudah digunakan untuk pendaftaran lain.']);
            if ($existingPending->otp_sent_at->gt(now()->subSeconds(60))) {
                $request->session()->put('registration_pending', $existingPending->id);
                return redirect(url('/daftar'))->with('success', 'OTP sudah dikirim. Masukkan kode dari email Anda.');
            }
            $pending = $service->requestOtp($data['email'], $data['phone'], null, 'civitas_ub', ['name' => $data['name'], 'unit' => $data['unit']]);
            $request->session()->put('registration_pending', $pending->id);
            return redirect(url('/daftar'))->with('success', 'OTP baru telah dikirim ke email Anda.');
        }
        $key = 'civitas:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) throw ValidationException::withMessages(['email' => 'Terlalu banyak permintaan. Coba lagi nanti.']);
        RateLimiter::hit($key, 600);
        $pending = $service->requestOtp($data['email'], $data['phone'], null, 'civitas_ub', ['name' => $data['name'], 'unit' => $data['unit']]);
        $request->session()->forget(['student_registry_id', 'registration_type', 'alumni_nim']);
        $request->session()->put('registration_pending', $pending->id);
        return redirect(url('/daftar'))->with('success', 'OTP telah dikirim ke email UB Anda.');
    }

    public function otp(Request $request, RegistrationService $service)
    {
        $this->open();
        $registryId = $request->session()->get('student_registry_id');
        $type = $request->session()->get('registration_type');
        if (!$registryId && $type !== 'alumni') throw ValidationException::withMessages(['nim' => 'Validasi NIM terlebih dahulu.']);
        $rules = ['email' => 'required|email', 'phone' => 'required|string|max:30'];
        if (!$registryId && $type === 'alumni') $rules += [
            'name' => 'required|string|max:150',
            'education_level' => ['required', Rule::in(['Diploma', 'Sarjana S1', 'Magister S2', 'Doktor S3', 'Profesi'])],
            'study_program' => ['required', Rule::exists('student_registries', 'study_program')],
        ];
        $data = $request->validate($rules);
        $key = 'otp:'.$request->ip().':'.sha1(strtolower($data['email']));
        if (RateLimiter::tooManyAttempts($key, 5)) throw ValidationException::withMessages(['email' => 'Terlalu banyak permintaan. Coba lagi nanti.']);
        RateLimiter::hit($key, 600);
        $pending = PendingRegistration::where('email', RegistrationService::email($data['email']))
            ->where('phone', RegistrationService::phone($data['phone']))
            ->where('student_registry_id', $registryId)->where('registration_type', $type)
            ->where('otp_sent_at', '>', now()->subSeconds(60))->first();
        if ($pending) {
            $request->session()->put('registration_pending', $pending->id);
            return redirect(url('/daftar'))->with('success', 'OTP sudah dikirim. Masukkan kode dari email atau tunggu countdown untuk mengirim ulang.');
        }
        $identity = !$registryId ? ['nim' => session('alumni_nim'), 'name' => $data['name'], 'education_level' => $data['education_level'], 'study_program' => $data['study_program']] : null;
        $pending = $service->requestOtp($data['email'], $data['phone'], $registryId, $type, $identity);
        $request->session()->put('registration_pending', $pending->id);
        return redirect(url('/daftar'))->with('success', 'OTP telah dikirim ke email Anda.');
    }

    public function resendOtp(Request $request, RegistrationService $service)
    {
        $this->open();
        $pendingId = $request->session()->get('registration_pending');
        if (!$pendingId) return redirect(url('/daftar'))->withErrors(['otp' => 'Sesi OTP berakhir. Silakan mulai kembali.']);
        $pending = PendingRegistration::find($pendingId);
        if (!$pending) {
            $request->session()->forget('registration_pending');
            return redirect(url('/daftar'))->withErrors(['otp' => 'Sesi OTP berakhir. Silakan mulai kembali.']);
        }
        $pending = $service->requestOtp($pending->email, $pending->phone, $pending->student_registry_id, $pending->registration_type, $pending->manual_identity);
        $request->session()->put('registration_pending', $pending->id);
        return redirect(url('/daftar'))->with('success', 'OTP baru telah dikirim ke email Anda.');
    }

    public function complete(Request $request, RegistrationService $service)
    {
        $this->open();
        $data = $request->validate(['otp' => 'required|digits:6']);
        $id = $request->session()->get('registration_pending');
        abort_unless($id, 404);
        $ticket = $service->complete($id, $data['otp']);
        \App\Jobs\SendTicketEmail::dispatch($ticket->id)->onConnection('database')->onQueue('ticket-email');
        $request->session()->forget(['registration_pending', 'student_registry_id', 'registration_type', 'alumni_nim']);
        return view($ticket->registration_type === 'civitas_ub' ? 'registration.civitas-success' : 'registration.success', compact('ticket'));
    }

    public function resend(Ticket $ticket, RegistrationService $service)
    {
        \App\Jobs\SendTicketEmail::dispatch($ticket->id)->onConnection('database')->onQueue('ticket-email');
        return back()->with('success', 'Tiket dikirim ulang.');
    }
}
