<?php
require __DIR__ . '/lib/app.php';
mulai_session();

$cfg       = config();
$loginErr  = null;
$aksiGet   = $_GET['aksi'] ?? '';
$navAktif  = $aksiGet === 'tambah' ? 'tambah' : 'data';

/* ---------- Login / logout ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'login') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!csrf_valid()) {
        $loginErr = 'Sesi kedaluwarsa, silakan coba lagi.';
    } elseif (
        hash_equals($cfg['admin']['username'], $username)
        && password_verify($password, $cfg['admin']['password_hash'])
    ) {
        session_regenerate_id(true);
        $_SESSION['admin'] = $username;
        $_SESSION['csrf']  = bin2hex(random_bytes(16));
        redirect('admin.php');
    } else {
        usleep(300000);
        $loginErr = 'Username atau password salah.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'logout') {
    if (csrf_valid()) {
        $_SESSION = [];
        session_destroy();
    }
    redirect('index.php');
}

if (!admin_masuk()) {
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b6b62">
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='16' fill='%230f8a7e'/%3E%3Ctext x='32' y='43' font-family='Arial,sans-serif' font-size='24' font-weight='700' fill='%23fff' text-anchor='middle'%3EBT%3C/text%3E%3C/svg%3E">
    <title>Masuk Admin &middot; <?= e($cfg['nama_aplikasi']) ?></title>
    <?= tema_awal() ?>
    <link rel="stylesheet" href="assets/style.css">
    </head>
    <body class="halaman-login">
    <?= tombol_tema('tema-melayang') ?>
    <main class="login-wrap">
        <div class="card login-card">
            <p class="eyebrow"><?= e($cfg['nama_instansi']) ?></p>
            <h1>Panel Admin</h1>
            <p class="muted">Halaman ini khusus pengelola buku tamu.</p>

            <?php if ($loginErr): ?>
                <div class="alert alert-error"><p><?= e($loginErr) ?></p></div>
            <?php endif; ?>

            <form method="post" action="admin.php" class="form">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="login">
                <label class="field">
                    <span>Username</span>
                    <input type="text" name="username" required autocomplete="username" autofocus>
                </label>
                <label class="field">
                    <span>Password</span>
                    <input type="password" name="password" required autocomplete="current-password">
                </label>
                <button type="submit" class="btn btn-primary btn-block">Masuk</button>
            </form>

            <p class="login-back"><a href="index.php">&larr; Kembali ke buku tamu</a></p>
        </div>
    </main>
    <script src="assets/tema.js"></script>
    </body>
    </html>
    <?php
    exit;
}

/* ---------- Aksi admin ---------- */
function waktu_input(?string $datetime, string $default = ''): string
{
    return $datetime ? date('Y-m-d\TH:i', strtotime($datetime)) : $default;
}

