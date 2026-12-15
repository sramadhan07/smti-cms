<?= $this->extend('admin/layouts/main') ?>

<?= $this->section('content') ?>
<?php foreach (['error' => 'danger', 'success' => 'success'] as $k => $c): if (session()->getFlashdata($k)): ?>
    <div class="alert alert-<?= $c ?>"><?= esc(session()->getFlashdata($k)) ?></div>
<?php endif; endforeach; ?>

<div class="card shadow-sm border-0">
    <div class="card-body">
        <h5 class="mb-1">Laporan Pengelolaan dan Statistik Website</h5>
        <p class="text-muted small mb-3">Statistik pengunjung diambil otomatis dari aktivitas website. Data yang tidak tersedia dari server ditulis <strong>[Belum diisi]</strong>.</p>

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
                    <input class="form-control" value="Dihitung otomatis dengan durasi periode yang sama" readonly>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Sumber data statistik</label>
                    <input class="form-control" value="Statistik internal website CMS" readonly>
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

            <div class="alert alert-info">
                Statistik periode berjalan dan pembanding, halaman terpopuler, sumber trafik, perangkat, serta peramban akan diambil otomatis ketika laporan dibuat.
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
