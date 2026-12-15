<?= $this->extend('admin/layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center gap-2 flex-wrap mb-3">
    <div>
        <h5 class="sec mb-1">Menu Navigasi</h5>
        <p class="text-muted small mb-0">Urutan menu induk dan submenu mengikuti nomor <strong>Urutan</strong> masing-masing.</p>
    </div>
    <?php if (can('navigation.create')): ?>
        <a href="<?= base_url('admin/navigation/create') ?>" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Tambah Menu</a>
    <?php endif; ?>
</div>

<?php if (! $items): ?>
    <div class="card p-4 text-center <?= $migrationRequired ? 'text-danger' : 'text-muted' ?>">
        <?= $migrationRequired ? 'Tabel navigasi belum tersedia. Jalankan migrasi database terlebih dahulu.' : 'Belum ada menu navigasi.' ?>
    </div>
<?php else: ?>
    <div class="table-responsive card">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Menu</th><th>Tautan</th><th>Target</th><th>Status</th><th>Urutan</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td class="fw-semibold"><?= esc($item['label']) ?><?php if ($item['children']): ?> <span class="badge text-bg-light"><?= count($item['children']) ?> submenu</span><?php endif; ?></td>
                        <td class="text-muted text-break"><?= esc($item['url']) ?></td>
                        <td><?= (int) $item['target_blank'] === 1 ? 'Tab baru' : 'Tab yang sama' ?></td>
                        <td><span class="badge text-bg-<?= $item['status'] === 'publish' ? 'success' : 'secondary' ?>"><?= esc(ucfirst($item['status'])) ?></span></td>
                        <td><?= (int) $item['sort_order'] ?></td>
                        <td class="text-end text-nowrap">
                            <?php if (can('navigation.edit')): ?><a href="<?= base_url('admin/navigation/' . (int) $item['id'] . '/edit') ?>" class="btn btn-sm btn-outline-primary" aria-label="Ubah menu"><i class="bi bi-pencil"></i></a><?php endif; ?>
                            <?php if (can('navigation.delete')): ?>
                                <form action="<?= base_url('admin/navigation/' . (int) $item['id'] . '/delete') ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus menu <?= esc($item['label'], 'js') ?> beserta submenu-nya?')">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Hapus menu"><i class="bi bi-trash"></i></button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php foreach ($item['children'] as $child): ?>
                        <tr class="table-light">
                            <td class="ps-5"><i class="bi bi-arrow-return-right text-muted me-2"></i><?= esc($child['label']) ?></td>
                            <td class="text-muted text-break"><?= esc($child['url']) ?></td>
                            <td><?= (int) $child['target_blank'] === 1 ? 'Tab baru' : 'Tab yang sama' ?></td>
                            <td><span class="badge text-bg-<?= $child['status'] === 'publish' ? 'success' : 'secondary' ?>"><?= esc(ucfirst($child['status'])) ?></span></td>
                            <td><?= (int) $child['sort_order'] ?></td>
                            <td class="text-end text-nowrap">
                                <?php if (can('navigation.edit')): ?><a href="<?= base_url('admin/navigation/' . (int) $child['id'] . '/edit') ?>" class="btn btn-sm btn-outline-primary" aria-label="Ubah submenu"><i class="bi bi-pencil"></i></a><?php endif; ?>
                                <?php if (can('navigation.delete')): ?>
                                    <form action="<?= base_url('admin/navigation/' . (int) $child['id'] . '/delete') ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus submenu <?= esc($child['label'], 'js') ?>?')">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Hapus submenu"><i class="bi bi-trash"></i></button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
