<?= $this->extend('admin/layouts/main') ?>

<?= $this->section('content') ?>
<?php
$tabs = ['all' => 'Masuk', 'new' => 'Belum dibaca', 'read' => 'Dibaca', 'archived' => 'Arsip'];
$cnt  = static fn (string $k) => $k === 'all' ? (int) (($counts['new'] ?? 0) + ($counts['read'] ?? 0)) : (int) ($counts[$k] ?? 0);
?>
<div class="d-flex justify-content-between align-items-center gap-2 flex-wrap mb-3">
    <div>
        <h5 class="sec mb-1">Pesan Masuk</h5>
        <p class="text-muted small mb-0">Pesan dari formulir di halaman publik.</p>
    </div>
    <form method="get" class="d-flex gap-2">
        <input type="hidden" name="status" value="<?= esc($status) ?>">
        <input type="search" name="q" value="<?= esc($q) ?>" class="form-control form-control-sm" placeholder="Cari nama, email, subjek">
        <button class="btn btn-sm btn-outline-primary"><i class="bi bi-search"></i></button>
    </form>
</div>

<ul class="nav nav-pills mb-3 gap-1">
    <?php foreach ($tabs as $k => $label): ?>
        <li class="nav-item"><a class="nav-link py-1 <?= $status === $k ? 'active' : '' ?>" href="<?= base_url('admin/messages?status=' . $k) ?>"><?= esc($label) ?> <span class="badge text-bg-light"><?= $cnt($k) ?></span></a></li>
    <?php endforeach; ?>
</ul>

<?php if (! $rows): ?>
    <div class="card p-4 text-center text-muted">Tidak ada pesan.</div>
<?php else: ?>
    <div class="table-responsive card">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Pengirim</th><th>Subjek</th><th>Waktu</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $m): $id = (int) $m['id']; $new = $m['status'] === 'new'; ?>
                <tr>
                    <td>
                        <a href="<?= base_url('admin/messages/' . $id) ?>" class="text-decoration-none <?= $new ? 'fw-bold' : '' ?>"><?= $new ? '<span class="badge text-bg-danger me-1">Baru</span>' : '' ?><?= esc($m['name']) ?></a>
                        <div class="small text-muted"><?= esc($m['email']) ?></div>
                    </td>
                    <td class="<?= $new ? 'fw-semibold' : '' ?>"><?= esc($m['subject'] ?: mb_strimwidth((string) $m['body'], 0, 60, '…')) ?></td>
                    <td class="small text-nowrap"><?= esc(date('d/m/Y H:i', strtotime($m['created_at']))) ?></td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-outline-primary" href="<?= base_url('admin/messages/' . $id) ?>" aria-label="Buka pesan"><i class="bi bi-envelope-open"></i></a>
                        <?php if (can('notifications.delete')): ?>
                            <form action="<?= base_url('admin/messages/' . $id . '/delete') ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus pesan ini?')">
                                <?= csrf_field() ?>
                                <button class="btn btn-sm btn-outline-danger" aria-label="Hapus pesan"><i class="bi bi-trash"></i></button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="mt-3"><?= $pager->links() ?></div>
<?php endif; ?>
<?= $this->endSection() ?>
