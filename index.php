<?php
$judul_halaman  = "Beranda";
$kelas_body     = "page-index";
$halaman_aktif  = "index.php";
$tampilkan_cari = true;

// Konten dinamis hero
$judul_hero    = "Selamat Datang di Museum Penataran";
$subjudul_hero = "Menjelajahi Jejak Sejarah dan Kejayaan Masa Lalu Nusantara";

include "layout/header.php";
?>

    <!-- Hero Section -->
    <section class="hero-section">
      <div class="hero-content">
        <h1><?= $judul_hero ?></h1>
        <p><?= $subjudul_hero ?></p>
        <a href="koleksi.php" class="btn-primary">Lihat Koleksi</a>
      </div>
    </section>

<?php include "layout/footer.php"; ?>
