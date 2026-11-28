<?php
// Muat fungsi saja dulu, lalu cek login sebelum ada HTML yang tercetak
$tanpa_tampilan = true;
require __DIR__ . "/layout/header.php";
wajib_login("koleksi.php");

$tanpa_tampilan = false; 
$judul_halaman  = "Koleksi";
$kelas_body     = "page-koleksi";
$halaman_aktif  = "koleksi.php";
$tampilkan_cari = true;

// Fitur khusus admin (tambah, ubah, hapus, cari) hanya aktif jika yang login admin
$admin = adalah_admin();

// Pencarian koleksi: hanya diproses untuk admin, kata kunci dari user biasa diabaikan
$q = $admin ? trim($_GET["q"] ?? "") : "";
if ($q !== "") {
    $like = "%" . addcslashes($q, "%_\\") . "%";
    $stmt = db()->prepare(
        "SELECT * FROM koleksi
         WHERE nama LIKE ? OR kategori LIKE ? OR era LIKE ? OR era_modal LIKE ? OR ringkas LIKE ?
         ORDER BY id"
    );
    $stmt->execute([$like, $like, $like, $like, $like]);
    $koleksi = $stmt->fetchAll();
} else {
    $koleksi = db()->query("SELECT * FROM koleksi ORDER BY id")->fetchAll();
}

include "layout/header.php";
?>

    <main class="container">
      <h1 class="page-title">Koleksi Museum Penataran</h1>
      <p class="page-subtitle">
        Jelajahi artefak bersejarah dan benda cagar budaya peninggalan era
        Kerajaan Kadiri, Singhasari, hingga Majapahit.
      </p>

      <?php if ($admin): ?>
        <!-- Bilah admin: hanya tampil jika yang login admin -->
        <div class="admin-bar">
          <form class="admin-cari" method="get" action="koleksi.php" role="search">
            <input
              type="search"
              name="q"
              value="<?= e($q) ?>"
              placeholder="Cari nama, kategori, atau periode"
              aria-label="Cari koleksi"
            />
            <button type="submit" class="btn-cari">Cari</button>
            <?php if ($q !== ""): ?>
              <a href="koleksi.php" class="btn-reset">Reset</a>
            <?php endif; ?>
          </form>
          <a href="koleksi_form.php" class="btn-tambah">
            <i class="fa-solid fa-plus"></i> Tambah Koleksi
          </a>
        </div>
      <?php endif; ?>

      <?php if ($q !== ""): ?>
        <p class="page-subtitle">
          <?= count($koleksi) ?> hasil untuk &ldquo;<?= e($q) ?>&rdquo; &ndash;
          <a href="koleksi.php" class="link-reset">tampilkan semua koleksi</a>
        </p>
      <?php endif; ?>
      <?php if (!$koleksi): ?>
        <p class="page-subtitle">
          <?= $q !== "" ? "Tidak ada koleksi yang cocok dengan kata kunci tersebut." : "Belum ada koleksi yang tersedia." ?>
        </p>
      <?php endif; ?>
      <div class="collection-grid">
        <?php foreach ($koleksi as $item): ?>
          <div class="card">
            <div class="card-img-wrapper">
              <img src="<?= e($item['gambar']) ?>" alt="<?= e($item['nama']) ?>" />
              <span class="badge"><?= e($item['kategori']) ?></span>
            </div>
            <div class="card-body">
              <h3><?= e($item['nama']) ?></h3>
              <p class="era">
                <i class="far fa-calendar-alt"></i> <?= e($item['era']) ?>
              </p>
              <p class="desc"><?= e($item['ringkas']) ?></p>
              <a href="#modal-<?= (int) $item['id'] ?>" class="btn-detail">Lihat Detail</a>
              <?php if ($admin): ?>
                <div class="card-admin">
                  <a href="koleksi_form.php?id=<?= (int) $item['id'] ?>" class="btn-ubah">
                    <i class="fa-solid fa-pen"></i> Ubah
                  </a>
                  <a href="#hapus-<?= (int) $item['id'] ?>" class="btn-hapus">
                    <i class="fa-solid fa-trash"></i> Hapus
                  </a>
                </div>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </main>

    <?php foreach ($koleksi as $item): ?>
      <div id="modal-<?= (int) $item['id'] ?>" class="modal">
        <div class="modal-content">
          <a href="#" class="close-btn">&times;</a>
          <img src="<?= e($item['gambar']) ?>" alt="<?= e($item['nama']) ?>" />
          <h2><?= e($item['nama']) ?></h2>
          <p class="modal-era"><?= e($item['era_modal']) ?></p>
          <p class="modal-desc"><?= e($item['detail']) ?></p>
        </div>
      </div>

      <?php if ($admin): ?>
        <!-- Konfirmasi hapus (modal murni CSS, hanya dibuat untuk admin) -->
        <div id="hapus-<?= (int) $item['id'] ?>" class="modal">
          <div class="modal-content modal-konfirmasi">
            <a href="#" class="close-btn">&times;</a>
            <h2>Hapus koleksi ini?</h2>
            <p class="modal-desc">
              &ldquo;<?= e($item['nama']) ?>&rdquo; akan dihapus dari situs museum
              dan tidak dapat dikembalikan.
            </p>
            <form method="post" action="proses_koleksi.php" class="form-konfirmasi">
              <?= csrf_field() ?>
              <input type="hidden" name="aksi" value="hapus" />
              <input type="hidden" name="id" value="<?= (int) $item['id'] ?>" />
              <a href="#" class="btn-batal">Batal</a>
              <button type="submit" class="btn-hapus-ya">Ya, hapus</button>
            </form>
          </div>
        </div>
      <?php endif; ?>
    <?php endforeach; ?>

<?php include "layout/footer.php"; ?>
