<?php
$judul_halaman  = "Tentang Kami";
$kelas_body     = "page-tentang";
$halaman_aktif  = "tentang.php";
$tampilkan_cari = true;

// Data konten (array) agar teks mudah dikelola
$bagian = [
    [
        "judul" => "Sejarah Kami",
        "isi"   => "Museum Penataran didirikan untuk melestarikan dan mengedukasi masyarakat mengenai peninggalan bersejarah dari kompleks Candi Penataran di Jawa Timur. Kami berkomitmen untuk menjaga warisan budaya bangsa.",
    ],
    [
        "judul" => "Visi & Misi",
        "isi"   => "Menjadi pusat informasi sejarah terbaik mengenai Kerajaan Kadiri dan Majapahit, serta menyediakan fasilitas edukatif interaktif bagi para pelajar dan peneliti.",
    ],
];

include "layout/header.php";
?>

    <main class="about-section">
      <h1 class="main-title">Tentang Museum Penataran</h1>

      <div class="about-container">
        <div class="about-image">
          <img
            src="picture/Tentang_Museum_Penataran.jpg"
            alt="Bangunan Museum Penataran"
          />
        </div>
        <div class="about-text">
          <?php foreach ($bagian as $b): ?>
            <h2><?= $b["judul"] ?></h2>
            <p><?= $b["isi"] ?></p>
          <?php endforeach; ?>
        </div>
      </div>
    </main>

<?php include "layout/footer.php"; ?>
