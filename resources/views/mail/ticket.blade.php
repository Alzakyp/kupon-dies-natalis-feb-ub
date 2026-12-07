<!doctype html><html lang="id"><body style="margin:0;padding:0;background:#f3f5f7;color:#14263a;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td align="center" style="padding:24px 12px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:600px;background:#ffffff;border:1px solid #d5dce2;">
<tr><td>@include('mail.partials.brand')</td></tr>
<tr><td style="padding:32px;font-family:Arial,sans-serif;">
<p style="margin:0 0 8px;color:#77500e;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;">Tiket peserta</p>
<h1 style="margin:0 0 16px;color:#092b4c;font-size:26px;line-height:1.25;">Tiket Anda siap</h1>

<p style="margin:0 0 16px;font-size:15px;line-height:1.6;">Grand Fiesta — Fun Walk &amp; FEB Unity Concert<br><strong>6 Desember 2026 · 05.30 WIB–selesai · Lapangan Rektorat UB</strong></p>
<p style="margin:0 0 20px;font-size:15px;line-height:1.6;">Tunjukkan QR kepada petugas dan bawa <strong>KTM atau KTP asli</strong>.</p>

<div style="padding:18px;text-align:center;background:#ffffff;border:1px solid #d5dce2;"><img src="{{ $message->embedData($barcodePng, 'ticket-qr.png', 'image/png') }}" width="300" height="300" alt="QR barcode tiket {{ $ticket->number }}" style="display:block;width:300px;height:300px;max-width:100%;margin:0 auto;"></div>
<p style="margin:18px 0 0;text-align:center;color:#5b6876;font-family:Courier New,monospace;font-size:12px;overflow-wrap:anywhere;">{{ $ticket->barcode }}</p>

<div style="margin-top:24px;padding:18px 20px;background:#fffdf5;border:1px solid #fde68a;border-left:4px solid #d3a128;border-radius:4px;font-family:Arial,sans-serif;">
<div style="font-size:13px;font-weight:700;color:#92400e;text-transform:uppercase;letter-spacing:0.04em;margin-bottom:4px;">🎟️ Pengambilan kupon undian jalan sehat</div>
<div style="font-size:15px;font-weight:700;color:#092b4c;margin-bottom:6px;">Lokasi &amp; Jadwal Penukaran Kupon Fisik</div>
<p style="margin:0 0 8px;font-size:14px;line-height:1.5;color:#334155;"><strong>Sabtu, 5 Desember 2026 · Pukul 13.00–17.00 WIB</strong></p>
<p style="margin:0 0 12px;font-size:14px;line-height:1.5;color:#334155;">Lokasi: <strong>Unit Layanan Terpadu (ULT), Gedung Utama FEB UB Lt. 1</strong>. Tunjukkan QR dari email dan bawa <strong>KTM atau KTP asli</strong>.</p>
</div>

<p style="margin:22px 0 0;font-size:14px;line-height:1.6;color:#475569;">Petugas akan memindai QR untuk memeriksa data peserta. Kupon diserahkan secara manual.</p>
</td></tr>
<tr><td style="padding:18px 32px;background:#f7f7f4;color:#5b6876;font-family:Arial,sans-serif;font-size:12px;line-height:1.5;">Pesan otomatis Fakultas Ekonomi dan Bisnis Universitas Brawijaya.</td></tr>
</table></td></tr></table></body></html>
