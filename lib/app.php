<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

function config(): array
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = require dirname(__DIR__) . '/config.php';
    }
    return $cfg;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $path = config()['database'];
    $dir = dirname($path);
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $pdo = new PDO('sqlite:' . $path);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA journal_mode = WAL');

    $pdo->exec("CREATE TABLE IF NOT EXISTS tamu (
        id           INTEGER PRIMARY KEY AUTOINCREMENT,
        kode         TEXT NOT NULL UNIQUE,
        nama         TEXT NOT NULL,
        instansi     TEXT NOT NULL DEFAULT '',
        telepon      TEXT NOT NULL DEFAULT '',
        keperluan    TEXT NOT NULL DEFAULT '',
        jumlah_orang INTEGER NOT NULL DEFAULT 1,
        waktu_masuk  TEXT NOT NULL,
        waktu_keluar TEXT
    )");
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_tamu_masuk ON tamu (waktu_masuk)');

    return $pdo;
}

function mulai_session(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** Terapkan tema sebelum halaman digambar agar tidak berkedip. */
function tema_awal(): string
{
    return '<script>(function () {
        try {
            var t = localStorage.getItem("buku-tamu-tema");
            if (t !== "gelap" && t !== "terang") {
                t = window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)").matches ? "gelap" : "terang";
            }
            document.documentElement.setAttribute("data-tema", t);
        } catch (e) {}
    })();</script>';
}

/** Tombol pengalih mode gelap / terang. */
function tombol_tema(string $kelas = ''): string
{
    $kelas = trim('tema-toggle ' . $kelas);

    return '<button type="button" class="' . e($kelas) . '" data-tema-toggle aria-label="Ganti mode tampilan" title="Ganti mode tampilan">'
        . '<svg class="ikon ikon-bulan" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8Z"/></svg>'
        . '<svg class="ikon ikon-matahari" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>'
        . '</button>';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    return isset($_POST['csrf'], $_SESSION['csrf'])
        && is_string($_POST['csrf'])
        && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

function flash(string $tipe, string $pesan): void
{
    $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan];
}

function ambil_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function admin_masuk(): bool
{
    return !empty($_SESSION['admin']);
}

function buat_kode(): string
{
    $alfabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    do {
        $kode = '';
        for ($i = 0; $i < 6; $i++) {
            $kode .= $alfabet[random_int(0, strlen($alfabet) - 1)];
        }
        $stmt = db()->prepare('SELECT 1 FROM tamu WHERE kode = ?');
        $stmt->execute([$kode]);
    } while ($stmt->fetchColumn());

    return $kode;
}

function jam(?string $datetime): string
{
    return $datetime ? substr($datetime, 11, 5) : '-';
}

function tanggal_indo(string $ymd): string
{
    $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];
    $ts = strtotime($ymd);
    if ($ts === false) {
        return $ymd;
    }
    return $hari[(int) date('w', $ts)] . ', ' . date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}

function tanggal_pendek(?string $datetime): string
{
    return $datetime ? date('d/m/Y', strtotime($datetime)) : '-';
}

/** Ambil semua tamu yang tercatat hari ini atau masih berada di dalam. */
function tamu_hari_ini(): array
{
    $stmt = db()->prepare(
        'SELECT * FROM tamu
         WHERE substr(waktu_masuk, 1, 10) = :hari OR waktu_keluar IS NULL
         ORDER BY waktu_masuk ASC, id ASC'
    );
    $stmt->execute([':hari' => date('Y-m-d')]);
    return $stmt->fetchAll();
}
