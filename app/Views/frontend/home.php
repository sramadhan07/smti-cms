<?= $this->extend('frontend/layout') ?>

<?= $this->section('content') ?>
<?php
$slides = $sliders ?? [
  [
    'badge' => 'Penerimaan Peserta Didik Baru',
    't1' => 'Mencetak Generasi',
    't2' => 'Unggul Industri',
    'desc' => 'SMK SMTI Banda Aceh membekali siswa dengan kompetensi teknologi industri, karakter profesional, dan pengalaman praktik nyata untuk siap bersaing di dunia kerja global.',
    'b1_t' => 'Jelajahi Keahlian', 'b1_u' => '#keahlian',
    'b2_t' => 'Baca Berita', 'b2_u' => base_url('berita'),
    'img' => 'https://images.unsplash.com/photo-1581091226825-a6a2a5aee158?auto=format&fit=crop&w=1920&q=80'
  ],
  [
    'badge' => 'Kurikulum Link & Match Industri',
    't1' => 'Laboratorium Modern',
    't2' => 'Standar Industri 4.0',
    'desc' => 'Fasilitas praktik terintegrasi dengan teknologi otomasi dan rekayasa proses kimia terkini guna memastikan lulusan siap kerja dan tersertifikasi BNSP.',
    'b1_t' => 'Lihat Keunggulan', 'b1_u' => '#keunggulan',
    'b2_t' => 'Kabar Sekolah', 'b2_u' => base_url('berita'),
    'img' => 'https://images.unsplash.com/photo-1532094349884-543bc11b234d?auto=format&fit=crop&w=1920&q=80'
  ]
];

$keahlian = $keahlian ?? [
  [
    'code' => 'TKI-01',
    'title' => 'Teknik Kimia Industri',
    'desc' => 'Pengendalian proses produksi pabrik, operasi unit kimia, utilitas, dan pengolahan limbah industri.',
    'img' => 'https://images.unsplash.com/photo-1581092160562-40aa08e78837?auto=format&fit=crop&w=1000&q=80',
    'url' => base_url('keahlian/teknik-kimia-industri'),
    'tone' => 'blue'
  ],
  [
    'code' => 'APL-02',
    'title' => 'Analisis Pengujian Laboratorium',
    'desc' => 'Pembelajaran analisis sampel, teknik pengujian, pengendalian mutu, dan penerapan prosedur keselamatan kerja laboratorium.',
    'img' => 'https://images.unsplash.com/photo-1532094349884-543bc11b234d?auto=format&fit=crop&w=1000&q=80',
    'url' => base_url('keahlian/analisis-pengujian-laboratorium'),
    'tone' => 'green'
  ],
  [
    'code' => 'TMI-03',
    'title' => 'Teknik Mekanik Industri',
    'desc' => 'Perawatan mesin manufaktur, fabrikasi logam presisi, pengelasan, dan manajemen keandalan aset industri.',
    'img' => 'https://images.unsplash.com/photo-1565043666747-69f6646db940?auto=format&fit=crop&w=1000&q=80',
    'url' => base_url('keahlian/teknik-mekanik-industri'),
    'tone' => 'navy'
  ]
];

$featuredNews = $featuredNews ?? [];
$gridNews = $gridNews ?? [];
$announcementNews = $announcementNews ?? [];
$newsPage = $newsPage ?? 1;
$newsPages = $newsPages ?? 1;
$newsTotal = $newsTotal ?? count($gridNews);
$perPage = $perPage ?? 6;
$newsPageUrl = static fn (int $page): string => base_url() . '?news_page=' . $page . '#berita-lainnya';
?>

<div class="scroll-progress" id="scrollProgress" aria-hidden="true"></div>

