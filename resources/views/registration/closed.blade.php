<x-layouts.app>
<style>
.closed-stage{position:relative;max-width:640px;margin:clamp(20px,4vh,48px) auto 80px;overflow:hidden;background:var(--navy);border-bottom:5px solid var(--gold);color:#fff;text-align:center;box-shadow:0 18px 44px rgba(6,29,53,.22)}
.closed-stage::before{content:"";position:absolute;inset:0;background:radial-gradient(circle at 50% 38%,rgba(211,161,40,.28),transparent 58%),linear-gradient(180deg,var(--navy-deep),var(--navy));animation:closed-light 5s ease-in-out infinite alternate}
.closed-photo{position:relative;height:clamp(200px,52vw,300px);margin:0 auto;display:flex;align-items:flex-end;justify-content:center}
.closed-photo picture{display:block;height:100%;animation:closed-rise .9s cubic-bezier(.2,.7,.2,1) both}
.closed-photo img{display:block;height:100%;width:auto;filter:drop-shadow(0 10px 18px rgba(0,0,0,.4))}
.closed-body{position:relative;padding:8px 28px 38px}
.closed-body>*{margin-left:auto;margin-right:auto;animation:closed-fade .7s ease both}
.closed-eyebrow{margin-top:0;margin-bottom:10px;color:var(--gold);font-size:.75rem;font-weight:800;letter-spacing:.16em;text-transform:uppercase;animation-delay:.35s}
.closed-body h1{color:#fff;font-size:clamp(1.7rem,6vw,2.4rem);margin-bottom:0;animation-delay:.5s}
.closed-line{display:block;width:72px;height:3px;margin-top:14px;margin-bottom:16px;background:var(--gold);transform-origin:center;animation:closed-draw .6s .85s ease both}
.closed-body p{color:#d8e1ea;margin-top:0;margin-bottom:10px;animation-delay:1s}
.closed-body p+p{animation-delay:1.15s}
.closed-body p strong{color:#fff}
@keyframes closed-rise{from{opacity:0;transform:translateY(36px)}to{opacity:1;transform:none}}
@keyframes closed-fade{from{opacity:0;transform:translateY(12px)}to{opacity:1;transform:none}}
@keyframes closed-draw{from{transform:scaleX(0)}to{transform:scaleX(1)}}
@keyframes closed-light{from{opacity:.65}to{opacity:1}}
@media (prefers-reduced-motion:reduce){.closed-stage::before,.closed-photo picture,.closed-body>*,.closed-line{animation:none!important}}
</style>
<section class="closed-stage" aria-labelledby="closed-title">
    <div class="closed-photo">
        <picture>
            <source srcset="{{ asset('images/band-kotak-hd.webp') }}" type="image/webp">
            <img src="{{ asset('images/band-kotak-hd.png') }}" alt="Band Kotak" width="1154" height="866">
        </picture>
    </div>
    <div class="closed-body">
        <p class="closed-eyebrow">FEB UB Grand Fiesta</p>
        <h1 id="closed-title">Pendaftaran telah ditutup</h1>
        <span class="closed-line" aria-hidden="true"></span>
        <p>Fun Walk &amp; FEB Unity Concert telah diselenggarakan pada <strong>6 Desember 2026</strong> di Lapangan Rektorat UB.</p>
        <p>Terima kasih kepada seluruh peserta yang telah hadir.</p>
    </div>
</section>
</x-layouts.app>
