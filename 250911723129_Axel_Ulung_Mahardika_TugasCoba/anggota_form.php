<?php
// Halaman khusus admin: tambah anggota baru / ubah anggota (anggota_form.php?id=...)
$tanpa_tampilan = true;
require __DIR__ . "/layout/header.php";

$id        = (int) ($_GET["id"] ?? 0);
$mode_ubah = $id > 0;
$admin_login = wajib_admin("anggota_form.php" . ($mode_ubah ? "?id=" . $id : ""));

$data = [
    "nama" => "", "email" => "", "kategori" => "", "jk" => "",
    "minat" => "", "peran" => "user",
];

if ($mode_ubah) {
    $stmt = db()->prepare("SELECT id, nama, email, kategori, jk, minat, peran FROM pengguna WHERE id = ?");
    $stmt->execute([$id]);
    $baris = $stmt->fetch();
    if (!$baris) {
        set_pesan("error", "Akun tidak ditemukan. Mungkin sudah dihapus.");
        redirect("anggota.php");
    }
    $data = array_merge($data, $baris);
}

// Isi ulang formulir jika penyimpanan sebelumnya gagal validasi (hanya untuk akun yang sama)
$old = $_SESSION["old_anggota"] ?? null;
unset($_SESSION["old_anggota"]);
if (is_array($old) && (int) ($old["_id"] ?? -1) !== $id) {
    $old = null;
}
if (is_array($old)) {
    unset($old["_id"]);
    $data = array_merge($data, $old);
}

$diri_sendiri  = $mode_ubah && $id === (int) $admin_login["id"];
$minat_dipilih = array_filter(explode(",", (string) $data["minat"]));

$kategori = [
    "mahasiswa" => "Mahasiswa / Pelajar",
    "peneliti"  => "Peneliti / Dosen",
    "umum"      => "Masyarakat Umum",
];
$jenis_kelamin = ["L" => "Laki-laki", "P" => "Perempuan"];
$minat = [
    "naskah" => "Naskah Kuno",
    "foto"   => "Foto Sejarah",
    "peta"   => "Peta & Arsip Daerah",
];

$tanpa_tampilan = false;
$judul_halaman  = $mode_ubah ? "Ubah Anggota" : "Tambah Anggota";
$kelas_body     = "page-admin";
$halaman_aktif  = "anggota.php";
$tampilkan_cari = false;
include "layout/header.php";
?>

    <main class="container container-form">
      <h1 class="page-title"><?= e($judul_halaman) ?></h1>
      <p class="page-subtitle">
        <?= $mode_ubah ? "Perbarui data akun. Kosongkan kata sandi jika tidak ingin menggantinya." : "Buat akun baru untuk pengunjung atau admin." ?>
      </p>

      <div class="auth-card">
        <form action="proses_anggota.php" method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="aksi" value="simpan" />
          <input type="hidden" name="id" value="<?= $id ?>" />

          <div class="form-group">
            <label for="nama">Nama Lengkap:</label>
            <input type="text" id="nama" name="nama" required maxlength="100" value="<?= e($data["nama"]) ?>" />
          </div>

          <div class="form-group">
            <label for="email">Alamat Email:</label>
            <input type="email" id="email" name="email" required maxlength="150" autocomplete="off" value="<?= e($data["email"]) ?>" />
          </div>

          <div class="form-group">
            <label for="password"><?= $mode_ubah ? "Kata Sandi Baru:" : "Kata Sandi (minimal 6 karakter):" ?></label>
            <input
              type="password"
              id="password"
              name="password"
              minlength="6"
              autocomplete="new-password"
              <?= $mode_ubah ? "" : "required" ?>
            />
            <?php if ($mode_ubah): ?>
              <p class="petunjuk">Isi hanya jika ingin mengganti kata sandi (minimal 6 karakter).</p>
            <?php endif; ?>
          </div>

          <div class="form-baris">
            <div class="form-group">
              <label for="kategori">Kategori Anggota:</label>
              <select id="kategori" name="kategori" required>
                <option value="">-- Pilih Kategori --</option>
                <?php foreach ($kategori as $nilai => $label): ?>
                  <option value="<?= $nilai ?>"<?= $data["kategori"] === $nilai ? " selected" : "" ?>><?= $label ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-group">
              <label for="peran">Peran:</label>
              <select id="peran" name="peran" <?= $diri_sendiri ? "disabled" : "" ?>>
                <option value="user"<?= $data["peran"] === "user" ? " selected" : "" ?>>User (pengunjung)</option>
                <option value="admin"<?= $data["peran"] === "admin" ? " selected" : "" ?>>Admin</option>
              </select>
              <?php if ($diri_sendiri): ?>
                <p class="petunjuk">Peran akun yang sedang Anda pakai tidak dapat diubah.</p>
              <?php endif; ?>
            </div>
          </div>

          <div class="form-group">
            <label>Jenis Kelamin:</label>
            <div class="radio-group">
              <?php $pertama = true; foreach ($jenis_kelamin as $nilai => $label): ?>
                <label class="radio-label">
                  <input type="radio" name="jk" value="<?= $nilai ?>"<?= $data["jk"] === $nilai ? " checked" : "" ?><?= $pertama ? " required" : "" ?> />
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
                  <input type="checkbox" name="minat[]" value="<?= $nilai ?>"<?= in_array($nilai, $minat_dipilih, true) ? " checked" : "" ?> />
                  <?= e($label) ?>
                </label>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="form-aksi">
            <button type="submit" class="btn-submit">
              <?= $mode_ubah ? "Simpan Perubahan" : "Simpan Anggota" ?>
            </button>
            <a href="anggota.php" class="btn-batal">Batal</a>
          </div>
        </form>
      </div>
    </main>

<?php include "layout/footer.php"; ?>
