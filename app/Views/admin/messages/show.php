<?= $this->extend('admin/layouts/main') ?>

<?= $this->section('content') ?>
<?php $id = (int) $row['id']; ?>
<div class="mb-3"><a href="<?= base_url('admin/messages') ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> Kembali ke Pesan Masuk</a></div>

<div class="card shadow-sm border-0" style="max-width:760px">
    <div class="card-body p-4">
        <h5 class="mb-1"><?= esc($row['subject'] ?: 'Tanpa subjek') ?></h5>
        <div class="small text-muted mb-3">
            <?= esc(date('d/m/Y H:i', strtotime($row['created_at']))) ?>
        </div>
        <dl class="row small mb-3">
            <dt class="col-sm-3">Nama</dt><dd class="col-sm-9"><?= esc($row['name']) ?></dd>
            <dt class="col-sm-3">Email</dt><dd class="col-sm-9"><a href="mailto:<?= esc($row['email'], 'attr') ?>"><?= esc($row['email']) ?></a></dd>
            <?php if ($row['phone']): ?><dt class="col-sm-3">Telepon</dt><dd class="col-sm-9"><a href="tel:<?= esc(preg_replace('/[^0-9+]/', '', $row['phone']), 'attr') ?>"><?= esc($row['phone']) ?></a></dd><?php endif; ?>
        </dl>
        <div class="border rounded p-3 mb-3" style="white-space:pre-wrap"><?= esc($row['body']) ?></div>

        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-primary btn-sm" href="mailto:<?= esc($row['email'], 'attr') ?>?subject=<?= esc(rawurlencode('Re: ' . ($row['subject'] ?: 'Pesan Anda')), 'attr') ?>"><i class="bi bi-reply"></i> Balas via Email</a>
            <?php if (can('notifications.edit')): ?>
                <form action="<?= base_url('admin/messages/' . $id . '/status') ?>" method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="status" value="new"><button class="btn btn-outline-secondary btn-sm">Tandai belum dibaca</button></form>
                <?php if ($row['status'] !== 'archived'): ?>
                    <form action="<?= base_url('admin/messages/' . $id . '/status') ?>" method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="status" value="archived"><button class="btn btn-outline-secondary btn-sm"><i class="bi bi-archive"></i> Arsipkan</button></form>
                <?php endif; ?>
            <?php endif; ?>
            <?php if (can('notifications.delete')): ?>
                <form action="<?= base_url('admin/messages/' . $id . '/delete') ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus pesan ini?')"><?= csrf_field() ?><button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i> Hapus</button></form>
            <?php endif; ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
