<?php
/*
 * layout/fungsi_admin.php - fungsi khusus fitur admin (tidak mencetak HTML).
 * Dimuat otomatis oleh layout/header.php (BAGIAN 1), jadi semua halaman
 * bisa memakai adalah_admin() untuk menentukan apa yang tampil di layar.
 */
define("ROOT_DIR", dirname(__DIR__));
define("FOLDER_UPLOAD", "picture/koleksi/"); // relatif terhadap folder proyek
define("UPLOAD_MAKS", 2 * 1024 * 1024);       // 2 MB

/* ------------------------------------------------------------------
 * Hak akses
 * ------------------------------------------------------------------ */

/*
 * true hanya jika yang login adalah admin. Peran dibaca dari database
 * pada setiap request (lewat pengguna_login), jadi jika sebuah akun
 * diturunkan menjadi user, opsi admin langsung hilang dari layarnya.
 */
function adalah_admin(): bool
{
    $p = pengguna_login();
    return $p !== null && ($p["peran"] ?? "") === "admin";
}

/*
 * Penjaga halaman khusus admin (sisi server, tidak cukup hanya menyembunyikan tombol).
 * Belum login -> ke halaman login. User biasa -> kembali ke beranda.
 */
function wajib_admin(string $tujuan): array
{
    $p = pengguna_login();
    if ($p === null) {
        $_SESSION["tujuan_setelah_login"] = $tujuan;
        set_pesan("error", "Silakan masuk sebagai admin terlebih dahulu.");
        redirect("login.php");
    }
    if (($p["peran"] ?? "") !== "admin") {
        set_pesan("error", "Halaman tersebut hanya dapat diakses oleh admin.");
        redirect("index.php");
    }
    return $p;
}

/* ------------------------------------------------------------------
 * Perlindungan CSRF untuk semua formulir admin
 * ------------------------------------------------------------------ */

function csrf_token(): string
{
    if (empty($_SESSION["csrf"])) {
        $_SESSION["csrf"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf"];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '" />';
}

/* Pastikan request berupa POST dengan token yang benar; jika tidak, kembali ke $kembali */
function wajib_post(string $kembali): void
{
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        redirect($kembali);
    }
    // Unggahan lebih besar dari post_max_size membuat $_POST kosong sama sekali
    if (empty($_POST) && empty($_FILES) && (int) ($_SERVER["CONTENT_LENGTH"] ?? 0) > 0) {
        set_pesan("error", "Ukuran data yang dikirim melebihi batas server. Gunakan gambar yang lebih kecil.");
        redirect($kembali);
    }
    $token = $_POST["csrf"] ?? "";
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        set_pesan("error", "Formulir sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.");
        redirect($kembali);
    }
}

/* ------------------------------------------------------------------
 * Gambar koleksi (URL luar atau file yang diunggah ke picture/koleksi/)
 * ------------------------------------------------------------------ */

/* Hanya path hasil unggahan aplikasi ini yang boleh dihapus dari disk */
function gambar_lokal_valid(string $gambar): bool
{
    return (bool) preg_match('#^picture/koleksi/[a-f0-9]{16}\.(jpg|png|webp|gif)$#', $gambar);
}

function hapus_gambar_lokal(string $gambar): void
{
    if (gambar_lokal_valid($gambar)) {
        $file = ROOT_DIR . "/" . $gambar;
        if (is_file($file)) {
            @unlink($file);
        }
    }
}

/*
 * Simpan gambar yang diunggah. Mengembalikan path relatif (mis. picture/koleksi/ab12....jpg)
 * atau null dengan pesan di $galat.
 */
function simpan_unggahan(array $file, string &$galat): ?string
{
    $kode = $file["error"] ?? UPLOAD_ERR_NO_FILE;
    if ($kode !== UPLOAD_ERR_OK) {
        $galat = in_array($kode, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
            ? "Ukuran gambar melebihi batas (maksimal 2 MB)."
            : "Gambar gagal diunggah. Silakan coba lagi.";
        return null;
    }
    if ($file["size"] > UPLOAD_MAKS) {
        $galat = "Ukuran gambar melebihi batas (maksimal 2 MB).";
        return null;
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file["tmp_name"]);
    $ekstensi = [
        "image/jpeg" => "jpg",
        "image/png"  => "png",
        "image/webp" => "webp",
        "image/gif"  => "gif",
    ][$mime] ?? null;
    if ($ekstensi === null || @getimagesize($file["tmp_name"]) === false) {
        $galat = "File harus berupa gambar JPG, PNG, WEBP, atau GIF.";
        return null;
    }

    $folder = ROOT_DIR . "/" . FOLDER_UPLOAD;
    if (!is_dir($folder) && !mkdir($folder, 0755, true)) {
        $galat = "Folder " . FOLDER_UPLOAD . " tidak dapat dibuat. Periksa izin folder.";
        return null;
    }

    $nama = bin2hex(random_bytes(8)) . "." . $ekstensi;
    if (!move_uploaded_file($file["tmp_name"], $folder . $nama)) {
        $galat = "Gambar tidak dapat disimpan. Periksa izin folder " . FOLDER_UPLOAD . ".";
        return null;
    }
    return FOLDER_UPLOAD . $nama;
}

/* ------------------------------------------------------------------
 * Bantuan data
 * ------------------------------------------------------------------ */

/* Kategori koleksi yang sudah ada (saran isian pada formulir koleksi) */
function daftar_kategori_koleksi(): array
{
    return db()->query("SELECT DISTINCT kategori FROM koleksi ORDER BY kategori")->fetchAll(PDO::FETCH_COLUMN);
}

function tanggal_pendek(string $waktu): string
{
    $t = strtotime($waktu);
    return $t ? date("d/m/Y", $t) : "-";
}
