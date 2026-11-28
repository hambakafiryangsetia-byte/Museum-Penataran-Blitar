<?php
/*
 * ====================================================================
 * BAGIAN 1 - LOGIKA APLIKASI (tidak mencetak HTML)
 * Session, konstanta, dan fungsi bantu. Dimuat hanya sekali.
 * File proses (proses_login.php dll.) memuat bagian ini saja dengan:
 *     $tanpa_tampilan = true;
 *     require __DIR__ . "/layout/header.php";
 * ====================================================================
 */
if (!defined("APP_SIAP")) {
    define("APP_SIAP", true);

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    require_once dirname(__DIR__) . "/koneksi.php"; // fungsi db() -> PDO MySQL

    // Pilihan yang valid (dipakai form dan validasi server)
    define("KATEGORI_VALID", ["mahasiswa", "peneliti", "umum"]);
    define("JK_VALID", ["L", "P"]);
    define("MINAT_VALID", ["naskah", "foto", "peta"]);
    define("PERAN_VALID", ["user", "admin"]);

    // Escape output agar aman dari XSS
    function e($teks): string
    {
        return htmlspecialchars((string) $teks, ENT_QUOTES, "UTF-8");
    }

    function redirect(string $url): void
    {
        header("Location: " . $url);
        exit;
    }

    /*
     * Data pengguna yang sedang login (null jika belum login).
     * Selalu dicek ke database: jika akun dihapus/diubah di phpMyAdmin,
     * sesi otomatis ikut tidak berlaku / datanya ikut diperbarui.
     */
    function pengguna_login(): ?array
    {
        static $cache = false;
        if ($cache !== false) {
            return $cache;
        }
        $sesi = $_SESSION["pengguna"] ?? null;
        if (!$sesi) {
            return $cache = null;
        }
        $stmt = db()->prepare("SELECT id, nama, email, peran FROM pengguna WHERE id = ? AND email = ?");
        $stmt->execute([$sesi["id"], $sesi["email"]]);
        $baris = $stmt->fetch();
        if (!$baris) {
            unset($_SESSION["pengguna"]); // akun sudah tidak ada di database
            return $cache = null;
        }
        return $cache = $_SESSION["pengguna"] = $baris;
    }

    /*
     * Penjaga halaman: jika belum login, simpan tujuan awal lalu arahkan
     * ke halaman login. Setelah login berhasil, pengguna dikembalikan ke sana.
     */
    function wajib_login(string $tujuan): void
    {
        if (pengguna_login() === null) {
            $_SESSION["tujuan_setelah_login"] = $tujuan;
            set_pesan("error", "Silakan masuk terlebih dahulu untuk mengakses koleksi museum.");
            redirect("login.php");
        }
    }

    // Pesan sekali tampil (flash message)
    function set_pesan(string $tipe, string $teks): void
    {
        $_SESSION["pesan"] = ["tipe" => $tipe, "teks" => $teks];
    }

    function ambil_pesan(): ?array
    {
        $pesan = $_SESSION["pesan"] ?? null;
        unset($_SESSION["pesan"]);
        return $pesan;
    }

    function cari_pengguna_by_email(string $email): ?array
    {
        $stmt = db()->prepare("SELECT * FROM pengguna WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    /*
     * Menambah pengguna baru ke tabel pengguna.
     * Mengembalikan: "ok" | "duplikat" | "gagal"
     */
    function tambah_pengguna(array $baru): string
    {
        try {
            $stmt = db()->prepare(
                "INSERT INTO pengguna (nama, email, password_hash, kategori, jk, minat, dibuat)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $baru["nama"],
                $baru["email"],
                $baru["password_hash"],
                $baru["kategori"],
                $baru["jk"],
                implode(",", $baru["minat"]),
                $baru["dibuat"],
            ]);
            return "ok";
        } catch (PDOException $ex) {
            // 23000 = pelanggaran UNIQUE (email sudah terdaftar)
            return $ex->getCode() === "23000" ? "duplikat" : "gagal";
        }
    }

    // Fungsi khusus fitur admin (adalah_admin, wajib_admin, CSRF, unggah gambar)
    require_once __DIR__ . "/fungsi_admin.php";
}

// Jika hanya butuh fungsi (file proses / pengecekan awal), berhenti di sini
if (!empty($tanpa_tampilan)) {
    return;
}

/*
 * ====================================================================
 * BAGIAN 2 - TAMPILAN HEADER (HTML)
 * Variabel yang diatur halaman pemanggil sebelum include:
 *   $judul_halaman   : judul pada tag <title>
 *   $kelas_body      : class pada <body> (page-index, page-tentang, page-koleksi, page-auth)
 *   $halaman_aktif   : nama file menu yang aktif (mis. "index.php")
 *   $tampilkan_cari  : true/false -> tampilkan ikon pencarian
 * ====================================================================
 */
$judul_halaman  = $judul_halaman  ?? "Museum Penataran";
$kelas_body     = $kelas_body     ?? "";
$halaman_aktif  = $halaman_aktif  ?? "";
$tampilkan_cari = $tampilkan_cari ?? true;

$pengguna = pengguna_login(); // null jika belum login
$admin    = adalah_admin();   // true hanya jika yang login adalah admin

// Daftar menu navigasi (diulang dengan foreach)
$menu = [
    "index.php"   => "Beranda",
    "tentang.php" => "Tentang Kami",
    "koleksi.php" => "Koleksi",
];
// Menu & pencarian koleksi hanya muncul untuk admin
if ($admin) {
    $menu["anggota.php"] = "Kelola Anggota";
}
$tampilkan_cari = $tampilkan_cari && $admin;
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= e($judul_halaman) ?> - Museum Penataran</title>
    <link rel="stylesheet" href="style.css" />
    <link
      rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
    />
  </head>
  <body class="<?= e($kelas_body) ?>">
    <header class="navbar">
      <div class="logo-container">
        <img
          src="picture/Logo-Museum.jpg"
          alt="Logo Museum Penataran"
          class="logo-img"
          onerror="this.src = 'https://via.placeholder.com/40'"
        />
        <span class="logo-text">Museum Penataran</span>
      </div>

      <nav class="nav-links">
        <?php foreach ($menu as $url => $label): ?>
          <a href="<?= $url ?>" class="nav-item<?= $url === $halaman_aktif ? ' active' : '' ?>"><?= $label ?></a>
        <?php endforeach; ?>
      </nav>

      <div class="nav-icons">
        <?php if ($tampilkan_cari): ?>
          <details class="search-dropdown"<?= trim($_GET['q'] ?? '') !== '' ? ' open' : '' ?>>
            <summary class="icon" aria-label="Cari">
              <i class="fa-solid fa-magnifying-glass"></i>
            </summary>
            <form class="search-box" action="koleksi.php" method="get">
              <input
                type="text"
                name="q"
                placeholder="Cari koleksi..."
                value="<?= e($_GET['q'] ?? '') ?>"
                aria-label="Cari koleksi"
              />
              <button type="submit" aria-label="Cari">
                <i class="fa-solid fa-magnifying-glass"></i>
              </button>
            </form>
          </details>
        <?php endif; ?>

        <?php if ($pengguna): ?>
          <!-- Sudah login: tampilkan nama di pojok kanan atas -->
          <div class="user-info" title="<?= e($pengguna['email']) ?>">
            <i class="fa-solid fa-circle-user"></i>
            <span><?= e($pengguna['nama']) ?></span>
          </div>
          <?php if ($admin): ?>
            <span class="badge-admin">Admin</span>
          <?php endif; ?>
          <a href="logout.php" class="btn-logout">Keluar</a>
        <?php else: ?>
          <a href="login.php" class="icon" aria-label="Login">
            <i class="fa-solid fa-user"></i>
          </a>
        <?php endif; ?>
      </div>
    </header>

    <?php
    // Pesan sekali tampil (mis. "Koleksi berhasil ditambahkan"). Halaman login/daftar
    // sudah mengambil pesannya sendiri sebelum header ini dimuat, jadi tidak ganda.
    $pesan_header = ambil_pesan();
    if ($pesan_header):
    ?>
      <div class="flash-wrap">
        <div class="alert alert-<?= e($pesan_header['tipe']) ?>" role="<?= $pesan_header['tipe'] === 'error' ? 'alert' : 'status' ?>">
          <?= e($pesan_header['teks']) ?>
        </div>
      </div>
    <?php endif; ?>