<header class="hero-wrap" id="tentang">
  <div class="swiper heroSwiper">
    <div class="swiper-wrapper">
      <?php foreach ($slides as $s): ?>
      <?php $hasText = trim($s['badge'] . $s['t1'] . $s['t2'] . $s['desc']) !== '' || (! empty($s['b1_t']) && ! empty($s['b1_u'])) || (! empty($s['b2_t']) && ! empty($s['b2_u'])); ?>
      <div class="swiper-slide hero-slide<?= $hasText ? '' : ' no-text' ?>">
        <?php if ($s['img'] !== ''): ?>
        <div class="hero-bg" style="background-image:url('<?= esc($s['img']) ?>')"></div>
        <div class="hero-overlay"></div>
        <img class="hero-photo" src="<?= esc($s['img']) ?>" alt="">
        <?php endif; ?>
        <div class="hero-content">
          <?php if ($s['badge'] !== ''): ?><div class="mask"><div class="anim-up d1"><span class="tag-hero"><?= esc($s['badge']) ?></span></div></div><?php endif; ?>
          <?php if ($s['t1'] !== '' || $s['t2'] !== ''): ?>
          <h1>
            <?php if ($s['t1'] !== ''): ?><span class="mask"><span class="anim-up d2" style="display:block"><?= esc($s['t1']) ?></span></span><?php endif; ?>
            <?php if ($s['t2'] !== ''): ?><span class="mask"><span class="anim-up d3 mint-grad" style="display:block"><?= esc($s['t2']) ?></span></span><?php endif; ?>
          </h1>
          <?php endif; ?>
          <?php if ($s['desc'] !== ''): ?><div class="mask"><p class="anim-up d4"><?= esc($s['desc']) ?></p></div><?php endif; ?>
            <?php if ((! empty($s['b1_t']) && ! empty($s['b1_u'])) || (! empty($s['b2_t']) && ! empty($s['b2_u']))): ?>
              <div class="mask">
                <div class="cta anim-up d4">
                  <?php if (! empty($s['b1_t']) && ! empty($s['b1_u'])): ?><a href="<?= esc($s['b1_u']) ?>" class="btn fill"><?= esc($s['b1_t']) ?> &rarr;</a><?php endif; ?>
                  <?php if (! empty($s['b2_t']) && ! empty($s['b2_u'])): ?><a href="<?= esc($s['b2_u']) ?>" class="btn white-glass"><?= esc($s['b2_t']) ?></a><?php endif; ?>
                </div>
              </div>
            <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="swiper-pagination hero-bullets"></div>
    <div class="slider-nav">
      <button type="button" class="s-btn prev-slide" aria-label="Slide sebelumnya">&#8592;</button>
      <button type="button" class="s-btn next-slide" aria-label="Slide berikutnya">&#8594;</button>
    </div>
  </div>
</header>

<div class="marq"><div>
  <?php for ($i = 0; $i < 4; $i++): foreach (['Inovasi', 'Kompetensi', 'Karakter', 'Industri 4.0', 'Prestasi', 'Profesional'] as $k): ?><span><?= $k ?></span><b>&#10022;</b><?php endforeach; endfor; ?>
</div></div>

<?= $this->include('partials/stats') ?>

<section class="sec" id="keahlian">
  <span class="tag rv">Keahlian</span>
  <h2 class="rv">Keahlian masa depan, dirancang bersama <span class="brand-grad">industri</span>.</h2>
  <div class="prog-grid">
    <?php foreach ($keahlian as $idx => $p): ?>
    <article class="prog-card tone-<?= esc($p['tone'] ?? 'blue') ?> rv" style="--d:<?= number_format($idx * 0.12, 2) ?>s">
      <div>
        <div class="prog-inset">
          <?php if (! empty($p['img'])): ?>
            <img src="<?= esc($p['img']) ?>" alt="<?= esc($p['title']) ?>" loading="lazy">
          <?php else: ?>
            <div class="prog-inset-empty"><span><?= esc($p['title']) ?></span></div>
          <?php endif; ?>
          <span class="prog-code"><?= esc($p['code']) ?></span>
        </div>
        <h3><?= esc($p['title']) ?></h3>
        <p><?= esc($p['desc']) ?></p>
      </div>
      <a href="<?= esc($p['url'] ?? base_url('berita')) ?>" class="prog-cta">Eksplorasi Kompetensi</a>
    </article>
    <?php endforeach; ?>
  </div>
</section>



<!-- LAYANAN -->

