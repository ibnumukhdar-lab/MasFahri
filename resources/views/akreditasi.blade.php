@extends('layouts.publik')

@section('judul', 'Akreditasi A (Unggul) — SMA IT Arafah Boarding School')
@section('deskripsi', 'SMA IT Arafah Sampit terakreditasi A (Unggul) dengan nilai 91 berdasarkan Keputusan BAN-S/M Nomor 550/BAN-SM/SK-2022 tanggal 28 April 2022. Lihat sertifikat resmi dan rincian penetapannya.')

@section('isi')
<style>
  @import url('https://fonts.googleapis.com/css2?family=Manrope:wght@700;800&family=DM+Sans:wght@400;500;700&display=swap');

  .ak{font-family:'DM Sans',system-ui,sans-serif;color:#3d5670;line-height:1.7}
  .ak-wrap{max-width:1120px;margin:0 auto;padding:0 20px}
  .ak-hero{position:relative;overflow:hidden;background:linear-gradient(138deg,#24457a 0%,#1f3a5f 46%,#152847 100%);color:#fff}
  .ak-hero::before{content:"";position:absolute;inset:0;background-image:radial-gradient(rgba(255,255,255,.12) 1px,transparent 1.4px);background-size:23px 23px;pointer-events:none}
  .ak-hero::after{content:"";position:absolute;width:420px;height:420px;border-radius:999px;right:-160px;top:-200px;border:1px solid rgba(255,255,255,.14);pointer-events:none}
  .ak-hero-dalam{position:relative;padding:54px 0 58px;display:grid;gap:30px;grid-template-columns:minmax(0,1fr);align-items:center}
  @media (min-width:900px){.ak-hero-dalam{grid-template-columns:minmax(0,1.12fr) minmax(0,.88fr);padding:70px 0 74px;gap:44px}}
  .ak-kicker{display:inline-flex;align-items:center;gap:9px;font-family:'Manrope',system-ui,sans-serif;font-size:11.5px;font-weight:800;letter-spacing:.18em;text-transform:uppercase;color:#fdd100;margin:0 0 14px}
  .ak-kicker::before{content:"";width:26px;height:3px;border-radius:3px;background:#fdd100}
  .ak h1{font-family:'Manrope',system-ui,sans-serif;font-size:31px;line-height:1.1;font-weight:800;letter-spacing:-.025em;color:#fff;margin:0 0 14px}
  @media (min-width:768px){.ak h1{font-size:46px}}
  .ak h1 em{font-style:normal;color:#fdd100}
  .ak-lead{font-size:14.5px;line-height:1.75;color:rgba(255,255,255,.88);max-width:58ch;margin:0 0 22px}
  @media (min-width:768px){.ak-lead{font-size:15.5px}}
  .ak-lencana{display:flex;flex-wrap:wrap;gap:8px}
  .ak-lencana span{display:inline-flex;align-items:center;gap:7px;padding:7px 12px;border-radius:999px;border:1px solid rgba(255,255,255,.26);background:rgba(255,255,255,.08);font-size:12px;font-weight:700;color:#fff}
  .ak-lencana span b{color:#fdd100;font-weight:800}

  /* kartu peringkat di kanan hero */
  .ak-nilai{background:rgba(255,255,255,.09);border:1px solid rgba(255,255,255,.2);border-radius:24px;padding:24px 22px;text-align:center;backdrop-filter:blur(4px);min-width:0}
  .ak-nilai-lb{font-family:'Manrope',system-ui,sans-serif;font-size:10.5px;font-weight:800;letter-spacing:.2em;text-transform:uppercase;color:rgba(255,255,255,.72);margin:0}
  .ak-nilai-huruf{font-family:'Manrope',system-ui,sans-serif;font-size:78px;line-height:1;font-weight:800;color:#fdd100;margin:6px 0 2px}
  .ak-nilai-pil{display:inline-block;padding:4px 12px;border-radius:999px;background:#fdd100;color:#1f3a5f;font-family:'Manrope',system-ui,sans-serif;font-size:11.5px;font-weight:800;letter-spacing:.14em;text-transform:uppercase}
  .ak-nilai-garis{height:1px;background:rgba(255,255,255,.2);margin:18px 0}
  .ak-nilai-angka{font-family:'Manrope',system-ui,sans-serif;font-size:30px;font-weight:800;color:#fff;line-height:1.15}
  .ak-nilai-angka small{font-size:14px;font-weight:700;color:rgba(255,255,255,.7)}
  .ak-nilai-ket{font-size:11.5px;color:rgba(255,255,255,.7);margin:6px 0 0}

  .ak-band{padding:46px 0}
  @media (min-width:768px){.ak-band{padding:66px 0}}
  .ak-band--muda{background:#eef4fb}
  .ak-kick2{font-family:'Manrope',system-ui,sans-serif;font-size:11.5px;font-weight:800;letter-spacing:.18em;text-transform:uppercase;color:#667282;margin:0 0 8px}
  .ak h2{font-family:'Manrope',system-ui,sans-serif;font-size:24px;line-height:1.18;font-weight:800;letter-spacing:-.02em;color:#234288;margin:0 0 10px}
  @media (min-width:768px){.ak h2{font-size:32px}}
  .ak-sub{font-size:14.5px;color:#667282;margin:0;max-width:64ch}

  /* fakta */
  .ak-fakta{display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));margin-top:26px}
  .ak-fakta-k{background:#fff;border:1px solid #e6ecf5;border-radius:18px;padding:16px 16px 15px;min-width:0}
  .ak-fakta-k span{display:block;font-family:'Manrope',system-ui,sans-serif;font-size:10.5px;font-weight:800;letter-spacing:.16em;text-transform:uppercase;color:#8b98a8;margin:0 0 4px}
  .ak-fakta-k b{display:block;font-family:'Manrope',system-ui,sans-serif;font-size:19px;line-height:1.25;font-weight:800;color:#234288;overflow-wrap:anywhere}
  .ak-fakta-k small{display:block;font-size:11.5px;color:#8b98a8;margin-top:2px}

  /* sertifikat */
  .ak-sert{display:grid;gap:26px;grid-template-columns:minmax(0,1fr);align-items:start}
  @media (min-width:940px){.ak-sert{grid-template-columns:minmax(0,1.15fr) minmax(0,.85fr);gap:38px;align-items:center}}
  .ak-bingkai{position:relative;background:#fff;border:1px solid #e6ecf5;border-radius:20px;padding:10px;box-shadow:0 26px 60px -42px rgba(35,66,136,.6);min-width:0}
  .ak-bingkai img{display:block;width:100%;height:auto;border-radius:12px;border:1px solid #eef2f8}
  .ak-bingkai button{display:block;width:100%;padding:0;border:0;background:none;cursor:zoom-in;border-radius:12px}
  .ak-bingkai button:focus-visible{outline:3px solid #fdd100;outline-offset:3px}
  .ak-tombol-baris{display:flex;flex-wrap:wrap;gap:10px;margin-top:20px}
  .ak-tombol{display:inline-flex;align-items:center;gap:8px;padding:12px 18px;border-radius:12px;font-size:13.5px;font-weight:700;text-decoration:none;border:1px solid transparent}
  .ak-tombol--navy{background:#1f3a5f;color:#fff}
  .ak-tombol--navy:hover{background:#152847}
  .ak-tombol--garis{background:#fff;color:#1f3a5f;border-color:#c6d8ea}
  .ak-tombol--garis:hover{border-color:#1f3a5f}
  .ak-berkas{font-size:11.5px;color:#8b98a8;margin:10px 0 0}

  /* rincian */
  .ak-rincian{background:#fff;border:1px solid #e6ecf5;border-radius:22px;overflow:hidden;margin-top:24px}
  .ak-rincian-baris{display:grid;gap:4px;padding:13px 18px;border-top:1px solid #eef2f8;grid-template-columns:minmax(0,1fr)}
  @media (min-width:720px){.ak-rincian-baris{grid-template-columns:210px minmax(0,1fr);gap:16px;padding:14px 22px}}
  .ak-rincian-baris:first-child{border-top:0}
  .ak-rincian-lb{font-family:'Manrope',system-ui,sans-serif;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:#8b98a8;padding-top:2px}
  .ak-rincian-isi{font-size:14.5px;color:#233;font-weight:500;overflow-wrap:anywhere}
  .ak-rincian-isi b{color:#234288;font-weight:800}

  /* arti */
  .ak-grid-3{display:grid;gap:14px;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));margin-top:24px}
  .ak-arti{background:#fff;border:1px solid #e6ecf5;border-radius:18px;padding:18px 18px 17px;min-width:0}
  .ak-arti-no{display:inline-flex;align-items:center;justify-content:center;width:30px;height:30px;border-radius:10px;background:#e9f7fe;color:#234288;font-family:'Manrope',system-ui,sans-serif;font-size:13px;font-weight:800}
  .ak-arti h3{font-family:'Manrope',system-ui,sans-serif;font-size:15.5px;font-weight:800;color:#234288;margin:12px 0 5px;line-height:1.3}
  .ak-arti p{font-size:13px;line-height:1.7;color:#667282;margin:0}
  .ak-catatan{font-size:12px;color:#8b98a8;margin:14px 0 0}

  /* ajakan */
  .ak-ajak{background:linear-gradient(120deg,#1f3a5f 0%,#152847 100%);border-radius:24px;padding:28px 22px;color:#fff;display:grid;gap:18px;align-items:center;grid-template-columns:minmax(0,1fr)}
  @media (min-width:820px){.ak-ajak{grid-template-columns:minmax(0,1fr) auto;padding:34px 34px}}
  .ak-ajak h2{color:#fff;margin:0 0 6px;font-size:22px}
  @media (min-width:768px){.ak-ajak h2{font-size:26px}}
  .ak-ajak p{color:rgba(255,255,255,.8);font-size:13.5px;margin:0}
  .ak-ajak-tautan{display:flex;flex-wrap:wrap;gap:9px}
  .ak-ajak-tautan a{display:inline-flex;align-items:center;padding:11px 16px;border-radius:12px;font-size:13px;font-weight:700;text-decoration:none}
  .ak-ajak-utama{background:#fdd100;color:#1f3a5f}
  .ak-ajak-utama:hover{background:#ffdf6b}
  .ak-ajak-garis{border:1px solid rgba(255,255,255,.4);color:#fff}
  .ak-ajak-garis:hover{border-color:#fff}

  /* tirai perbesar */
  .ak-tirai{position:fixed;inset:0;z-index:60;background:rgba(12,20,32,.88);display:flex;align-items:center;justify-content:center;padding:16px}
  .ak-tirai[hidden]{display:none}
  .ak-tirai img{max-width:100%;max-height:88vh;width:auto;height:auto;border-radius:12px;background:#fff;box-shadow:0 30px 80px -30px rgba(0,0,0,.8)}
  .ak-tutup{position:absolute;top:14px;right:14px;width:42px;height:42px;border-radius:999px;border:1px solid rgba(255,255,255,.35);background:rgba(255,255,255,.12);color:#fff;font-size:24px;line-height:1;cursor:pointer}
  .ak-tutup:hover{background:rgba(255,255,255,.24)}
</style>

<div class="ak">

  <section class="ak-hero">
    <div class="ak-wrap ak-hero-dalam">
      <div>
        <p class="ak-kicker">Akreditasi · BAN-S/M</p>
        <h1>Terakreditasi <em>A (Unggul)</em><br>dengan nilai 91</h1>
        <p class="ak-lead">
          SMA IT Arafah ditetapkan sebagai sekolah terakreditasi <b>A (Unggul)</b> oleh Badan Akreditasi Nasional
          Sekolah/Madrasah berdasarkan Keputusan Nomor 550/BAN-SM/SK-2022 tanggal 28 April 2022.
        </p>
        <div class="ak-lencana">
          <span>Peringkat <b>A (Unggul)</b></span>
          <span>Nilai <b>91</b></span>
          <span>NPSN <b>69991993</b></span>
        </div>
      </div>

      <div class="ak-nilai">
        <p class="ak-nilai-lb">Peringkat Akreditasi</p>
        <div class="ak-nilai-huruf">A</div>
        <span class="ak-nilai-pil">Unggul</span>
        <div class="ak-nilai-garis"></div>
        <p class="ak-nilai-lb">Nilai Akreditasi</p>
        <div class="ak-nilai-angka">91 <small>/ 100</small></div>
        <p class="ak-nilai-ket">BAN-S/M · ditetapkan 28 April 2022</p>
      </div>
    </div>
  </section>

  <section class="ak-band">
    <div class="ak-wrap">
      <p class="ak-kick2">Ringkasan</p>
      <h2>Bukti pengakuan mutu dari negara</h2>
      <p class="ak-sub">Empat angka utama dari sertifikat akreditasi resmi — semuanya dapat diverifikasi pada dokumen yang kami tampilkan di halaman ini.</p>
      <div class="ak-fakta">
        <div class="ak-fakta-k"><span>Peringkat</span><b>A (Unggul)</b><small>predikat tertinggi</small></div>
        <div class="ak-fakta-k"><span>Nilai</span><b>91</b><small>dari 100</small></div>
        <div class="ak-fakta-k"><span>NPSN</span><b>69991993</b><small>nomor pokok sekolah</small></div>
        <div class="ak-fakta-k"><span>Nomor Sertifikat</span><b>62.22.00009</b><small>BAN-S/M</small></div>
      </div>
    </div>
  </section>

  <section class="ak-band ak-band--muda">
    <div class="ak-wrap">
      <div class="ak-sert">
        <div class="ak-bingkai">
          <button type="button" id="akBuka" aria-label="Perbesar sertifikat akreditasi">
            <img src="/media/akreditasi/sertifikat-akreditasi-kecil.jpg"
                 srcset="/media/akreditasi/sertifikat-akreditasi-kecil.jpg 760w, /media/akreditasi/sertifikat-akreditasi.jpg 1754w"
                 sizes="(max-width: 940px) 92vw, 620px"
                 width="760" height="538" loading="lazy" decoding="async"
                 alt="Sertifikat akreditasi SMA IT Arafah — Terakreditasi A (Unggul) dengan nilai 91, nomor 62.22.00009">
          </button>
        </div>
        <div>
          <p class="ak-kick2">Dokumen resmi</p>
          <h2>Sertifikat Akreditasi</h2>
          <p class="ak-sub">
            Sertifikat diterbitkan Badan Akreditasi Nasional Sekolah/Madrasah (BAN-S/M) dan ditandatangani secara
            digital. Klik gambar untuk memperbesar, atau unduh berkas PDF resmi untuk ditelusuri keasliannya.
          </p>
          <div class="ak-tombol-baris">
            <button type="button" class="ak-tombol ak-tombol--navy" id="akBuka2">Perbesar sertifikat</button>
            <a class="ak-tombol ak-tombol--garis" href="/media/akreditasi/sertifikat-akreditasi.pdf" target="_blank" rel="noopener">Unduh PDF resmi</a>
          </div>
          <p class="ak-berkas">PDF asli berukuran 1,8 MB · 1 halaman · A4 lanskap</p>
        </div>
      </div>
    </div>
  </section>

  <section class="ak-band">
    <div class="ak-wrap">
      <p class="ak-kick2">Rincian penetapan</p>
      <h2>Sesuai bunyi sertifikat</h2>
      <p class="ak-sub">Data di bawah dikutip persis dari sertifikat dan Keputusan BAN-S/M.</p>

      <div class="ak-rincian">
        <div class="ak-rincian-baris"><div class="ak-rincian-lb">Nama lembaga</div><div class="ak-rincian-isi"><b>SMA IT Arafah</b></div></div>
        <div class="ak-rincian-baris"><div class="ak-rincian-lb">NPSN</div><div class="ak-rincian-isi">69991993</div></div>
        <div class="ak-rincian-baris"><div class="ak-rincian-lb">Jenjang</div><div class="ak-rincian-isi">Sekolah Menengah Atas (SMA)</div></div>
        <div class="ak-rincian-baris"><div class="ak-rincian-lb">Alamat</div><div class="ak-rincian-isi">Jalan Setia Usaha No. 04, RT.17 RW.01, Kabupaten Kotawaringin Timur, Kalimantan Tengah</div></div>
        <div class="ak-rincian-baris"><div class="ak-rincian-lb">Peringkat</div><div class="ak-rincian-isi"><b>A (Unggul)</b></div></div>
        <div class="ak-rincian-baris"><div class="ak-rincian-lb">Nilai</div><div class="ak-rincian-isi"><b>91</b></div></div>
        <div class="ak-rincian-baris"><div class="ak-rincian-lb">Nomor sertifikat</div><div class="ak-rincian-isi">62.22.00009</div></div>
        <div class="ak-rincian-baris"><div class="ak-rincian-lb">Dasar penetapan</div><div class="ak-rincian-isi">Keputusan Badan Akreditasi Nasional Sekolah/Madrasah Nomor <b>550/BAN-SM/SK-2022</b></div></div>
        <div class="ak-rincian-baris"><div class="ak-rincian-lb">Tempat &amp; tanggal</div><div class="ak-rincian-isi">Jakarta, 28 April 2022</div></div>
        <div class="ak-rincian-baris"><div class="ak-rincian-lb">Penerbit</div><div class="ak-rincian-isi">Badan Akreditasi Nasional Sekolah/Madrasah (BAN-S/M)</div></div>
      </div>
    </div>
  </section>

  <section class="ak-band ak-band--muda">
    <div class="ak-wrap">
      <p class="ak-kick2">Makna predikat</p>
      <h2>Apa arti terakreditasi A (Unggul)?</h2>
      <p class="ak-sub">Akreditasi adalah penilaian kelayakan satuan pendidikan yang dilakukan pemerintah melalui BAN-S/M.</p>
      <div class="ak-grid-3">
        <div class="ak-arti">
          <span class="ak-arti-no">1</span>
          <h3>Predikat tertinggi</h3>
          <p>“A (Unggul)” merupakan peringkat akreditasi paling tinggi yang dapat diberikan BAN-S/M kepada sebuah sekolah.</p>
        </div>
        <div class="ak-arti">
          <span class="ak-arti-no">2</span>
          <h3>Nilai 91 dari 100</h3>
          <p>Nilai 91 mencerminkan hasil penilaian menyeluruh atas penyelenggaraan pendidikan di SMA IT Arafah.</p>
        </div>
        <div class="ak-arti">
          <span class="ak-arti-no">3</span>
          <h3>Delapan standar nasional</h3>
          <p>Penilaian mengacu pada 8 Standar Nasional Pendidikan: isi, proses, penilaian pendidikan, pendidik dan tenaga kependidikan, sarana dan prasarana, pengelolaan, pembiayaan, serta kompetensi lulusan.</p>
        </div>
      </div>
      <p class="ak-catatan">Sertifikat tidak mencantumkan masa berlaku; tanggal penetapan yang tercantum adalah 28 April 2022.</p>
    </div>
  </section>

  <section class="ak-band">
    <div class="ak-wrap">
      <div class="ak-ajak">
        <div>
          <h2>Belajar di sekolah terakreditasi A (Unggul)</h2>
          <p>Lihat program sekolah, lalu daftarkan putra-putri Anda pada Penerimaan Murid Baru SMA IT Arafah.</p>
        </div>
        <div class="ak-ajak-tautan">
          <a class="ak-ajak-utama" href="{{ route('spmb') }}">Daftar SPMB →</a>
          <a class="ak-ajak-garis" href="{{ route('halaman', 'tentang-sma-it-arafah') }}">Tentang sekolah</a>
          <a class="ak-ajak-garis" href="{{ route('halaman', 'kurikulum') }}">Kurikulum</a>
        </div>
      </div>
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