function normal_waktu($nilai): ?string
{
    $nilai = trim((string) $nilai);
    if ($nilai === '') {
        return null;
    }
    $ts = strtotime($nilai);
    return $ts === false ? null : date('Y-m-d H:i:s', $ts);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    if (!csrf_valid()) {
        flash('error', 'Sesi kedaluwarsa, perubahan tidak disimpan.');
        redirect('admin.php');
    }

    if ($aksi === 'simpan') {
        $id     = (int) ($_POST['id'] ?? 0);
        $nama   = trim((string) ($_POST['nama'] ?? ''));
        $data   = [
            'nama'         => $nama,
            'instansi'     => trim((string) ($_POST['instansi'] ?? '')),
            'telepon'      => trim((string) ($_POST['telepon'] ?? '')),
            'keperluan'    => trim((string) ($_POST['keperluan'] ?? '')),
            'jumlah_orang' => max(1, (int) ($_POST['jumlah_orang'] ?? 1)),
            'waktu_masuk'  => normal_waktu($_POST['waktu_masuk'] ?? ''),
            'waktu_keluar' => normal_waktu($_POST['waktu_keluar'] ?? ''),
        ];

        $err = [];
        if ($nama === '') {
            $err[] = 'Nama tamu wajib diisi.';
        }
        if (mb_strlen($nama) > 100) {
            $err[] = 'Nama maksimal 100 karakter.';
        }
        if ($data['waktu_masuk'] === null) {
            $err[] = 'Waktu masuk wajib diisi.';
        }
        if ($data['waktu_keluar'] !== null && $data['waktu_masuk'] !== null
            && $data['waktu_keluar'] < $data['waktu_masuk']) {
            $err[] = 'Waktu keluar tidak boleh lebih awal dari waktu masuk.';
        }

        if ($err) {
            flash('error', implode(' ', $err));
            redirect('admin.php' . ($id ? '?aksi=edit&id=' . $id : '?aksi=tambah'));
        }

        try {
            if ($id > 0) {
                $stmt = db()->prepare(
                    'UPDATE tamu SET nama = :nama, instansi = :instansi, telepon = :telepon,
                        keperluan = :keperluan, jumlah_orang = :jumlah_orang,
                        waktu_masuk = :waktu_masuk, waktu_keluar = :waktu_keluar
                     WHERE id = :id'
                );
                $stmt->execute($data + [':id' => $id]);
                flash('sukses', 'Data tamu berhasil diperbarui.');
            } else {
                $stmt = db()->prepare(
                    'INSERT INTO tamu (kode, nama, instansi, telepon, keperluan, jumlah_orang, waktu_masuk, waktu_keluar)
                     VALUES (:kode, :nama, :instansi, :telepon, :keperluan, :jumlah_orang, :waktu_masuk, :waktu_keluar)'
                );
                $stmt->execute([':kode' => buat_kode()] + $data);
                flash('sukses', 'Tamu baru berhasil ditambahkan.');
            }
        } catch (PDOException $ex) {
            flash('error', 'Data gagal disimpan. Silakan coba lagi.');
        }
        redirect('admin.php');
    }

    if ($aksi === 'hapus') {
        $stmt = db()->prepare('DELETE FROM tamu WHERE id = ?');
        $stmt->execute([(int) ($_POST['id'] ?? 0)]);
        flash('sukses', 'Data tamu telah dihapus.');
        redirect('admin.php');
    }

    if ($aksi === 'keluar') {
        $stmt = db()->prepare('UPDATE tamu SET waktu_keluar = ? WHERE id = ? AND waktu_keluar IS NULL');
        $stmt->execute([date('Y-m-d H:i:s'), (int) ($_POST['id'] ?? 0)]);
        flash($stmt->rowCount() ? 'sukses' : 'error', $stmt->rowCount() ? 'Tamu dicatat check-out.' : 'Tamu sudah check-out.');
        redirect('admin.php');
    }
}

/* ---------- Filter & data ---------- */
$q       = trim((string) ($_GET['q'] ?? ''));
$tanggal = array_key_exists('tanggal', $_GET) ? trim((string) $_GET['tanggal']) : date('Y-m-d');
$tanggalValid = $tanggal !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal);

$where  = [];
$params = [];
if ($q !== '') {
    $where[] = '(nama LIKE :q OR instansi LIKE :q OR keperluan LIKE :q OR kode LIKE :q)';
    $params[':q'] = '%' . $q . '%';
}
if ($tanggalValid) {
    $where[] = 'substr(waktu_masuk, 1, 10) = :tgl';
    $params[':tgl'] = $tanggal;
}
$sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$stmt = db()->prepare('SELECT * FROM tamu' . $sqlWhere . ' ORDER BY waktu_masuk DESC, id DESC');
$stmt->execute($params);
$daftar = $stmt->fetchAll();

$diDalam = 0;
foreach ($daftar as $t) {
    if ($t['waktu_keluar'] === null) {
        $diDalam++;
    }
}

