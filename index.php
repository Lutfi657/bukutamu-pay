<?php
require __DIR__ . '/lib/app.php';
mulai_session();

$cfg     = config();
$errors  = [];
$old     = ['nama' => '', 'instansi' => '', 'telepon' => '', 'keperluan' => '', 'jumlah_orang' => 1];
$flash   = ambil_flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $errors[] = 'Sesi Anda sudah kedaluwarsa. Silakan muat ulang halaman lalu coba lagi.';
    } else {
        $aksi = $_POST['aksi'] ?? '';

        if ($aksi === 'checkin') {
            $old['nama']         = trim((string) ($_POST['nama'] ?? ''));
            $old['instansi']     = trim((string) ($_POST['instansi'] ?? ''));
            $old['telepon']      = trim((string) ($_POST['telepon'] ?? ''));
            $old['keperluan']    = trim((string) ($_POST['keperluan'] ?? ''));
            $old['jumlah_orang'] = max(1, (int) ($_POST['jumlah_orang'] ?? 1));

            if ($old['nama'] === '') {
                $errors[] = 'Nama tamu wajib diisi.';
            }
            if (mb_strlen($old['nama']) > 100) {
                $errors[] = 'Nama maksimal 100 karakter.';
            }
            if (mb_strlen($old['instansi']) > 120) {
                $errors[] = 'Instansi maksimal 120 karakter.';
            }
            if ($old['telepon'] !== '' && !preg_match('/^[0-9+\-() ]{5,20}$/', $old['telepon'])) {
                $errors[] = 'Nomor telepon tidak valid.';
            }
            if (mb_strlen($old['keperluan']) > 200) {
                $errors[] = 'Keperluan maksimal 200 karakter.';
            }

            if (!$errors) {
                $kode = buat_kode();
                $stmt = db()->prepare(
                    'INSERT INTO tamu (kode, nama, instansi, telepon, keperluan, jumlah_orang, waktu_masuk)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $kode,
                    $old['nama'],
                    $old['instansi'],
                    $old['telepon'],
                    $old['keperluan'],
                    $old['jumlah_orang'],
                    date('Y-m-d H:i:s'),
                ]);
                flash('sukses', 'Check-in berhasil. Kode check-out Anda: <span class="kode">' . e($kode) . '</span>');
                redirect('index.php#daftar');
            }
        }

        if ($aksi === 'checkout') {
            $kode = strtoupper(trim((string) ($_POST['kode'] ?? '')));
            if ($kode === '') {
                $errors[] = 'Masukkan kode check-out Anda.';
            } else {
                $stmt = db()->prepare('SELECT id FROM tamu WHERE kode = ? AND waktu_keluar IS NULL');
                $stmt->execute([$kode]);
                $tamu = $stmt->fetch();

                if (!$tamu) {
                    $errors[] = 'Kode tidak ditemukan atau tamu sudah check-out.';
                } else {
                    $stmt = db()->prepare('UPDATE tamu SET waktu_keluar = ? WHERE id = ?');
                    $stmt->execute([date('Y-m-d H:i:s'), $tamu['id']]);
                    flash('sukses', 'Check-out berhasil. Terima kasih telah berkunjung!');
                    redirect('index.php#daftar');
                }
            }
        }
    }
}

