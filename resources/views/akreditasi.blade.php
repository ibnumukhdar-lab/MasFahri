@extends('layouts.publik')

@section('judul', 'Akreditasi A (Unggul) — SMA IT Arafah Boarding School')
@section('deskripsi', 'SMA IT Arafah Sampit terakreditasi A (Unggul) dengan nilai 91 berdasarkan Keputusan BAN-S/M Nomor 550/BAN-SM/SK-2022 tanggal 28 April 2022.')

@section('isi')
<style>
  @import url('https://fonts.googleapis.com/css2?family=Manrope:wght@700;800&family=DM+Sans:wght@400;500;700&display=swap');

  .ak{font-family:'DM Sans',system-ui,sans-serif;color:#3d5670;line-height:1.65}
  .ak-wrap{max-width:1080px;margin:0 auto;padding-left:22px;padding-right:22px}
  @media (min-width:768px){.ak-wrap{padding-left:26px;padding-right:26px}}
  .ak-hero{position:relative;overflow:hidden;background:linear-gradient(138deg,#24457a 0%,#1f3a5f 46%,#152847 100%);color:#fff}
  .ak-hero::before{content:"";position:absolute;inset:0;background-image:radial-gradient(rgba(255,255,255,.12) 1px,transparent 1.4px);background-size:23px 23px;pointer-events:none}
  .ak-hero-dalam{position:relative;padding-top:40px;padding-bottom:36px}
  @media (min-width:768px){.ak-hero-dalam{padding-top:56px;padding-bottom:50px}}
  .ak-kicker{display:inline-flex;align-items:center;gap:9px;font-family:'Manrope',system-ui,sans-serif;font-size:11.5px;font-weight:800;letter-spacing:.18em;text-transform:uppercase;color:#fdd100;margin:0 0 10px}
  .ak-kicker::before{content:"";width:24px;height:3px;border-radius:3px;background:#fdd100}
  .ak h1{font-family:'Manrope',system-ui,sans-serif;font-size:28px;line-height:1.12;font-weight:800;letter-spacing:-.025em;color:#fff;margin:0 0 16px}
  @media (min-width:768px){.ak h1{font-size:40px}}
  .ak h1 em{font-style:normal;color:#fdd100}
  .ak-angka{white-space:nowrap}
  @media (max-width:640px){.ak-dot{display:none}.ak-angka{display:block}}
  .ak-lencana{display:flex;flex-wrap:wrap;gap:8px}
  .ak-lencana span{display:inline-flex;align-items:center;gap:6px;padding:7px 12px;border-radius:999px;border:1px solid rgba(255,255,255,.26);background:rgba(255,255,255,.08);font-size:12px;font-weight:600;color:rgba(255,255,255,.92)}
  .ak-lencana b{color:#fdd100;font-weight:800}

  .ak-panggung{background:#eef4fb;padding:28px 0 44px}
  @media (min-width:768px){.ak-panggung{padding:38px 0 56px}}
  .ak-bingkai{background:#fff;border:1px solid #e6ecf5;border-radius:20px;padding:12px;box-shadow:0 26px 60px -42px rgba(35,66,136,.6);min-width:0}
  @media (min-width:768px){.ak-bingkai{border-radius:24px;padding:16px}}
  .ak-bingkai button{display:block;width:100%;padding:0;border:0;background:none;cursor:zoom-in;border-radius:12px}
  .ak-bingkai button:focus-visible{outline:3px solid #fdd100;outline-offset:3px}
  .ak-bingkai img{display:block;width:100%;height:auto;border-radius:12px;border:1px solid #eef2f8}
  .ak-kaki{display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:10px;margin-top:20px}
  .ak-tombol{display:inline-flex;align-items:center;gap:8px;padding:11px 18px;border-radius:12px;font-size:13.5px;font-weight:700;text-decoration:none;border:1px solid transparent;line-height:1.2}
  .ak-tombol--navy{background:#1f3a5f;color:#fff}
  .ak-tombol--navy:hover{background:#152847}
  .ak-tombol--garis{background:#fff;color:#1f3a5f;border-color:#c6d8ea}
  .ak-tombol--garis:hover{border-color:#1f3a5f}
  .ak-catatan{text-align:center;font-size:12px;color:#8b98a8;margin:14px 0 0}

  .ak-tirai{position:fixed;inset:0;z-index:60;background:rgba(12,20,32,.88);display:flex;align-items:center;justify-content:center;padding:16px}
  .ak-tirai[hidden]{display:none}
  .ak-tirai img{max-width:100%;max-height:88vh;width:auto;height:auto;border-radius:12px;background:#fff;box-shadow:0 30px 80px -30px rgba(0,0,0,.8)}
  .ak-tutup{position:absolute;top:14px;right:14px;width:42px;height:42px;border-radius:999px;border:1px solid rgba(255,255,255,.35);background:rgba(255,255,255,.12);color:#fff;font-size:24px;line-height:1;cursor:pointer}
  .ak-tutup:hover{background:rgba(255,255,255,.24)}
</style>

<div class="ak">

  <section class="ak-hero">
    <div class="ak-wrap ak-hero-dalam">
      <p class="ak-kicker">Akreditasi · BAN-S/M</p>
      <h1>Terakreditasi <em>A (Unggul)</em><span class="ak-dot"> · </span><span class="ak-angka">Nilai 91</span></h1>
      <div class="ak-lencana">
        <span>No. Sertifikat <b>62.22.00009</b></span>
        <span>NPSN <b>69991993</b></span>
        <span>SK BAN-S/M <b>550/BAN-SM/SK-2022</b></span>
        <span>28 April 2022</span>
      </div>
    </div>
  </section>

  <section class="ak-panggung">
    <div class="ak-wrap">
      <div class="ak-bingkai">
        <button type="button" id="akBuka" aria-label="Perbesar sertifikat akreditasi">
          <img src="/media/akreditasi/sertifikat-akreditasi-kecil.jpg"
               srcset="/media/akreditasi/sertifikat-akreditasi-kecil.jpg 760w, /media/akreditasi/sertifikat-akreditasi.jpg 1754w"
               sizes="(max-width: 1120px) 94vw, 1040px"
               width="760" height="538" decoding="async"
               alt="Sertifikat akreditasi SMA IT Arafah — Terakreditasi A (Unggul) dengan nilai 91, nomor 62.22.00009">
        </button>
      </div>

      <div class="ak-kaki">
        <button type="button" class="ak-tombol ak-tombol--navy" id="akBuka2">Perbesar sertifikat</button>
        <a class="ak-tombol ak-tombol--garis" href="/media/akreditasi/sertifikat-akreditasi.pdf" target="_blank" rel="noopener">Unduh PDF resmi</a>
      </div>
      <p class="ak-catatan">Sertifikat Akreditasi BAN-S/M — SMA IT Arafah, NPSN 69991993</p>
    </div>
  </section>
</div>

<div class="ak-tirai" id="akTirai" hidden role="dialog" aria-modal="true" aria-label="Sertifikat akreditasi SMA IT Arafah">
  <button type="button" class="ak-tutup" id="akTutup" aria-label="Tutup">&times;</button>
  <img src="/media/akreditasi/sertifikat-akreditasi.jpg" width="1754" height="1241" alt="Sertifikat akreditasi SMA IT Arafah — Terakreditasi A (Unggul) dengan nilai 91">
</div>

<script>
(function () {
  var tirai = document.getElementById('akTirai');
  var tutup = document.getElementById('akTutup');
  var pemicu = [document.getElementById('akBuka'), document.getElementById('akBuka2')].filter(Boolean);
  if (!tirai || !pemicu.length) return;

  function lihat(tampil) {
    if (tampil) {
      tirai.hidden = false;
      document.body.style.overflow = 'hidden';
      if (tutup) tutup.focus();
    } else {
      tirai.hidden = true;
      document.body.style.overflow = '';
    }
  }
  pemicu.forEach(function (el) {
    el.addEventListener('click', function (e) { e.preventDefault(); lihat(true); });
  });
  if (tutup) tutup.addEventListener('click', function () { lihat(false); });
  tirai.addEventListener('click', function (e) { if (e.target === tirai) lihat(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !tirai.hidden) lihat(false); });
})();
</script>
@endsection