<section class="sec" id="layanan">
  <span class="tag rv">Layanan Sekolah</span>
  <h2 class="rv">Layanan<span class="brand-grad">SMK SMTI Banda Aceh</span>.</h2>

  <div class="svc-bento-grid">
    <?php foreach ([
      ['01', 'Pelayanan Publik', 'Legalisir dokumen, SKL & info publik.', 'https://smksmtiaceh.sch.id/standar-pelayanan/', 'https://images.unsplash.com/photo-1521791136064-7986c2920216?auto=format&fit=crop&w=600&q=80'],
      ['02', 'Informasi PPID', 'Permohonan & tracking dokumen resmi.', 'https://ppid.smksmtiaceh.sch.id/tracking.php', 'https://images.unsplash.com/photo-1450101499163-c8848c66ca85?auto=format&fit=crop&w=600&q=80'],
      ['03', 'Penerimaan Siswa', 'Alur pendaftaran & syarat SPMB.', 'https://smksmtiaceh.sch.id/standar-pelayanan/', 'https://images.unsplash.com/photo-1523050854058-8df90110c9f1?auto=format&fit=crop&w=600&q=80'],
      ['04', 'Sertifikasi LSP-P1', 'Uji kompetensi berstandar BNSP.', 'https://smksmtiaceh.sch.id/standar-pelayanan/', 'https://images.unsplash.com/photo-1581092160562-40aa08e78837?auto=format&fit=crop&w=600&q=80'],
      ['05', 'Praktik Industri', 'Standar & fasilitasi PKL industri.', 'https://smksmtiaceh.sch.id/standar-pelayanan/', 'https://images.unsplash.com/photo-1581092918056-0c4c3acd3789?auto=format&fit=crop&w=600&q=80'],
      ['06', 'Perpustakaan', 'Koleksi buku & keanggotaan pustaka.', 'https://smksmtiaceh.sch.id/standar-pelayanan/', 'https://images.unsplash.com/photo-1507842217343-583bb7270b66?auto=format&fit=crop&w=600&q=80'],
      ['07', 'SPP & Administrasi', 'Tagihan SPP & layanan tata usaha.', 'https://sigma.smksmtiaceh.sch.id/', 'https://images.unsplash.com/photo-1554224155-6726b3ff858f?auto=format&fit=crop&w=600&q=80'],
      ['08', 'Pelaporan & UKS', 'WBS, SP4N Lapor! & layanan UKS.', 'https://smksmtiaceh.sch.id/layanan-pelaporan/', 'https://images.unsplash.com/photo-1576091160399-112ba8d25d1d?auto=format&fit=crop&w=600&q=80']
    ] as $idx => $s): ?>
    <a href="<?= esc($s[3]) ?>"
       class="svc-bento-card rv"
       style="--d:<?= number_format(($idx % 4) * 0.06, 2) ?>s"
       target="_blank"
       rel="noopener noreferrer">
      <div class="svc-bento-bg" style="background-image:url('<?= esc($s[4]) ?>')"></div>
      <div class="svc-bento-shade"></div>
      <div class="svc-bento-glare" aria-hidden="true"></div>

      <div class="svc-bento-top">
        <span class="svc-bento-num">#<?= esc($s[0]) ?></span>
        <span class="svc-bento-arrow" aria-hidden="true">&nearr;</span>
      </div>

      <div class="svc-bento-content">
        <h3><?= esc($s[1]) ?></h3>
        <div class="svc-bento-reveal">
          <p><?= esc($s[2]) ?></p>
          <span class="svc-bento-cta">Akses Layanan &rarr;</span>
        </div>
      </div>
    </a>
    <?php endforeach; ?>
  </div>
</section>






