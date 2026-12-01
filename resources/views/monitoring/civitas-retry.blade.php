<x-layouts.app>
<section class="monitoring-container">
    <div class="monitoring-nav-tabs">
        <a href="{{ url('/monitoring') }}" class="nav-tab-item active">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                <circle cx="9" cy="7" r="4"/>
                <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
            </svg>
            <span>Data Peserta Registrasi</span>
        </a>
        <a href="{{ url('/monitoring/campaign') }}" class="nav-tab-item">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect width="20" height="16" x="2" y="4" rx="2"/>
                <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>
            </svg>
            <span>Kampanye Email Blast</span>
        </a>
    </div>

    <div class="monitoring-header">
        <div class="header-left">
            <a href="{{ url('/monitoring') }}" class="btn-back-nav">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m12 19-7-7 7-7"/>
                    <path d="M19 12H5"/>
                </svg>
                <span>Data Peserta</span>
            </a>
            <h1 class="monitoring-title">Kirim Ulang Tiket Civitas UB</h1>
            <p class="monitoring-desc">Tiket dengan email <strong>@ub.ac.id</strong> yang belum tercatat terkirim. Muat ulang halaman untuk melihat hasil pengiriman.</p>
        </div>
        <div class="header-actions">
            <a href="{{ url('/monitoring/civitas/retry') }}" class="btn-refresh">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
                    <path d="M3 3v5h5"/>
                    <path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/>
                    <path d="M16 21h5v-5"/>
                </svg>
                <span>Muat Ulang</span>
            </a>
        </div>
    </div>

    <div class="monitoring-table-card">
        <div class="table-card-header">
            <div class="table-header-left">
                <h2 class="table-title">Tiket Belum Terkirim</h2>
                <span class="table-count-badge">{{ number_format($tickets->count()) }} tiket</span>
            </div>
        </div>

        <div class="modern-table-wrap">
            <table class="modern-table retry-table">
                <thead>
                    <tr>
                        <th style="width: 6%;">No.</th>
                        <th style="width: 22%;">Peserta</th>
                        <th style="width: 16%;">Unit</th>
                        <th style="width: 23%;">Kontak</th>
                        <th style="width: 20%;">Status Email</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tickets as $ticket)
                        <tr>
                            <td data-label="No.">{{ $loop->iteration }}</td>
                            <td data-label="Peserta">
                                <div class="participant-col">
                                    <strong class="participant-name-text">{{ data_get($ticket->manual_identity, 'name', '—') }}</strong>
                                    <span class="participant-ticket-no">{{ $ticket->number }}</span>
                                </div>
                            </td>
                            <td data-label="Unit"><span class="prodi-name">{{ data_get($ticket->manual_identity, 'unit', '—') }}</span></td>
                            <td data-label="Kontak">
                                <div class="contact-col">
                                    <span class="contact-email">{{ $ticket->email }}</span>
                                    <span class="contact-phone">{{ $ticket->phone }}</span>
                                </div>
                            </td>
                            <td data-label="Status Email">
                                <div class="mail-status-wrap">
                                    @if($ticket->ticket_email_next_retry_at)
                                        <span class="status-pill-badge pill-queued">Menunggu kirim</span>
                                        <small class="mail-date">
                                            @if($ticket->ticket_email_next_retry_at->isFuture())
                                                Otomatis {{ $ticket->ticket_email_next_retry_at->timezone('Asia/Jakarta')->format('d M H:i') }} WIB
                                            @else
                                                Dalam antrean
                                            @endif
                                        </small>
                                    @else
                                        <span class="status-pill-badge pill-failed">Perlu kirim manual</span>
                                    @endif
                                    <small class="mail-date">{{ $ticket->ticket_email_attempts ? $ticket->ticket_email_attempts.' kali dicoba' : 'Belum ada percobaan tercatat' }}</small>
                                </div>
                            </td>
                            <td data-label="Aksi">
                                <form method="post" action="{{ url('/monitoring/civitas/retry') }}" class="row-action-form">
                                    @csrf
                                    <input type="hidden" name="ticket_id" value="{{ $ticket->id }}">
                                    <button type="submit" class="btn-row-send" aria-label="Kirim ulang tiket ke {{ $ticket->email }}">Kirim ulang</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty-table-state">
                                <div class="empty-wrap">
                                    <strong>Semua tiket sudah terkirim</strong>
                                    <p>Tidak ada tiket Civitas UB @ub.ac.id yang perlu dikirim ulang.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
</x-layouts.app>
