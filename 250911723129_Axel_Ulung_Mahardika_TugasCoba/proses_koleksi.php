<?php
// Proses simpan (tambah/ubah) dan hapus koleksi. Hanya untuk admin.
$tanpa_tampilan = true;
require __DIR__ . "/layout/header.php";
$admin = wajib_admin("koleksi.php");
wajib_post("koleksi.php");

$aksi = $_POST["aksi"] ?? "";
$id   = (int) ($_POST["id"] ?? 0);

/* ---------------------------------------------------------------
 * HAPUS koleksi
 * --------------------------------------------------------------- */
if ($aksi === "hapus") {
    $stmt = db()->prepare("SELECT nama, gambar FROM koleksi WHERE id = ?");
    $stmt->execute([$id]);
    $baris = $stmt->fetch();

    if (!$baris) {
        set_pesan("error", "Koleksi tidak ditemukan. Mungkin sudah dihapus.");
        redirect("koleksi.php");
    }

    db()->prepare("DELETE FROM koleksi WHERE id = ?")->execute([$id]);
    hapus_gambar_lokal($baris["gambar"]); // bersihkan file unggahan (URL luar dilewati)

    set_pesan("sukses", "Koleksi \"" . $baris["nama"] . "\" berhasil dihapus.");
    redirect("koleksi.php");
}

if ($aksi !== "simpan") {
    redirect("koleksi.php");
}

/* ---------------------------------------------------------------
 * TAMBAH / UBAH koleksi
 * --------------------------------------------------------------- */
$kembali = "koleksi_form.php" . ($id > 0 ? "?id=" . $id : "");

$nama       = trim($_POST["nama"] ?? "");
$kategori   = trim($_POST["kategori"] ?? "");
$era        = trim($_POST["era"] ?? "");
$era_modal  = trim($_POST["era_modal"] ?? "");
$ringkas    = trim($_POST["ringkas"] ?? "");
$detail     = trim($_POST["detail"] ?? "");
$gambar_url = trim($_POST["gambar_url"] ?? "");

// Simpan isian agar formulir tidak kosong lagi jika ada galat
$_SESSION["old_koleksi"] = [
    "_id" => $id, "nama" => $nama, "kategori" => $kategori, "era" => $era, "era_modal" => $era_modal,
    "ringkas" => $ringkas, "detail" => $detail, "gambar_url" => $gambar_url,
];

// Data lama (untuk mode ubah)
$lama = null;
if ($id > 0) {
    $stmt = db()->prepare("SELECT * FROM koleksi WHERE id = ?");
    $stmt->execute([$id]);
    $lama = $stmt->fetch();
    if (!$lama) {
        unset($_SESSION["old_koleksi"]);
        set_pesan("error", "Koleksi tidak ditemukan. Mungkin sudah dihapus.");
        redirect("koleksi.php");
    }
}

// Validasi teks
$galat = "";
if ($nama === "") {
    $galat = "Nama koleksi wajib diisi.";
} elseif (mb_strlen($nama) > 150) {
    $galat = "Nama koleksi maksimal 150 karakter.";
} elseif ($kategori === "") {
    $galat = "Kategori wajib diisi.";
} elseif (mb_strlen($kategori) > 80) {
    $galat = "Kategori maksimal 80 karakter.";
} elseif ($era === "") {
    $galat = "Periode wajib diisi.";
} elseif (mb_strlen($era) > 100) {
    $galat = "Periode maksimal 100 karakter.";
} elseif (mb_strlen($era_modal) > 150) {
    $galat = "Periode lengkap maksimal 150 karakter.";
} elseif ($ringkas === "") {
    $galat = "Ringkasan wajib diisi.";
} elseif ($gambar_url !== "" && (
        !filter_var($gambar_url, FILTER_VALIDATE_URL)
        || !preg_match('#^https?://#i', $gambar_url)
        || mb_strlen($gambar_url) > 500)) {
    $galat = "Alamat URL gambar tidak valid. Gunakan alamat yang diawali http:// atau https://.";
}

// Gambar: unggahan diutamakan, lalu URL, lalu gambar lama (mode ubah)
$ada_unggahan = ($_FILES["gambar_file"]["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
if ($galat === "" && !$ada_unggahan && $gambar_url === "" && $lama === null) {
    $galat = "Gambar wajib diisi: unggah file atau isi alamat URL gambar.";
}

$gambar_baru_lokal = null; // file yang baru diunggah (dibersihkan jika penyimpanan DB gagal)
if ($galat === "") {
    if ($ada_unggahan) {
        $gambar_baru_lokal = simpan_unggahan($_FILES["gambar_file"], $galat);
        $gambar = $gambar_baru_lokal;
    } elseif ($gambar_url !== "") {
        $gambar = $gambar_url;
    } else {
        $gambar = $lama["gambar"];
    }
}

if ($galat !== "") {
    set_pesan("error", $galat);
    redirect($kembali);
}

// Nilai bawaan agar tampilan situs tidak kosong
$era_modal = $era_modal !== "" ? $era_modal : $era;
$detail    = $detail !== "" ? $detail : $ringkas;

try {
    if ($lama === null) {
        db()->prepare(
            "INSERT INTO koleksi (nama, kategori, era, era_modal, gambar, ringkas, detail)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        )->execute([$nama, $kategori, $era, $era_modal, $gambar, $ringkas, $detail]);
        $pesan = "Koleksi \"$nama\" berhasil ditambahkan.";
    } else {
        db()->prepare(
            "UPDATE koleksi
             SET nama = ?, kategori = ?, era = ?, era_modal = ?, gambar = ?, ringkas = ?, detail = ?
             WHERE id = ?"
        )->execute([$nama, $kategori, $era, $era_modal, $gambar, $ringkas, $detail, $id]);
        $pesan = "Perubahan koleksi \"$nama\" berhasil disimpan.";

        // Gambar diganti -> hapus file unggahan lama dari disk
        if ($gambar !== $lama["gambar"]) {
            hapus_gambar_lokal($lama["gambar"]);
        }
    }
} catch (PDOException $ex) {
    if ($gambar_baru_lokal !== null) {
        hapus_gambar_lokal($gambar_baru_lokal);
    }
    set_pesan("error", "Gagal menyimpan ke database. Pastikan MySQL menyala dan tabel koleksi tersedia.");
    redirect($kembali);
}

unset($_SESSION["old_koleksi"]);
set_pesan("sukses", $pesan);
redirect("koleksi.php");