<?php if (! empty($featuredNews) || ! empty($gridNews) || ! empty($announcementNews)): ?>
<section class="sec-soft" id="berita">
  <div class="sec-inner">
    <div class="news-head">
      <div>
        <span class="tag green rv">Berita &amp; Artikel</span>
        <h2 class="rv" style="margin-bottom:0">Kabar <span class="brand-grad">terbaru</span> dari sekolah.</h2>
      </div>
      <a href="<?= base_url('berita') ?>" class="btn fill rv">Lihat Semua Berita &rarr;</a>
    </div>

    <!-- 2 Berita Utama Terbaru -->
    <?php if (! empty($featuredNews)): ?>
    <div class="news-featured-grid">
      <?php foreach ($featuredNews as $i => $a): ?>
      <a class="news-hero-card rv" style="--d:<?= number_format($i * 0.12, 2) ?>s" href="<?= base_url('berita/' . $a['slug']) ?>">
        <div class="news-hero-media">
          <?php if (! empty($a['thumbnail'])): ?>
            <img src="<?= base_url('uploads/' . esc($a['thumbnail'])) ?>" alt="<?= esc($a['title']) ?>" loading="lazy">
          <?php else: ?>
            <div class="news-hero-fallback">SMTI ACEH</div>
          <?php endif; ?>
          <span class="news-badge-top">Berita Utama #0<?= $i + 1 ?></span>
        </div>
        <div class="news-hero-body">
          <span class="n"><?= esc(strtoupper($a['category'] ?? 'Berita')) ?> &middot; <?= esc(tgl_id($a['published_at'])) ?></span>
          <h3><?= esc($a['title']) ?></h3>
          <p><?= esc(ringkas($a)) ?></p>
          <span class="news-readmore">Baca Selengkapnya &rarr;</span>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if (! empty($announcementNews)): ?>
    <aside class="announcement-panel rv" aria-labelledby="announcementHeading">
      <div class="announcement-head">
        <div class="announcement-mark" aria-hidden="true">!</div>
        <div class="announcement-heading">
          <span class="announcement-kicker">Informasi penting</span>
          <h3 id="announcementHeading">Pengumuman Sekolah</h3>
          <p>Informasi terbaru untuk siswa, orang tua, dan masyarakat.</p>
        </div>
        <a class="announcement-all" href="<?= base_url('berita?kategori=pengumuman') ?>">Semua pengumuman <span aria-hidden="true">&rarr;</span></a>
      </div>
      <div class="announcement-list">
        <?php foreach ($announcementNews as $a): ?>
        <a class="announcement-card" href="<?= base_url('berita/' . $a['slug']) ?>">
          <div class="announcement-media">
            <?php if (! empty($a['thumbnail'])): ?>
              <img src="<?= base_url('uploads/' . esc($a['thumbnail'])) ?>" alt="" loading="lazy">
            <?php else: ?>
              <span aria-hidden="true">INFO</span>
            <?php endif; ?>
          </div>
          <div class="announcement-copy">
            <span class="announcement-date"><?= esc(tgl_id($a['published_at'])) ?></span>
            <h4><?= esc($a['title']) ?></h4>
            <p><?= esc(ringkas($a, 110)) ?></p>
            <span class="announcement-read">Baca pengumuman &rarr;</span>
          </div>
        </a>
        <?php endforeach; ?>
      </div>
    </aside>
    <?php endif; ?>

    <!-- 6 Card Berita dengan Navigasi Halaman -->
    <div id="berita-lainnya" aria-live="polite">
    <div class="news-sub-header">
      <span class="news-sub-title">Berita Lainnya</span>
      <?php if ($newsTotal > 0): ?>
        <span class="news-sub-count">Menampilkan <?= (($newsPage - 1) * $perPage) + 1 ?>–<?= (($newsPage - 1) * $perPage) + count($gridNews) ?> dari <?= $newsTotal ?> berita</span>
      <?php endif; ?>
    </div>

    <?php if (! empty($gridNews)): ?>
    <div class="news-six-grid">
      <?php foreach ($gridNews as $a): ?>
      <a class="news-mini-card" href="<?= base_url('berita/' . $a['slug']) ?>">
        <div class="news-mini-thumb">
          <?php if (! empty($a['thumbnail'])): ?>
            <img src="<?= base_url('uploads/' . esc($a['thumbnail'])) ?>" alt="<?= esc($a['title']) ?>" loading="lazy">
          <?php else: ?>
            <span>SMTI</span>
          <?php endif; ?>
        </div>
        <div class="news-mini-body">
          <span class="n"><?= esc(strtoupper($a['category'] ?? 'Berita')) ?> &middot; <?= esc(tgl_id($a['published_at'])) ?></span>
          <h3><?= esc($a['title']) ?></h3>
          <p><?= esc(ringkas($a)) ?></p>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
      <p class="news-empty">Belum ada berita lainnya.</p>
    <?php endif; ?>

    <?php if ($newsPages > 1): ?>
    <?php
      $pageList = [];
      foreach (range(1, $newsPages) as $n) {
          if ($n === 1 || $n === $newsPages || abs($n - $newsPage) <= 1) {
              $pageList[] = $n;
          } elseif (end($pageList) !== '…') {
              $pageList[] = '…';
          }
      }
    ?>
    <nav class="news-pager home-pager" aria-label="Navigasi halaman berita">
      <?php if ($newsPage > 1): ?>
        <a class="pager-btn" rel="prev" href="<?= esc($newsPageUrl($newsPage - 1)) ?>" aria-label="Halaman sebelumnya"><span aria-hidden="true">&larr;</span><span class="lbl">Sebelumnya</span></a>
      <?php else: ?>
        <span class="pager-btn is-disabled" aria-disabled="true"><span aria-hidden="true">&larr;</span><span class="lbl">Sebelumnya</span></span>
      <?php endif; ?>

      <div class="pager-pages">
        <?php foreach ($pageList as $p): ?>
          <?php if ($p === '…'): ?>
            <span class="pager-gap" aria-hidden="true">&hellip;</span>
          <?php elseif ($p === $newsPage): ?>
            <span class="pager-num active" aria-current="page"><?= $p ?></span>
          <?php else: ?>
            <a class="pager-num" href="<?= esc($newsPageUrl($p)) ?>" aria-label="Halaman <?= $p ?>"><?= $p ?></a>
          <?php endif; ?>
        <?php endforeach; ?>
      </div>

      <?php if ($newsPage < $newsPages): ?>
        <a class="pager-btn" rel="next" href="<?= esc($newsPageUrl($newsPage + 1)) ?>" aria-label="Halaman berikutnya"><span class="lbl">Berikutnya</span><span aria-hidden="true">&rarr;</span></a>
      <?php else: ?>
        <span class="pager-btn is-disabled" aria-disabled="true"><span class="lbl">Berikutnya</span><span aria-hidden="true">&rarr;</span></span>
      <?php endif; ?>
    </nav>
    <?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>








<section class="band rv">
  <h2>Wujudkan <span class="mint-grad">masa depan gemilang</span> bersama kami.</h2>
  <a href="<?= base_url('berita') ?>" class="btn fill">Ikuti Kabar Terbaru &rarr;</a>
</section>
<?= $this->endSection() ?>