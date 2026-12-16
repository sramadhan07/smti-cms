<?= $this->extend('admin/layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center gap-2 flex-wrap mb-3">
    <div>
        <h5 class="sec mb-1">Card Layanan</h5>
        <p class="text-muted small mb-0">Atur maksimum 8 layanan agar tampil rapi dalam 2 baris × 4 kolom.</p>
    </div>
    <?php if (can('services.create') && ! $migrationRequired): ?>
        <a href="<?= base_url('admin/services/create') ?>" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Tambah Layanan</a>
    <?php endif; ?>
</div>

<?php if ($migrationRequired): ?>
    <div class="alert alert-danger">Tabel card layanan belum tersedia. Jalankan migrasi database terlebih dahulu.</div>
<?php elseif ($items === []): ?>
    <div class="card p-4 text-center text-muted">Belum ada card layanan.</div>
<?php else: ?>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Urutan</th><th>Layanan</th><th>Tautan</th><th>Warna</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= (int) $item['sort_order'] ?></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="rounded-3 text-white d-inline-flex align-items-center justify-content-center" style="width:42px;height:42px;background:<?= esc($item['color']) ?>">
                                    <?php if (str_starts_with((string) $item['icon'], 'bi-')): ?>
                                        <i class="bi <?= esc($item['icon']) ?>"></i>
                                    <?php else: ?>
                                        <img src="<?= esc(preg_match('/^https?:\/\//i', $item['icon']) ? $item['icon'] : base_url($item['icon']), 'attr') ?>" alt="" width="30" height="30" style="object-fit:contain">
                                    <?php endif; ?>
                                </span>
                                <div><b><?= esc($item['title']) ?></b><br><small class="text-muted"><?= esc($item['description']) ?></small></div>
                            </div>
                        </td>
                        <td class="text-break"><a href="<?= esc($item['url']) ?>" target="_blank" rel="noopener noreferrer"><?= esc($item['url']) ?></a></td>
                        <td><span class="badge" style="background:<?= esc($item['color']) ?>"><?= esc($item['color']) ?></span></td>
                        <td><span class="badge text-bg-<?= $item['status'] === 'publish' ? 'success' : 'secondary' ?>"><?= esc(ucfirst($item['status'])) ?></span></td>
                        <td class="text-end text-nowrap">
                            <?php if (can('services.edit')): ?><a href="<?= base_url('admin/services/' . (int) $item['id'] . '/edit') ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a><?php endif; ?>
                            <?php if (can('services.delete')): ?>
                                <form action="<?= base_url('admin/services/' . (int) $item['id'] . '/delete') ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus card layanan <?= esc($item['title'], 'js') ?>?')">
                                    <?= csrf_field() ?><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