/* ---------- Form tambah / edit ---------- */
$form = null;
if ($aksiGet === 'tambah') {
    $form = [
        'id' => 0, 'nama' => '', 'instansi' => '', 'telepon' => '', 'keperluan' => '',
        'jumlah_orang' => 1, 'waktu_masuk' => date('Y-m-d\TH:i'), 'waktu_keluar' => '',
    ];
} elseif ($aksiGet === 'edit' && isset($_GET['id'])) {
    $stmt = db()->prepare('SELECT * FROM tamu WHERE id = ?');
    $stmt->execute([(int) $_GET['id']]);
    $row = $stmt->fetch();
    if ($row) {
        $form = [
            'id'           => (int) $row['id'],
            'nama'         => $row['nama'],
            'instansi'     => $row['instansi'],
            'telepon'      => $row['telepon'],
            'keperluan'    => $row['keperluan'],
            'jumlah_orang' => (int) $row['jumlah_orang'],
            'waktu_masuk'  => waktu_input($row['waktu_masuk']),
            'waktu_keluar' => waktu_input($row['waktu_keluar']),
        ];
    }
}

$flash = ambil_flash();
$tautanFilter = 'admin.php?q=' . urlencode($q) . '&tanggal=' . urlencode($tanggal);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#0b6b62">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='16' fill='%230f8a7e'/%3E%3Ctext x='32' y='43' font-family='Arial,sans-serif' font-size='24' font-weight='700' fill='%23fff' text-anchor='middle'%3EBT%3C/text%3E%3C/svg%3E">
<title>Admin Buku Tamu &middot; <?= e($cfg['nama_instansi']) ?></title>
<?= tema_awal() ?>
<link rel="stylesheet" href="assets/style.css">
</head>
<body class="halaman-admin">
<header class="topbar">
    <div class="wrap topbar-inner">
        <a class="brand" href="admin.php">
            <span class="brand-mark">BT</span>
            <span class="brand-text">
                <strong><?= e($cfg['nama_aplikasi']) ?></strong>
                <small>Panel Admin</small>
            </span>
        </a>
        <nav class="nav-menu">
            <a href="admin.php" class="<?= $navAktif === 'data' ? 'aktif' : '' ?>">Data Tamu</a>
            <a href="admin.php?aksi=tambah" class="<?= $navAktif === 'tambah' ? 'aktif' : '' ?>">Tambah Tamu</a>
            <a href="index.php">Buku Tamu</a>
            <?= tombol_tema() ?>
            <form method="post" action="admin.php" class="nav-form">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="logout">
                <button type="submit" class="nav-logout">Keluar</button>
            </form>
        </nav>
    </div>
</header>

