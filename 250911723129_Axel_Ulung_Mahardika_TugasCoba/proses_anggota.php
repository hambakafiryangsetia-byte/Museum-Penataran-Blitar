<?php
// Proses simpan (tambah/ubah) dan hapus anggota. Hanya untuk admin.
$tanpa_tampilan = true;
require __DIR__ . "/layout/header.php";
$admin_login = wajib_admin("anggota.php");
wajib_post("anggota.php");

$aksi = $_POST["aksi"] ?? "";
$id   = (int) ($_POST["id"] ?? 0);

/* ---------------------------------------------------------------
 * HAPUS akun
 * --------------------------------------------------------------- */
if ($aksi === "hapus") {
    if ($id === (int) $admin_login["id"]) {
        set_pesan("error", "Akun yang sedang Anda pakai tidak dapat dihapus.");
        redirect("anggota.php");
    }

    $stmt = db()->prepare("SELECT nama FROM pengguna WHERE id = ?");
    $stmt->execute([$id]);
    $baris = $stmt->fetch();
    if (!$baris) {
        set_pesan("error", "Akun tidak ditemukan. Mungkin sudah dihapus.");
        redirect("anggota.php");
    }

    db()->prepare("DELETE FROM pengguna WHERE id = ?")->execute([$id]);
    set_pesan("sukses", "Akun \"" . $baris["nama"] . "\" berhasil dihapus.");
    redirect("anggota.php");
}

if ($aksi !== "simpan") {
    redirect("anggota.php");
}

/* ---------------------------------------------------------------
 * TAMBAH / UBAH akun
 * --------------------------------------------------------------- */
$kembali = "anggota_form.php" . ($id > 0 ? "?id=" . $id : "");

$nama     = trim($_POST["nama"] ?? "");
$email    = strtolower(trim($_POST["email"] ?? ""));
$password = $_POST["password"] ?? "";
$kategori = $_POST["kategori"] ?? "";
$jk       = $_POST["jk"] ?? "";
$peran    = $_POST["peran"] ?? "user";
$minat    = $_POST["minat"] ?? [];
if (!is_array($minat)) {
    $minat = [];
}
$minat = array_values(array_intersect($minat, MINAT_VALID));

// Admin tidak boleh mengubah peran akunnya sendiri (mencegah terkunci dari fitur admin)
$diri_sendiri = $id > 0 && $id === (int) $admin_login["id"];
if ($diri_sendiri) {
    $peran = "admin";
}

// Simpan isian agar formulir tidak kosong lagi jika ada galat (kata sandi tidak disimpan)
$_SESSION["old_anggota"] = [
    "_id" => $id, "nama" => $nama, "email" => $email, "kategori" => $kategori, "jk" => $jk,
    "peran" => $peran, "minat" => implode(",", $minat),
];

// Data lama (mode ubah)
$lama = null;
if ($id > 0) {
    $stmt = db()->prepare("SELECT id, email FROM pengguna WHERE id = ?");
    $stmt->execute([$id]);
    $lama = $stmt->fetch();
    if (!$lama) {
        unset($_SESSION["old_anggota"]);
        set_pesan("error", "Akun tidak ditemukan. Mungkin sudah dihapus.");
        redirect("anggota.php");
    }
}

// Validasi
$galat = "";
if ($nama === "") {
    $galat = "Nama lengkap wajib diisi.";
} elseif (mb_strlen($nama) > 100) {
    $galat = "Nama maksimal 100 karakter.";
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
    $galat = "Format email tidak valid.";
} elseif ($lama === null && strlen($password) < 6) {
    $galat = "Kata sandi minimal 6 karakter.";
} elseif ($lama !== null && $password !== "" && strlen($password) < 6) {
    $galat = "Kata sandi baru minimal 6 karakter.";
} elseif (!in_array($kategori, KATEGORI_VALID, true)) {
    $galat = "Pilih kategori anggota yang valid.";
} elseif (!in_array($jk, JK_VALID, true)) {
    $galat = "Pilih jenis kelamin.";
} elseif (!in_array($peran, PERAN_VALID, true)) {
    $galat = "Peran tidak valid.";
}

if ($galat !== "") {
    set_pesan("error", $galat);
    redirect($kembali);
}

try {
    if ($lama === null) {
        db()->prepare(
            "INSERT INTO pengguna (nama, email, password_hash, kategori, jk, minat, peran, dibuat)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        )->execute([
            $nama, $email, password_hash($password, PASSWORD_DEFAULT),
            $kategori, $jk, implode(",", $minat), $peran, date("Y-m-d H:i:s"),
        ]);
        $pesan = "Akun \"$nama\" berhasil ditambahkan.";
    } else {
        $sql = "UPDATE pengguna SET nama = ?, email = ?, kategori = ?, jk = ?, minat = ?, peran = ?";
        $isi = [$nama, $email, $kategori, $jk, implode(",", $minat), $peran];
        if ($password !== "") {
            $sql  .= ", password_hash = ?";
            $isi[] = password_hash($password, PASSWORD_DEFAULT);
        }
        $sql  .= " WHERE id = ?";
        $isi[] = $id;
        db()->prepare($sql)->execute($isi);

        // Sesi dicocokkan dengan id + email: jika admin mengubah emailnya sendiri,
        // perbarui sesi agar tidak otomatis keluar
        if ($diri_sendiri) {
            $_SESSION["pengguna"]["email"] = $email;
            $_SESSION["pengguna"]["nama"]  = $nama;
        }
        $pesan = "Perubahan akun \"$nama\" berhasil disimpan.";
    }
} catch (PDOException $ex) {
    // 23000 = pelanggaran UNIQUE (email sudah dipakai akun lain)
    set_pesan("error", $ex->getCode() === "23000"
        ? "Email tersebut sudah dipakai akun lain."
        : "Gagal menyimpan ke database. Pastikan MySQL menyala.");
    redirect($kembali);
}

unset($_SESSION["old_anggota"]);
set_pesan("sukses", $pesan);
redirect("anggota.php");
