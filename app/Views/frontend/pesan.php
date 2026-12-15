<?= $this->extend('frontend/layout') ?>

<?= $this->section('content') ?>
<?php
$ok       = session()->getFlashdata('msg_success');
$err      = session()->getFlashdata('msg_error');
$question = (new \App\Libraries\PesanGuard())->challenge();
?>
<section class="msg-page">
    <header class="msg-hero">
        <span class="msg-eyebrow">LAYANAN</span>
        <h1>Kirim Pesan</h1>
        <p>Sampaikan pertanyaan, saran, atau informasi kepada SMK SMTI Banda Aceh. Pesan Anda akan dibaca oleh admin sekolah.</p>
    </header>

    <div class="msg-box" id="pesan">
        <?php if ($ok): ?><div class="msg-alert msg-alert-ok" role="status"><?= esc($ok) ?></div><?php endif; ?>
        <?php if ($err): ?><div class="msg-alert msg-alert-err" role="alert"><?= esc($err) ?></div><?php endif; ?>

        <form action="<?= base_url('pesan') ?>" method="post" class="msg-form" novalidate>
            <?= csrf_field() ?>
            <div class="msg-hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

            <div class="msg-row">
                <label class="msg-field"><span>Nama lengkap <b>*</b></span>
                    <input type="text" name="name" maxlength="100" required autocomplete="name" value="<?= esc(old('name')) ?>"></label>
                <label class="msg-field"><span>Email <b>*</b></span>
                    <input type="email" name="email" maxlength="150" required autocomplete="email" value="<?= esc(old('email')) ?>"></label>
            </div>
            <div class="msg-row">
                <label class="msg-field"><span>Telepon / WhatsApp</span>
                    <input type="tel" name="phone" maxlength="20" autocomplete="tel" value="<?= esc(old('phone')) ?>"></label>
                <label class="msg-field"><span>Subjek</span>
                    <input type="text" name="subject" maxlength="150" value="<?= esc(old('subject')) ?>"></label>
            </div>
            <label class="msg-field"><span>Pesan <b>*</b></span>
                <textarea name="message" rows="6" minlength="10" maxlength="2000" required><?= esc(old('message')) ?></textarea></label>

            <div class="msg-verify">
                <label class="msg-field"><span>Verifikasi: berapa hasil <strong class="msg-q" id="msgQ"><?= esc($question) ?></strong> ? <b>*</b></span>
                    <input type="text" name="verifikasi" inputmode="numeric" pattern="-?[0-9]{1,3}" maxlength="4" required autocomplete="off"></label>
                <button type="button" class="msg-refresh" id="msgRefresh">Soal baru</button>
            </div>

            <button type="submit" class="msg-btn">Kirim Pesan</button>
        </form>
    </div>
</section>
<script>
(function () {
    var btn = document.getElementById('msgRefresh'), q = document.getElementById('msgQ');
    if (!btn || !q || !window.fetch) return;
    btn.addEventListener('click', function () {
        fetch('<?= base_url('pesan/soal') ?>', {headers: {'Accept': 'application/json'}, cache: 'no-store'})
            .then(function (r) { return r.json(); })
            .then(function (d) { if (d && d.question) q.textContent = d.question; });
    });
})();
</script>
<?= $this->endSection() ?>
