<?php
// Halaman khusus admin: tambah koleksi baru / ubah koleksi (koleksi_form.php?id=...)
$tanpa_tampilan = true;
require __DIR__ . "/layout/header.php";

$id        = (int) ($_GET["id"] ?? 0);
$mode_ubah = $id > 0;
wajib_admin("koleksi_form.php" . ($mode_ubah ? "?id=" . $id : ""));

$data = [
    "nama" => "", "kategori" => "", "era" => "", "era_modal" => "",
    "gambar" => "", "ringkas" => "", "detail" => "",
];

if ($mode_ubah) {
    $stmt = db()->prepare("SELECT * FROM koleksi WHERE id = ?");
    $stmt->execute([$id]);
    $baris = $stmt->fetch();
    if (!$baris) {
        set_pesan("error", "Koleksi tidak ditemukan. Mungkin sudah dihapus.");
        redirect("koleksi.php");
    }
    $data = array_merge($data, $baris);
}

// Isi ulang formulir jika penyimpanan sebelumnya gagal validasi (hanya untuk koleksi yang sama)
$old = $_SESSION["old_koleksi"] ?? null;
unset($_SESSION["old_koleksi"]);
if (is_array($old) && (int) ($old["_id"] ?? -1) !== $id) {
    $old = null;
}
if (is_array($old)) {
    foreach (["nama", "kategori", "era", "era_modal", "ringkas", "detail"] as $f) {
        $data[$f] = $old[$f] ?? $data[$f];
    }
}

// Kolom URL hanya diisi jika gambar saat ini berupa URL luar (bukan file unggahan)
$gambar_saat_ini = $data["gambar"];
$gambar_adalah_url = (bool) preg_match('#^https?://#i', $gambar_saat_ini);
$nilai_url = is_array($old) ? ($old["gambar_url"] ?? "") : ($gambar_adalah_url ? $gambar_saat_ini : "");

$daftar_kategori = daftar_kategori_koleksi();

$tanpa_tampilan = false;
$judul_halaman  = $mode_ubah ? "Ubah Koleksi" : "Tambah Koleksi";
$kelas_body     = "page-admin";
$halaman_aktif  = "koleksi.php";
$tampilkan_cari = false;
include "layout/header.php";
?>

    <main class="container container-form">
      <h1 class="page-title"><?= e($judul_halaman) ?></h1>
      <p class="page-subtitle">
        <?= $mode_ubah ? "Perbarui data koleksi. Perubahan langsung tampil di halaman Koleksi." : "Isi data koleksi baru yang akan tampil di halaman Koleksi." ?>
      </p>

      <div class="auth-card">
        <form action="proses_koleksi.php" method="post" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <input type="hidden" name="aksi" value="simpan" />
          <input type="hidden" name="id" value="<?= $id ?>" />

          <div class="form-group">
            <label for="nama">Nama Koleksi:</label>
            <input type="text" id="nama" name="nama" required maxlength="150" value="<?= e($data["nama"]) ?>" />
          </div>

          <div class="form-baris">
            <div class="form-group">
              <label for="kategori">Kategori:</label>
              <input
                type="text"
                id="kategori"
                name="kategori"
                required
                maxlength="80"
                list="saran-kategori"
                placeholder="Pilih atau ketik kategori baru"
                value="<?= e($data["kategori"]) ?>"
              />
              <datalist id="saran-kategori">
                <?php foreach ($daftar_kategori as $k): ?>
                  <option value="<?= e($k) ?>"></option>
                <?php endforeach; ?>
              </datalist>
            </div>
            <div class="form-group">
              <label for="era">Periode (tampil di kartu):</label>
              <input type="text" id="era" name="era" required maxlength="100" placeholder="mis. Abad ke-12 Masehi" value="<?= e($data["era"]) ?>" />
            </div>
          </div>

          <div class="form-group">
            <label for="era_modal">Periode Lengkap (tampil di jendela detail):</label>
            <input type="text" id="era_modal" name="era_modal" maxlength="150" placeholder="mis. Abad ke-12 Masehi (Kerajaan Kadiri)" value="<?= e($data["era_modal"]) ?>" />
            <p class="petunjuk">Kosongkan untuk memakai isi kolom Periode.</p>
          </div>

          <div class="form-group">
            <label for="ringkas">Ringkasan:</label>
            <textarea id="ringkas" name="ringkas" required rows="3"><?= e($data["ringkas"]) ?></textarea>
            <p class="petunjuk">Satu atau dua kalimat yang tampil di kartu koleksi.</p>
          </div>

          <div class="form-group">
            <label for="detail">Deskripsi Lengkap:</label>
            <textarea id="detail" name="detail" rows="5"><?= e($data["detail"]) ?></textarea>
            <p class="petunjuk">Tampil di jendela detail. Kosongkan untuk memakai ringkasan.</p>
          </div>

          <div class="form-group">
            <label>Gambar:</label>
            <div class="pratinjau-gambar" id="pratinjau" data-awal="<?= e($gambar_saat_ini) ?>">
              <?php if ($gambar_saat_ini !== ""): ?>
                <img src="<?= e($gambar_saat_ini) ?>" alt="Gambar koleksi saat ini" />
              <?php else: ?>
                <div class="belum">Pratinjau gambar akan muncul di sini</div>
              <?php endif; ?>
            </div>

            <label for="gambar_file" class="label-ringan">Unggah gambar (JPG, PNG, WEBP, GIF, maksimal 2 MB):</label>
            <input type="file" id="gambar_file" name="gambar_file" accept="image/jpeg,image/png,image/webp,image/gif" />

            <label for="gambar_url" class="label-ringan">Atau gunakan alamat URL gambar:</label>
            <input type="url" id="gambar_url" name="gambar_url" maxlength="500" placeholder="https://..." value="<?= e($nilai_url) ?>" />
            <p class="petunjuk">
              Jika keduanya diisi, file unggahan yang dipakai.
              <?= $mode_ubah ? "Jika keduanya kosong, gambar saat ini tetap dipakai." : "Salah satu wajib diisi." ?>
            </p>
          </div>

          <div class="form-aksi">
            <button type="submit" class="btn-submit">
              <?= $mode_ubah ? "Simpan Perubahan" : "Simpan Koleksi" ?>
            </button>
            <a href="koleksi.php" class="btn-batal">Batal</a>
          </div>
        </form>
      </div>
    </main>

    <script>
      // Pratinjau gambar langsung saat file dipilih / URL diisi
      (function () {
        var url = document.getElementById("gambar_url");
        var berkas = document.getElementById("gambar_file");
        var kotak = document.getElementById("pratinjau");
        var awal = kotak.getAttribute("data-awal");

        function tampil(src) {
          if (!src) {
            kotak.innerHTML = '<div class="belum">Pratinjau gambar akan muncul di sini</div>';
            return;
          }
          var img = document.createElement("img");
          img.alt = "Pratinjau gambar koleksi";
          img.onerror = function () {
            kotak.innerHTML = '<div class="belum">Gambar tidak dapat dimuat. Periksa kembali alamat URL-nya.</div>';
          };
          img.src = src;
          kotak.innerHTML = "";
          kotak.appendChild(img);
        }

        url.addEventListener("change", function () {
          if (!berkas.files.length) tampil(url.value.trim() || awal);
        });
        berkas.addEventListener("change", function () {
          tampil(berkas.files.length ? URL.createObjectURL(berkas.files[0]) : (url.value.trim() || awal));
        });
      })();
    </script>

<?php include "layout/footer.php"; ?>
