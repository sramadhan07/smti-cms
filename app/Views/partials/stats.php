<?php
/**
 * PARTIAL: Statistik beranda - 2 baris: (logo + angka) dan tulisan
 * Lokasi : app/Views/partials/stats.php
 * Dipakai: lewat include('partials/stats') di frontend/home.php
 * Gaya   : ada di bagian style pada file ini (tidak perlu stats.css)
 *
 * Tiap item = 1 blok "stat-item". Salin/hapus blok sesuka Anda.
 *   data-n = angka tujuan (hitung naik)    data-s = akhiran (+, %, atau kosong)
 *   ikon angka = SVG berwarna (gradasi) langsung di dalam span class stat-ico
 * Semua item selalu 1 baris; bila layar sempit deretan bisa digeser (swipe).
 *
 * Blok penghargaan (WBK, ISO, Adiwiyata, Akreditasi) memakai gambar SVG bawaan.
 * Untuk memakai logo asli, ganti seluruh elemen svg class stat-badge dengan:
 *   <img class="stat-badge" src="(alamat gambar, mis. base_url('assets/img/wbk.png'))" alt="WBK">
 * (taruh file gambar di public/assets/img/)
 */
?>
<style>
/* =====================================================================
   STATISTIK BERANDA - 1 baris, tiap blok 2 baris (logo + angka / tulisan)
   Satu file dengan HTML-nya (app/Views/partials/stats.php)
   Memakai variabel dari site.css (--line, --mut, --kmp-navy)
   ===================================================================== */

.stat-row {
  display: flex; flex-wrap: nowrap; gap: .5rem; padding: 1.3rem 1rem;
  background: #ffffff; border: 1px solid var(--line, #e2e8f0); border-radius: 24px;
  box-shadow: 0 20px 50px -15px rgba(0, 51, 102, 0.08);
  overflow-x: auto; scroll-snap-type: x proximity; -webkit-overflow-scrolling: touch;
  scrollbar-width: none;
}
.stat-row::-webkit-scrollbar { display: none; }

