<?= $this->extend('admin/layouts/main') ?>

<?= $this->section('content') ?>
<?php foreach (['error' => 'danger', 'success' => 'success'] as $k => $c): if (session()->getFlashdata($k)): ?>
    <div class="alert alert-<?= $c ?>"><?= esc(session()->getFlashdata($k)) ?></div>
<?php endif; endforeach; ?>

<div class="card shadow-sm border-0">
    <div class="card-body">
        <h5 class="mb-1">Laporan Pengelolaan dan Statistik Website</h5>
        <p class="text-muted small mb-3">Isi data yang tersedia. Kolom kosong akan ditulis <strong>[Belum diisi]</strong> pada laporan tanpa dibuatkan angka atau bukti palsu.</p>

        <form method="post" action="<?= base_url('admin/laporan/unduh') ?>">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label fw-semibold">Jenis Laporan</label>
                <?php foreach ($types as $key => $label): ?>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="jenis" id="j<?= esc($key) ?>" value="<?= esc($key) ?>" <?= $key === 'pengelolaan' ? 'checked' : '' ?>>
                        <label class="form-check-label" for="j<?= esc($key) ?>"><?= esc($label) ?></label>
                    </div>
                <?php endforeach; ?>
            </div>

            <h6 class="border-bottom pb-2 mt-3">Identitas Laporan</h6>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Nama instansi/unit kerja</label>
                    <input class="form-control" name="identity[institution]" value="SMK SMTI Banda Aceh">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Alamat website</label>
                    <input class="form-control" type="url" name="identity[website]" value="<?= esc(base_url()) ?>" placeholder="https://namadomain.go.id">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Periode awal</label>
                    <input class="form-control" type="date" name="dari" value="<?= esc($from) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Periode akhir</label>
                    <input class="form-control" type="date" name="sampai" value="<?= esc($to) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Periode pembanding</label>
                    <input class="form-control" name="identity[comparison_period]" placeholder="Contoh: November 2026">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Sumber data statistik</label>
                    <select class="form-select" name="identity[data_source]">
                        <option value="">[Belum diisi]</option>
                        <option>Google Analytics 4</option>
                        <option>Log Server</option>
                        <option>Matomo</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Nama penyusun</label>
                    <input class="form-control" name="identity[preparer_name]" value="<?= esc(session('userName')) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">NIP penyusun</label>
                    <input class="form-control" name="identity[preparer_nip]">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Jabatan penyusun</label>
                    <input class="form-control" name="identity[preparer_position]">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Nama pimpinan pengesah</label>
                    <input class="form-control" name="identity[approver_name]">
                </div>
                <div class="col-md-3">
                    <label class="form-label">NIP pimpinan</label>
                    <input class="form-control" name="identity[approver_nip]">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Jabatan pimpinan</label>
                    <input class="form-control" name="identity[approver_position]">
                </div>
            </div>

            <h6 class="border-bottom pb-2 mt-4">Statistik Pengunjung</h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead><tr><th>Indikator</th><th>Periode ini</th><th>Periode lalu</th></tr></thead>
                    <tbody>
                    <?php
                    $metrics = [
                        'users' => ['Total pengunjung (users)', 'number'],
                        'new_users' => ['Pengunjung baru', 'number'],
                        'returning_users' => ['Pengunjung kembali', 'number'],
                        'sessions' => ['Total sesi', 'number'],
                        'pageviews' => ['Tayangan halaman', 'number'],
                        'pages_per_session' => ['Halaman per sesi', 'decimal'],
                        'avg_duration' => ['Rata-rata durasi (mm:ss)', 'text'],
                        'engagement_rate' => ['Rasio keterlibatan (%)', 'decimal'],
                    ];
                    foreach ($metrics as $key => [$label, $type]): ?>
                        <tr>
                            <td><?= esc($label) ?></td>
                            <td><input class="form-control form-control-sm" type="<?= $type === 'text' ? 'text' : 'number' ?>" step="<?= $type === 'decimal' ? '0.01' : '1' ?>" name="stats[current][<?= $key ?>]" placeholder="[Belum diisi]"></td>
                            <td><input class="form-control form-control-sm" type="<?= $type === 'text' ? 'text' : 'number' ?>" step="<?= $type === 'decimal' ? '0.01' : '1' ?>" name="stats[previous][<?= $key ?>]" placeholder="[Belum diisi]"></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="row g-3 mt-1">
                <div class="col-md-4"><label class="form-label">Perangkat utama</label><textarea class="form-control" rows="2" name="stats[devices]" placeholder="Contoh: Mobile 70%, Desktop 28%, Tablet 2%"></textarea></div>
                <div class="col-md-4"><label class="form-label">Peramban utama</label><textarea class="form-control" rows="2" name="stats[browsers]" placeholder="Contoh: Chrome, Safari, Firefox"></textarea></div>
                <div class="col-md-4"><label class="form-label">Wilayah pengunjung teratas</label><textarea class="form-control" rows="2" name="stats[regions]" placeholder="Contoh: Aceh, Sumatera Utara, DKI Jakarta"></textarea></div>
            </div>

            <h6 class="border-bottom pb-2 mt-4">5 Halaman/Dokumen Terpopuler</h6>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead><tr><th>Judul</th><th>URL</th><th>Tayangan/unduhan</th><th>Kategori</th></tr></thead>
                    <tbody>
                    <?php for ($i = 0; $i < 5; $i++): ?>
                        <tr>
                            <td><input class="form-control form-control-sm" name="stats[top_pages][<?= $i ?>][title]"></td>
                            <td><input class="form-control form-control-sm" name="stats[top_pages][<?= $i ?>][url]"></td>
                            <td><input class="form-control form-control-sm" type="number" min="0" name="stats[top_pages][<?= $i ?>][views]"></td>
                            <td><input class="form-control form-control-sm" name="stats[top_pages][<?= $i ?>][category]"></td>
                        </tr>
                    <?php endfor; ?>
                    </tbody>
                </table>
            </div>

            <h6 class="border-bottom pb-2 mt-4">Sumber Trafik</h6>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead><tr><th>Sumber</th><th>Jumlah sesi</th><th>Persentase</th></tr></thead>
                    <tbody>
                    <?php foreach (['Organic Search', 'Direct', 'Organic Social', 'Referral'] as $i => $source): ?>
                        <tr>
                            <td><input class="form-control form-control-sm" name="stats[traffic][<?= $i ?>][source]" value="<?= esc($source) ?>" readonly></td>
                            <td><input class="form-control form-control-sm" type="number" min="0" name="stats[traffic][<?= $i ?>][sessions]"></td>
                            <td><input class="form-control form-control-sm" type="number" min="0" max="100" step="0.01" name="stats[traffic][<?= $i ?>][percentage]"></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <h6 class="border-bottom pb-2 mt-4">Layanan Publik dan Interaksi</h6>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label">Klik layanan</label><input class="form-control" type="number" min="0" name="stats[service_clicks]"></div>
                <div class="col-md-6"><label class="form-label">Unduhan dokumen</label><input class="form-control" type="number" min="0" name="stats[document_downloads]"></div>
                <div class="col-md-6"><label class="form-label">Permohonan PPID (jumlah/status)</label><textarea class="form-control" rows="2" name="stats[ppid_requests]" placeholder="Contoh: 12 permohonan; 8 selesai; 4 proses"></textarea></div>
                <div class="col-md-6"><label class="form-label">Pengaduan (jumlah/status)</label><textarea class="form-control" rows="2" name="stats[complaints]" placeholder="Contoh: 5 pengaduan; 3 selesai; 2 proses"></textarea></div>
            </div>

            <h6 class="border-bottom pb-2 mt-4">Kepatuhan Regulasi dan Konten</h6>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label">Status domain resmi dan subdomain</label><textarea class="form-control" rows="2" name="compliance[domain_status]"></textarea></div>
                <div class="col-md-6"><label class="form-label">Bukti/tautan domain</label><input class="form-control" type="url" name="compliance[domain_evidence]"></div>
                <div class="col-md-6"><label class="form-label">Status PSE Lingkup Publik</label><textarea class="form-control" rows="2" name="compliance[pse_status]"></textarea></div>
                <div class="col-md-6"><label class="form-label">Nomor tanda daftar PSE</label><input class="form-control" name="compliance[pse_number]"></div>
                <div class="col-md-4"><label class="form-label">Informasi berkala</label><textarea class="form-control" rows="2" name="compliance[periodic_info]"></textarea></div>
                <div class="col-md-4"><label class="form-label">Informasi serta-merta</label><textarea class="form-control" rows="2" name="compliance[immediate_info]"></textarea></div>
                <div class="col-md-4"><label class="form-label">Informasi setiap saat</label><textarea class="form-control" rows="2" name="compliance[available_info]"></textarea></div>
                <div class="col-12"><label class="form-label">Tautan PPID</label><input class="form-control" type="url" name="compliance[ppid_url]"></div>
            </div>

            <h6 class="border-bottom pb-2 mt-4">Pemeliharaan Teknis dan Keamanan</h6>
            <div class="row g-3">
                <div class="col-md-3"><label class="form-label">Uptime (%)</label><input class="form-control" type="number" min="0" max="100" step="0.01" name="technical[uptime]"></div>
                <div class="col-md-3"><label class="form-label">Total downtime</label><input class="form-control" name="technical[downtime]" placeholder="Contoh: 2 jam 15 menit"></div>
                <div class="col-md-3"><label class="form-label">Jadwal backup</label><input class="form-control" name="technical[backup_schedule]"></div>
                <div class="col-md-3"><label class="form-label">Lokasi backup</label><input class="form-control" name="technical[backup_location]"></div>
                <div class="col-md-6"><label class="form-label">Hasil uji pemulihan backup</label><textarea class="form-control" rows="2" name="technical[backup_test]"></textarea></div>
                <div class="col-md-6"><label class="form-label">Evaluasi hak akses admin</label><textarea class="form-control" rows="2" name="technical[access_review]"></textarea></div>
                <div class="col-md-4"><label class="form-label">Versi CMS/aplikasi</label><input class="form-control" name="technical[cms_version]" value="<?= esc(\CodeIgniter\CodeIgniter::CI_VERSION) ?>"></div>
                <div class="col-md-4"><label class="form-label">Versi PHP</label><input class="form-control" name="technical[php_version]" value="<?= esc(PHP_VERSION) ?>"></div>
                <div class="col-md-4"><label class="form-label">Versi database</label><input class="form-control" name="technical[database_version]"></div>
                <div class="col-md-6"><label class="form-label">Masa berlaku SSL/HTTPS</label><input class="form-control" type="date" name="technical[ssl_expiry]"></div>
                <div class="col-md-6"><label class="form-label">Jumlah insiden keamanan</label><input class="form-control" type="number" min="0" name="technical[security_incidents]"></div>
            </div>

            <h6 class="border-bottom pb-2 mt-4">Kendala dan Tindak Lanjut</h6>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead><tr><th>Kendala</th><th>Akar masalah</th><th>Rencana perbaikan</th><th>Penanggung jawab</th><th>Target selesai</th></tr></thead>
                    <tbody>
                    <?php for ($i = 0; $i < 5; $i++): ?>
                        <tr>
                            <td><input class="form-control form-control-sm" name="technical[issues][<?= $i ?>][issue]"></td>
                            <td><input class="form-control form-control-sm" name="technical[issues][<?= $i ?>][root_cause]"></td>
                            <td><input class="form-control form-control-sm" name="technical[issues][<?= $i ?>][action]"></td>
                            <td><input class="form-control form-control-sm" name="technical[issues][<?= $i ?>][owner]"></td>
                            <td><input class="form-control form-control-sm" type="date" name="technical[issues][<?= $i ?>][target]"></td>
                        </tr>
                    <?php endfor; ?>
                    </tbody>
                </table>
            </div>
            <div class="mb-3">
                <label class="form-label">Daftar lampiran</label>
                <textarea class="form-control" rows="3" name="technical[attachments]" placeholder="Tuliskan nama dan nomor lampiran yang akan dilampirkan."></textarea>
            </div>

            <div class="d-flex gap-2">
                <label class="form-label fw-semibold mt-2">Format:</label>
                <div class="form-check mt-2"><input class="form-check-input" type="radio" name="format" id="fpdf" value="pdf" checked><label class="form-check-label" for="fpdf">PDF</label></div>
                <div class="form-check mt-2"><input class="form-check-input" type="radio" name="format" id="fword" value="word"><label class="form-check-label" for="fword">Microsoft Word (.doc)</label></div>
            </div>
            <?php if (! $pdf): ?>
                <div class="form-text text-warning mb-3">Library PDF belum terpasang. PDF akan terbuka sebagai halaman cetak; pilih “Simpan sebagai PDF”.</div>
            <?php endif; ?>
            <button class="btn btn-primary"><i class="bi bi-download"></i> Buat &amp; Unduh Laporan</button>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
