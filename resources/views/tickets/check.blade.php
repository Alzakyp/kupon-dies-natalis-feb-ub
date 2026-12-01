<x-layouts.app>
<section class="{{ $scannerAuthenticated ? 'scanner-shell' : 'auth-shell' }}">
    @if(!$scannerAuthenticated)
        <p class="eyebrow">Validasi peserta</p>
        <h1>Cek QR tiket</h1>
        <p>Masukkan password petugas untuk mengaktifkan mode pemindaian tiket peserta.</p>
        <form method="post" action="{{ url('/cek-tiket/login') }}">
            @csrf
            <label>Password petugas<input type="password" name="password" required autofocus></label>
            <button>Masuk</button>
        </form>
    @else
        <div class="scanner-topbar">
            <div>
                <p class="eyebrow" style="margin-bottom:4px;">Validasi peserta</p>
                <h1 class="scanner-title">Cek QR tiket</h1>
            </div>
            <span class="scanner-active-pill" role="status">Mode scan aktif (6 jam)</span>
        </div>

        @if(session('success'))
            <p class="notice success scanner-flash" role="status">{{ session('success') }}</p>
        @endif

        <form method="post" action="{{ url('/cek-tiket') }}" class="scanner-input-bar">
            @csrf
            <div class="scanner-input-group">
                <label for="public-ticket-barcode" class="scanner-input-label">Kode QR tiket (kolom tetap fokus otomatis untuk scan berikutnya)</label>
                <input id="public-ticket-barcode" name="barcode" autofocus required autocomplete="off" spellcheck="false" placeholder="Arahkan scanner QR atau tempel kode tiket…">
            </div>
            <button type="submit" class="scanner-submit-btn">Cek data peserta</button>
        </form>

        @if(isset($ticket))
            @php
                $isFirstScan = ($scanStatus ?? null) === 'valid';
                $scannedAtText = $ticket->checked_in_at
                    ? $ticket->checked_in_at->timezone('Asia/Jakarta')->format('d M Y H:i').' WIB'
                    : 'Belum dipindai';
            @endphp

            <div class="scan-result-card {{ $isFirstScan ? 'scan-card-valid' : 'scan-card-duplicate' }}" role="status" aria-live="polite">
                <div class="scan-decision-banner {{ $isFirstScan ? 'decision-valid' : 'decision-duplicate' }}">
                    <div class="decision-icon" aria-hidden="true">{{ $isFirstScan ? '✓' : '✕' }}</div>
                    <div class="decision-copy">
                        <div class="decision-headline">
                            {{ $isFirstScan ? 'BERIKAN KUPON' : 'JANGAN BERIKAN KUPON' }}
                        </div>
                        <div class="decision-subtext">
                            @if($isFirstScan)
                                {{ $scanMessage ?? 'Tiket berhasil dipindai dan ditandai hadir.' }} Silakan serahkan kupon fisik kepada peserta.
                            @else
                                {{ $scanMessage ?? 'Tiket sudah dipindai sebelumnya.' }} Dipindai pada <strong>{{ $scannedAtText }}</strong> — kupon tidak boleh diberikan lagi.
                            @endif
                        </div>
                    </div>
                </div>

                <div class="scan-biodata-grid">
                    <div class="biodata-cell biodata-name">
                        <small>Nama Peserta</small>
                        <p>{{ $ticket->studentRegistry?->name ?? data_get($ticket->manual_identity, 'name', '—') }}</p>
                    </div>
                    <div class="biodata-cell">
                        <small>NIM</small>
                        <p>{{ $ticket->nim ?? $ticket->studentRegistry?->nim ?? '—' }}</p>
                    </div>
                    <div class="biodata-cell">
                        <small>Status Peserta</small>
                        <p>{{ $ticket->registration_type === 'alumni' ? 'Alumni FEB UB' : ($ticket->registration_type === 'civitas_ub' ? 'Civitas UB' : 'Mahasiswa Aktif FEB UB') }}</p>
                    </div>
                    <div class="biodata-cell">
                        <small>Jenjang / Program Studi</small>
                        <p>{{ $ticket->studentRegistry?->education_level ?? data_get($ticket->manual_identity, 'education_level', '—') }} · {{ $ticket->studentRegistry?->study_program ?? data_get($ticket->manual_identity, 'study_program', '—') }}</p>
                    </div>
                    <div class="biodata-cell">
                        <small>Status Scan</small>
                        <p>{{ $ticket->checked_in_at ? 'Sudah dipindai pada '.$scannedAtText : 'Belum dipindai' }}</p>
                    </div>
                    <div class="biodata-cell biodata-span-2">
                        <small>Email</small>
                        <p>{{ $ticket->email }}</p>
                    </div>
                    <div class="biodata-cell">
                        <small>Nomor HP</small>
                        <p>{{ $ticket->phone }}</p>
                    </div>
                </div>
            </div>
        @endif
    @endif

    <script>
    (() => {
        const input = document.getElementById('public-ticket-barcode');
        const focusInput = () => {
            if (!input) return;
            input.focus({ preventScroll: true });
        };
        focusInput();
        document.addEventListener('click', event => {
            if (!event.target.closest('input,button,a')) focusInput();
        });
        window.addEventListener('pageshow', focusInput);
        const heartbeat = async () => {
            try {
                const response = await fetch('{{ url('/cek-tiket/heartbeat') }}', { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                if (response.status === 419 || !response.ok || !(await response.json()).authenticated) window.location.replace('{{ url('/cek-tiket') }}');
            } catch (_) { /* Network interruptions must not discard a scanner's current input. */ }
        };
        setInterval(heartbeat, 30 * 60 * 1000);
    })();
    </script>
</section>
</x-layouts.app>
