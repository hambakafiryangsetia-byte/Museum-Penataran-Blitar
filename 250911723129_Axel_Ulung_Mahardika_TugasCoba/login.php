<?php
$tanpa_tampilan = true; // muat fungsi saja dulu
require __DIR__ . "/layout/header.php";

// Sudah login? Tidak perlu membuka halaman login lagi
if (pengguna_login()) {
    redirect("index.php");
}

$judul_halaman  = "Login";
$kelas_body     = "page-auth";
$halaman_aktif  = "login.php";
$tampilkan_cari = false;

$pesan = ambil_pesan();           // pesan sukses/galat (sekali tampil)
$old   = $_SESSION["old"] ?? [];  // isi ulang email jika login gagal
unset($_SESSION["old"]);

$tanpa_tampilan = false; // sekarang tampilkan header lengkap
include "layout/header.php";
?>

    <!-- Konten Utama (Form Login) -->
    <main class="container">
      <div class="auth-card">
        <h2 class="auth-title">Masuk ke Akun Anda</h2>
        <p class="auth-subtitle">
          Silakan masuk menggunakan email dan kata sandi yang telah terdaftar.
        </p>

        <?php if ($pesan): ?>
          <div class="alert alert-<?= e($pesan['tipe']) ?>"><?= e($pesan['teks']) ?></div>
        <?php endif; ?>

        <form action="proses_login.php" method="POST">
          <div class="form-group">
            <label for="email">Alamat Email:</label>
            <input
              type="email"
              id="email"
              name="email"
              required
              placeholder="contoh@domain.com"
              value="<?= e($old['email'] ?? '') ?>"
            />
          </div>

          <div class="form-group">
            <label for="password">Kata Sandi:</label>
            <input
              type="password"
              id="password"
              name="password"
              required
              placeholder="Masukkan kata sandi"
            />
          </div>

          <button type="submit" class="btn-submit">Masuk</button>
        </form>

        <div class="auth-footer">
          <p>Belum memiliki akun? <a href="daftar.php">Daftar di sini</a></p>
        </div>
      </div>
    </main>

<?php include "layout/footer.php"; ?>
