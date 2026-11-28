<?php
// Halaman khusus admin: daftar, cari, dan hapus anggota
$tanpa_tampilan = true;
require __DIR__ . "/layout/header.php";
$admin_login = wajib_admin("anggota.php");

$label_kategori = [
    "mahasiswa" => "Mahasiswa / Pelajar",
    "peneliti"  => "Peneliti / Dosen",
    "umum"      => "Masyarakat Umum",
];

// Pencarian nama / email
$q = trim($_GET["q"] ?? "");
$syarat = [];
$param  = [];
if ($q !== "") {
    $like = "%" . addcslashes($q, "%_\\") . "%";
    $syarat[] = "(nama LIKE ? OR email LIKE ?)";
    array_push($param, $like, $like);
}

$stmt = db()->prepare(
    "SELECT id, nama, email, kategori, peran, dibuat FROM pengguna"
    . ($syarat ? " WHERE " . implode(" AND ", $syarat) : "")
    . " ORDER BY peran = 'admin' DESC, id"
);
$stmt->execute($param);
$anggota = $stmt->fetchAll();

$tanpa_tampilan = false;
$judul_halaman  = "Kelola Anggota";
$kelas_body     = "page-admin";
$halaman_aktif  = "anggota.php";
$tampilkan_cari = false;
include "layout/header.php";
?>

    <main class="container">
      <h1 class="page-title">Kelola Anggota</h1>
      <p class="page-subtitle">Tambah, ubah, hapus, dan cari akun pengunjung maupun admin.</p>

      <div class="admin-bar">
        <form class="admin-cari" method="get" action="anggota.php" role="search">
          <input
            type="search"
            name="q"
            value="<?= e($q) ?>"
            placeholder="Cari nama atau email"
            aria-label="Cari anggota"
          />
          <button type="submit" class="btn-cari">Cari</button>
          <?php if ($q !== ""): ?>
            <a href="anggota.php" class="btn-reset">Reset</a>
          <?php endif; ?>
        </form>
        <a href="anggota_form.php" class="btn-tambah">
          <i class="fa-solid fa-user-plus"></i> Tambah Anggota
        </a>
      </div>

      <?php if ($q !== ""): ?>
        <p class="page-subtitle">
          <?= count($anggota) ?> hasil untuk &ldquo;<?= e($q) ?>&rdquo; &ndash;
          <a href="anggota.php" class="link-reset">tampilkan semua akun</a>
        </p>
      <?php endif; ?>

      <?php if (!$anggota): ?>
        <p class="page-subtitle">Tidak ada akun yang cocok dengan kata kunci tersebut.</p>
      <?php else: ?>
        <div class="tabel-bungkus">
          <table class="tabel-data">
            <thead>
              <tr>
                <th>Nama</th>
                <th>Kategori</th>
                <th>Peran</th>
                <th>Terdaftar</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($anggota as $a): ?>
                <?php $diri_sendiri = (int) $a["id"] === (int) $admin_login["id"]; ?>
                <tr>
                  <td>
                    <b><?= e($a["nama"]) ?></b>
                    <?php if ($diri_sendiri): ?><span class="lencana lencana-anda">Anda</span><?php endif; ?>
                    <div class="sub"><?= e($a["email"]) ?></div>
                  </td>
                  <td><?= e($label_kategori[$a["kategori"]] ?? $a["kategori"]) ?></td>
                  <td>
                    <span class="lencana<?= $a["peran"] === "admin" ? " lencana-admin" : "" ?>">
                      <?= $a["peran"] === "admin" ? "Admin" : "User" ?>
                    </span>
                  </td>
                  <td><?= e(tanggal_pendek($a["dibuat"])) ?></td>
                  <td>
                    <div class="aksi-baris">
                      <a href="anggota_form.php?id=<?= (int) $a["id"] ?>" class="btn-ubah">
                        <i class="fa-solid fa-pen"></i> Ubah
                      </a>
                      <?php if ($diri_sendiri): ?>
                        <span class="btn-hapus btn-nonaktif" title="Akun yang sedang dipakai tidak dapat dihapus">
                          <i class="fa-solid fa-trash"></i> Hapus
                        </span>
                      <?php else: ?>
                        <a href="#hapus-<?= (int) $a["id"] ?>" class="btn-hapus">
                          <i class="fa-solid fa-trash"></i> Hapus
                        </a>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </main>

    <?php foreach ($anggota as $a): ?>
      <?php if ((int) $a["id"] !== (int) $admin_login["id"]): ?>
        <!-- Konfirmasi hapus (modal murni CSS) -->
        <div id="hapus-<?= (int) $a["id"] ?>" class="modal">
          <div class="modal-content modal-konfirmasi">
            <a href="#" class="close-btn">&times;</a>
            <h2>Hapus akun ini?</h2>
            <p class="modal-desc">
              Akun &ldquo;<?= e($a["nama"]) ?>&rdquo; tidak akan bisa masuk lagi
              dan datanya tidak dapat dikembalikan.
            </p>
            <form method="post" action="proses_anggota.php" class="form-konfirmasi">
              <?= csrf_field() ?>
              <input type="hidden" name="aksi" value="hapus" />
              <input type="hidden" name="id" value="<?= (int) $a["id"] ?>" />
              <a href="#" class="btn-batal">Batal</a>
              <button type="submit" class="btn-hapus-ya">Ya, hapus</button>
            </form>
          </div>
        </div>
      <?php endif; ?>
    <?php endforeach; ?>

<?php include "layout/footer.php"; ?>
