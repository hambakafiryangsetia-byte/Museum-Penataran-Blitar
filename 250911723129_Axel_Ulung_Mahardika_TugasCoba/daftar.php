<?php
$tanpa_tampilan = true; // muat fungsi saja dulu
require __DIR__ . "/layout/header.php";

if (pengguna_login()) {
    redirect("index.php");
}

$judul_halaman  = "Pendaftaran";
$kelas_body     = "page-auth";
$halaman_aktif  = "";
$tampilkan_cari = false;

$pesan = ambil_pesan();
$old   = $_SESSION["old"] ?? [];  // isi ulang form jika pendaftaran gagal
unset($_SESSION["old"]);

// Data pilihan form (array) -> dirender dengan foreach
$kategori = [
    "mahasiswa" => "Mahasiswa / Pelajar",
    "peneliti"  => "Peneliti / Dosen",
    "umum"      => "Masyarakat Umum",
];
$jenis_kelamin = [
    "L" => "Laki-laki",
    "P" => "Perempuan",
];
$minat = [
    "naskah" => "Naskah Kuno",
    "foto"   => "Foto Sejarah",
    "peta"   => "Peta & Arsip Daerah",
];

$tanpa_tampilan = false; // sekarang tampilkan header lengkap
include "layout/header.php";
?>

    <!-- Konten Utama (Form Pendaftaran) -->
    <main class="container">
      <div class="auth-card">
        <h2 class="auth-title">Formulir Pendaftaran Anggota</h2>
        <p class="auth-subtitle">
          Isi data di bawah ini untuk membuat akun baru.
        </p>

        <?php if ($pesan): ?>
          <div class="alert alert-<?= e($pesan['tipe']) ?>"><?= e($pesan['teks']) ?></div>
        <?php endif; ?>

        <form action="proses_daftar.php" method="POST">
          <div class="form-group">
            <label for="nama">Nama Lengkap (Sesuai KTP/KTM):</label>
            <input
              type="text"
              id="nama"
              name="nama"
              required
              placeholder="Masukkan nama lengkap"
              value="<?= e($old['nama'] ?? '') ?>"
            />
          </div>

          <div class="form-group">
            <label for="email">Alamat Email Aktif:</label>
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
            <label for="password">Kata Sandi Baru (minimal 6 karakter):</label>
            <input
              type="password"
              id="password"
              name="password"
              required
              minlength="6"
              placeholder="Masukkan kata sandi baru"
            />
          </div>

          <div class="form-group">
            <label for="kategori">Kategori Anggota:</label>
            <select id="kategori" name="kategori" required>
              <option value="">-- Pilih Kategori --</option>
              <?php foreach ($kategori as $nilai => $label): ?>
                <option value="<?= $nilai ?>"<?= ($old['kategori'] ?? '') === $nilai ? ' selected' : '' ?>><?= $label ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label>Jenis Kelamin:</label>
            <div class="radio-group">
              <?php $pertama = true; foreach ($jenis_kelamin as $nilai => $label): ?>
                <label class="radio-label">
                  <input type="radio" id="jk_<?= strtolower($nilai) ?>" name="jk" value="<?= $nilai ?>"<?= $pertama ? ' required' : '' ?> />
                  <?= $label ?>
                </label>
                <?php $pertama = false; ?>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="form-group">
            <label>Minat Koleksi Digital:</label>
            <div class="checkbox-group">
              <?php foreach ($minat as $nilai => $label): ?>
                <label class="checkbox-label">
                  <input type="checkbox" id="minat_<?= $nilai ?>" name="minat[]" value="<?= $nilai ?>" />
                  <?= $label ?>
                </label>
              <?php endforeach; ?>
            </div>
          </div>

          <button type="submit" class="btn-submit">
            Daftarkan Anggota Baru
          </button>
        </form>

        <div class="auth-footer">
          <p>Sudah memiliki akun? <a href="login.php">Masuk di sini</a></p>
        </div>
      </div>
    </main>

<?php include "layout/footer.php"; ?>