$daftar = tamu_hari_ini();
$diDalam = 0;
foreach ($daftar as $t) {
    if ($t['waktu_keluar'] === null) {
        $diDalam++;
    }
}
$totalHariIni = 0;
foreach ($daftar as $t) {
    if (substr($t['waktu_masuk'], 0, 10) === date('Y-m-d')) {
        $totalHariIni++;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#0b6b62">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='16' fill='%230f8a7e'/%3E%3Ctext x='32' y='43' font-family='Arial,sans-serif' font-size='24' font-weight='700' fill='%23fff' text-anchor='middle'%3EBT%3C/text%3E%3C/svg%3E">
<title>Buku Tamu &middot; <?= e($cfg['nama_instansi']) ?></title>
<?= tema_awal() ?>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
    <div class="wrap topbar-inner">
        <a class="brand" href="index.php">
            <span class="brand-mark">BT</span>
            <span class="brand-text">
                <strong><?= e($cfg['nama_aplikasi']) ?></strong>
                <small><?= e($cfg['nama_instansi']) ?></small>
            </span>
        </a>
        <nav class="nav-menu">
            <a href="index.php#catat">Isi Buku Tamu</a>
            <a href="index.php#daftar">Daftar Tamu</a>
            <a href="index.php#checkout">Check-out</a>
            <?= tombol_tema() ?>
            <a class="nav-admin" href="admin.php">Admin</a>
        </nav>
    </div>
</header>

<main class="wrap">
    <section class="hero">
        <p class="eyebrow">Buku Tamu Digital</p>
        <h1>Selamat datang, silakan catat kedatangan Anda.</h1>
        <div class="lede">
            <span><?= e(tanggal_indo(date('Y-m-d'))) ?></span>
            <span class="dot"></span>
            <span><?= $totalHariIni ?> tamu hari ini</span>
            <span class="dot"></span>
            <span><?= $diDalam ?> masih di dalam</span>
        </div>
    </section>

    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['tipe']) ?>"><?= $flash['pesan'] ?></div>
    <?php endif; ?>

    <?php if ($errors): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $pesan): ?>
                <p><?= e($pesan) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="dua-kolom">
        <section class="card card-form" id="catat">
            <h2><span class="eyebrow">Formulir</span>Check-in Tamu</h2>
            <form method="post" action="index.php#catat" class="form">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="checkin">

                <label class="field">
                    <span>Nama lengkap <b>*</b></span>
                    <input type="text" name="nama" maxlength="100" required value="<?= e($old['nama']) ?>" placeholder="Contoh: Budi Santoso">
                </label>

                <div class="field-row">
                    <label class="field">
                        <span>Instansi / asal</span>
                        <input type="text" name="instansi" maxlength="120" value="<?= e($old['instansi']) ?>" placeholder="Contoh: PT Maju Jaya">
                    </label>
                    <label class="field">
                        <span>No. HP</span>
                        <input type="tel" name="telepon" maxlength="20" value="<?= e($old['telepon']) ?>" placeholder="08xx">
                    </label>
                </div>

                <label class="field">
                    <span>Keperluan</span>
                    <input type="text" name="keperluan" maxlength="200" value="<?= e($old['keperluan']) ?>" placeholder="Contoh: Rapat koordinasi">
                </label>

                <label class="field field-sempit">
                    <span>Jumlah orang</span>
                    <input type="number" name="jumlah_orang" min="1" max="99" value="<?= e($old['jumlah_orang']) ?>">
                </label>

                <button type="submit" class="btn btn-primary btn-block">Catat Check-in</button>
                <p class="hint">Setelah tersimpan Anda akan menerima kode 6 karakter untuk check-out.</p>
            </form>
        </section>

        <section class="card" id="daftar">
            <h2><span class="eyebrow">Menu Tamu</span>Daftar Tamu</h2>
            <?php if (!$daftar): ?>
                <p class="empty">Belum ada tamu tercatat. Jadilah yang pertama mengisi buku tamu.</p>
            <?php else: ?>
                <ol class="menu-list">
                    <?php foreach ($daftar as $t): ?>
                        <?php $masihDiDalam = $t['waktu_keluar'] === null; ?>
                        <li class="menu-item">
                            <div class="menu-main">
                                <div class="menu-name">
                                    <span class="nama"><?= e($t['nama']) ?></span>
                                    <span class="menu-dots"></span>
                                    <span class="menu-time"><?= e(jam($t['waktu_masuk'])) ?></span>
                                </div>
                                <p class="menu-meta">
                                    <?= $t['instansi'] !== '' ? e($t['instansi']) . ' &middot; ' : '' ?>
                                    <?= $t['keperluan'] !== '' ? e($t['keperluan']) : 'Tanpa keterangan' ?>
                                    <?php if ((int) $t['jumlah_orang'] > 1): ?>
                                        &middot; <?= (int) $t['jumlah_orang'] ?> orang
                                    <?php endif; ?>
                                    <?php if (substr($t['waktu_masuk'], 0, 10) !== date('Y-m-d')): ?>
                                        &middot; <?= e(tanggal_pendek($t['waktu_masuk'])) ?>
                                    <?php endif; ?>
                                </p>
                            </div>
                            <span class="chip <?= $masihDiDalam ? 'chip-in' : 'chip-out' ?>">
                                <?= $masihDiDalam ? 'Di dalam' : 'Keluar ' . e(jam($t['waktu_keluar'])) ?>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </section>
    </div>

    <section class="card card-sempit checkout" id="checkout">
        <h2><span class="eyebrow">Selesai Berkunjung</span>Check-out</h2>
        <p class="muted">Masukkan kode 6 karakter yang Anda terima saat check-in.</p>
        <form method="post" action="index.php#checkout" class="form form-inline">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="checkout">
            <input type="text" name="kode" class="input-kode" maxlength="6" placeholder="ABC123" required
                   autocomplete="off" spellcheck="false">
            <button type="submit" class="btn btn-primary">Check-out</button>
        </form>
    </section>
</main>

<footer class="footer">
    <div class="wrap">
        <p><?= e($cfg['nama_aplikasi']) ?> &middot; <?= e($cfg['nama_instansi']) ?></p>
        <p class="muted">Halaman ini terbuka untuk umum. Pengelolaan data hanya melalui panel admin.</p>
    </div>
</footer>
<script src="assets/tema.js"></script>
</body>
</html>