<main class="wrap">
    <div class="admin-head">
        <div>
            <p class="eyebrow">Ruang Kerja</p>
            <h1>Data Tamu</h1>
        </div>
        <div class="stats">
            <div class="stat"><span><?= count($daftar) ?></span><small>Ditampilkan</small></div>
            <div class="stat"><span><?= $diDalam ?></span><small>Di dalam</small></div>
            <div class="stat"><span><?= count($daftar) - $diDalam ?></span><small>Sudah keluar</small></div>
        </div>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['tipe']) ?>"><p><?= e($flash['pesan']) ?></p></div>
    <?php endif; ?>

    <?php if ($form): ?>
        <section class="card" id="form-tamu">
            <h2><span class="eyebrow"><?= $form['id'] ? 'Ubah data' : 'Tamu baru' ?></span>
                <?= $form['id'] ? 'Edit Tamu' : 'Tambah Tamu' ?></h2>
            <form method="post" action="admin.php" class="form form-grid">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="simpan">
                <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">

                <label class="field">
                    <span>Nama lengkap <b>*</b></span>
                    <input type="text" name="nama" maxlength="100" required value="<?= e($form['nama']) ?>">
                </label>
                <label class="field">
                    <span>Instansi / asal</span>
                    <input type="text" name="instansi" maxlength="120" value="<?= e($form['instansi']) ?>">
                </label>
                <label class="field">
                    <span>No. HP</span>
                    <input type="text" name="telepon" maxlength="20" value="<?= e($form['telepon']) ?>">
                </label>
                <label class="field">
                    <span>Keperluan</span>
                    <input type="text" name="keperluan" maxlength="200" value="<?= e($form['keperluan']) ?>">
                </label>
                <label class="field">
                    <span>Jumlah orang</span>
                    <input type="number" name="jumlah_orang" min="1" max="99" value="<?= (int) $form['jumlah_orang'] ?>">
                </label>
                <label class="field">
                    <span>Waktu masuk <b>*</b></span>
                    <input type="datetime-local" name="waktu_masuk" required value="<?= e($form['waktu_masuk']) ?>">
                </label>
                <label class="field">
                    <span>Waktu keluar</span>
                    <input type="datetime-local" name="waktu_keluar" value="<?= e($form['waktu_keluar']) ?>">
                </label>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                    <a class="btn btn-ghost" href="admin.php">Batal</a>
                </div>
            </form>
        </section>
    <?php endif; ?>

    <section class="card">
        <form method="get" action="admin.php" class="toolbar">
            <label class="field field-cari">
                <span>Cari</span>
                <input type="search" name="q" value="<?= e($q) ?>" placeholder="Nama, instansi, keperluan, kode">
            </label>
            <label class="field field-tanggal">
                <span>Tanggal masuk</span>
                <input type="date" name="tanggal" value="<?= e($tanggal) ?>">
            </label>
            <button type="submit" class="btn btn-secondary">Terapkan</button>
            <a class="btn btn-ghost" href="admin.php">Hari ini</a>
            <a class="btn btn-ghost" href="admin.php?q=<?= e(urlencode($q)) ?>&amp;tanggal=">Semua</a>
        </form>

        <?php if (!$daftar): ?>
            <p class="empty">Tidak ada data tamu untuk filter ini.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Masuk</th>
                            <th>Tamu</th>
                            <th>Keperluan</th>
                            <th>Kontak</th>
                            <th>Status</th>
                            <th class="th-aksi">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftar as $t): ?>
                            <?php $masihDiDalam = $t['waktu_keluar'] === null; ?>
                            <tr>
                                <td class="nowrap">
                                    <strong><?= e(jam($t['waktu_masuk'])) ?></strong><br>
                                    <small class="muted"><?= e(tanggal_pendek($t['waktu_masuk'])) ?></small>
                                </td>
                                <td>
                                    <strong><?= e($t['nama']) ?></strong>
                                    <?php if ($t['instansi'] !== ''): ?>
                                        <br><small class="muted"><?= e($t['instansi']) ?></small>
                                    <?php endif; ?>
                                    <?php if ((int) $t['jumlah_orang'] > 1): ?>
                                        <br><small class="muted"><?= (int) $t['jumlah_orang'] ?> orang</small>
                                    <?php endif; ?>
                                </td>
                                <td><?= $t['keperluan'] !== '' ? e($t['keperluan']) : '<span class="muted">&mdash;</span>' ?></td>
                                <td>
                                    <?= $t['telepon'] !== '' ? e($t['telepon']) : '<span class="muted">&mdash;</span>' ?>
                                    <br><small class="muted">Kode <?= e($t['kode']) ?></small>
                                </td>
                                <td>
                                    <span class="chip <?= $masihDiDalam ? 'chip-in' : 'chip-out' ?>">
                                        <?= $masihDiDalam ? 'Di dalam' : 'Keluar ' . e(jam($t['waktu_keluar'])) ?>
                                    </span>
                                </td>
                                <td class="td-aksi">
                                    <?php if ($masihDiDalam): ?>
                                        <form method="post" action="admin.php" class="inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="aksi" value="keluar">
                                            <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                                            <button type="submit" class="btn btn-small">Check-out</button>
                                        </form>
                                    <?php endif; ?>
                                    <a class="btn btn-small btn-ghost" href="admin.php?aksi=edit&amp;id=<?= (int) $t['id'] ?>#form-tamu">Edit</a>
                                    <form method="post" action="admin.php" class="inline"
                                          onsubmit="return confirm('Hapus data tamu <?= e(addslashes($t['nama'])) ?> secara permanen?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="aksi" value="hapus">
                                        <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                                        <button type="submit" class="btn btn-small btn-danger">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>

<footer class="footer">
    <div class="wrap">
        <p><?= e($cfg['nama_aplikasi']) ?> &middot; Panel admin</p>
        <p class="muted">Masuk sebagai <?= e($_SESSION['admin']) ?></p>
    </div>
</footer>
<script src="assets/tema.js"></script>
</body>
</html>