.stat-item {
  flex: 1 0 124px; display: flex; flex-direction: column; align-items: center;
  text-align: center; gap: .4rem; scroll-snap-align: start;
}
.stat-item.sep { border-left: 1px solid var(--line, #e2e8f0); padding-left: .5rem; }

/* Baris 1: logo + angka (atau gambar penghargaan) */
.stat-top { display: flex; align-items: center; justify-content: center; gap: .45rem; min-height: 44px; }
.stat-ico {
  display: block; width: 38px; height: 38px; flex: 0 0 auto;
  transition: transform .25s ease;
}
.stat-ico svg { display: block; width: 100%; height: 100%; filter: drop-shadow(0 4px 5px rgba(15, 23, 42, .16)); }
.stat-item:hover .stat-ico { transform: translateY(-3px) scale(1.06); }
.stat-num {
  display: block; font: 800 1.35rem 'Plus Jakarta Sans', sans-serif; line-height: 1;
  color: var(--kmp-navy, #003366); white-space: nowrap;
}
.stat-badge { display: block; width: 44px; height: 44px; object-fit: contain; transition: transform .25s ease; }
img.stat-badge { width: auto; max-width: 100%; }
.stat-item:hover .stat-badge { transform: translateY(-3px); }

/* Baris 2: tulisan */
.stat-lbl { display: block; color: var(--mut, #475569); font-weight: 600; font-size: .78rem; line-height: 1.3; }

/* ---------- HP / tablet kecil (<= 820px) ---------- */
@media (max-width: 820px) {
  .stat-row { padding: 1.1rem .6rem; border-radius: 20px; }
  .stat-item { flex-basis: 112px; }
  .stat-ico { width: 34px; height: 34px; }
  .stat-num { font-size: 1.2rem; }
  .stat-badge { width: 40px; height: 40px; }
  .stat-top { min-height: 40px; }
  .stat-lbl { font-size: .72rem; }
}
</style>
<section class="sec" style="padding-bottom:2rem">
  <div class="stat-row rv" role="list" aria-label="Statistik sekolah">

    <div class="stat-item" role="listitem">
      <div class="stat-top">
        <span class="stat-ico" aria-hidden="true">
          <svg viewBox="0 0 48 48">
            <defs><linearGradient id="st-gold" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#fde68a"/><stop offset="1" stop-color="#f59e0b"/></linearGradient></defs>
            <polygon points="14,3 23,3 29,19 20,19" fill="#3b82f6"/>
            <polygon points="34,3 25,3 19,19 28,19" fill="#ef4444"/>
            <circle cx="24" cy="30" r="13" fill="url(#st-gold)" stroke="#d97706" stroke-width="1.5"/>
            <circle cx="24" cy="30" r="9" fill="none" stroke="#ffffff" stroke-opacity=".75" stroke-width="1.5"/>
            <path d="M24 22.5l2.2 4.6 5 .7-3.6 3.5.9 5-4.5-2.4-4.5 2.4.9-5-3.6-3.5 5-.7z" fill="#ffffff"/>
          </svg>
        </span>
        <strong class="stat-num" data-n="30" data-s="+">0</strong>
      </div>
      <small class="stat-lbl">Tahun Berpengalaman</small>
    </div>

    <div class="stat-item" role="listitem">
      <div class="stat-top">
        <span class="stat-ico" aria-hidden="true">
          <svg viewBox="0 0 48 48">
            <defs><linearGradient id="st-blue" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#60a5fa"/><stop offset="1" stop-color="#1d4ed8"/></linearGradient></defs>
            <circle cx="14" cy="18" r="5" fill="#fbbf24"/>
            <path d="M5 40c0-8 4-12 9-12s9 4 9 12z" fill="#f59e0b"/>
            <circle cx="34" cy="18" r="5" fill="#6ee7b7"/>
            <path d="M25 40c0-8 4-12 9-12s9 4 9 12z" fill="#10b981"/>
            <circle cx="24" cy="15" r="6.5" fill="#fde0c5"/>
            <path d="M12 43c0-10 5-15 12-15s12 5 12 15z" fill="url(#st-blue)"/>
          </svg>
        </span>
        <strong class="stat-num" data-n="1000" data-s="+">0</strong>
      </div>
      <small class="stat-lbl">Peserta<br>Didiki</br></small>
    </div>

    <div class="stat-item" role="listitem">
      <div class="stat-top">
        <span class="stat-ico" aria-hidden="true">
          <svg viewBox="0 0 48 48">
            <defs><linearGradient id="st-green" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#6ee7b7"/><stop offset="1" stop-color="#059669"/></linearGradient></defs>
            <path d="M12 22v10c0 3 5.4 6 12 6s12-3 12-6V22z" fill="#047857"/>
            <path d="M24 8 3 18l21 10 21-10z" fill="url(#st-green)"/>
            <path d="M42 19v13" stroke="#f59e0b" stroke-width="2.5" stroke-linecap="round"/>
            <circle cx="42" cy="34" r="3" fill="#f59e0b"/>
          </svg>
        </span>
        <strong class="stat-num" data-n="90" data-s="%">0</strong>
      </div>
      <small class="stat-lbl">Lulusan <br>Terserap</br></small>
    </div>

    <div class="stat-item" role="listitem">
      <div class="stat-top">
        <span class="stat-ico" aria-hidden="true">
          <svg viewBox="0 0 48 48">
            <defs><linearGradient id="st-pink" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#f472b6"/><stop offset="1" stop-color="#be185d"/></linearGradient></defs>
            <rect x="35" y="6" width="6" height="14" rx="1" fill="#9d174d"/>
            <rect x="5" y="24" width="38" height="18" rx="2" fill="url(#st-pink)"/>
            <path d="M5 24 17 14v10l12-10v10l14-10v10z" fill="#be185d"/>
            <rect x="10" y="30" width="6" height="6" rx="1" fill="#ffffff" fill-opacity=".85"/>
            <rect x="21" y="30" width="6" height="6" rx="1" fill="#ffffff" fill-opacity=".85"/>
            <rect x="32" y="30" width="6" height="6" rx="1" fill="#ffffff" fill-opacity=".85"/>
          </svg>
        </span>
        <strong class="stat-num" data-n="50" data-s="+">0</strong>
      </div>
      <small class="stat-lbl">Mitra <br>Industri</br></small>
    </div>


    <!-- ===== Penghargaan / sertifikasi (gambar) ===== -->
    <div class="stat-item sep" role="listitem">
      <div class="stat-top">
        <img class="stat-badge" src="uploads/media/23bcd6eec2c3b7bc8be38cbca8cdc211.webp" aria-label="Logo WBK">
          <path d="M24 3 6 10v13c0 11 7.5 18.5 18 22 10.5-3.5 18-11 18-22V10z" fill="#0b5ea8" stroke="#f2b705" stroke-width="2"/>
          <text x="24" y="29" text-anchor="middle" font-family="'Plus Jakarta Sans',Arial,sans-serif" font-size="13" font-weight="800" fill="#ffffff"></text>
        </svg>
      </div>
      <small class="stat-lbl">Wilayah Bebas
        <br>dari Korupsi</br> </small>
    </div>

    <div class="stat-item" role="listitem">
      <div class="stat-top">
        <svg class="stat-badge" viewBox="0 0 48 48" role="img" aria-label="Logo ISO">
          <circle cx="24" cy="24" r="21" fill="#ffffff" stroke="#0b3d91" stroke-width="3"/>
          <circle cx="24" cy="24" r="16" fill="none" stroke="#0b3d91" stroke-width="1" stroke-dasharray="2 2"/>
          <text x="24" y="29" text-anchor="middle" font-family="'Plus Jakarta Sans',Arial,sans-serif" font-size="14" font-weight="800" fill="#0b3d91">ISO</text>
        </svg>
      </div>
      <small class="stat-lbl">Tersertifikasi <br>ISO</br></small>
    </div>

    <div class="stat-item" role="listitem">
      <div class="stat-top">
        <svg class="stat-badge" viewBox="0 0 48 48" role="img" aria-label="Logo Adiwiyata">
          <circle cx="24" cy="24" r="21" fill="#009b4d"/>
          <path d="M13 35C13 22 22 13 36 13c0 14-8 23-21 23z" fill="#ffffff"/>
          <path d="M15 34 29 20" stroke="#009b4d" stroke-width="2" stroke-linecap="round" fill="none"/>
        </svg>
      </div>
      <small class="stat-lbl">Sekolah Adiwiyata
                            <br>Nasional</br></small>
    </div>

    <div class="stat-item" role="listitem">
      <div class="stat-top">
        <svg class="stat-badge" viewBox="0 0 48 48" role="img" aria-label="Akreditasi A">
          <circle cx="24" cy="24" r="21" fill="#f59e0b"/>
          <circle cx="24" cy="24" r="17" fill="none" stroke="#ffffff" stroke-opacity=".7" stroke-width="1.5"/>
          <text x="24" y="33" text-anchor="middle" font-family="'Plus Jakarta Sans',Arial,sans-serif" font-size="26" font-weight="800" fill="#ffffff">A</text>
        </svg>
      </div>
      <small class="stat-lbl">Akreditasi<br><bold>A<bold></br></small>
    </div>

  </div>
</section>