<?php
$tanpa_tampilan = true;
require __DIR__ . "/layout/header.php";

// Hanya menerima POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    redirect("daftar.php");
}

// 1. Ambil & bersihkan input
$nama     = trim($_POST["nama"] ?? "");
$email    = strtolower(trim($_POST["email"] ?? ""));
$password = $_POST["password"] ?? "";
$kategori = $_POST["kategori"] ?? "";
$jk       = $_POST["jk"] ?? "";
$minat    = $_POST["minat"] ?? [];
if (!is_array($minat)) {
    $minat = [];
}
$minat = array_values(array_intersect($minat, MINAT_VALID));

// Simpan input lama untuk mengisi ulang form jika gagal
$_SESSION["old"] = ["nama" => $nama, "email" => $email, "kategori" => $kategori];

// 2. Validasi
$galat = "";
if ($nama === "") {
    $galat = "Nama lengkap wajib diisi.";
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $galat = "Format email tidak valid.";
} elseif (strlen($password) < 6) {
    $galat = "Kata sandi minimal 6 karakter.";
} elseif (!in_array($kategori, KATEGORI_VALID, true)) {
    $galat = "Pilih kategori anggota yang valid.";
} elseif (!in_array($jk, JK_VALID, true)) {
    $galat = "Pilih jenis kelamin.";
}

if ($galat !== "") {
    set_pesan("error", $galat);
    redirect("daftar.php");
}

// 3. Simpan akun (kata sandi di-hash, tidak disimpan polos)
$hasil = tambah_pengguna([
    "nama"          => $nama,
    "email"         => $email,
    "password_hash" => password_hash($password, PASSWORD_DEFAULT),
    "kategori"      => $kategori,
    "jk"            => $jk,
    "minat"         => $minat,
    "dibuat"        => date("Y-m-d H:i:s"),
]);

if ($hasil === "duplikat") {
    set_pesan("error", "Email sudah terdaftar. Silakan masuk.");
    redirect("daftar.php");
}
if ($hasil === "gagal") {
    set_pesan("error", "Gagal menyimpan data ke database. Pastikan MySQL menyala.");
    redirect("daftar.php");
}

// 4. Berhasil -> ke halaman login
unset($_SESSION["old"]);
set_pesan("sukses", "Pendaftaran berhasil! Silakan masuk dengan akun Anda.");
redirect("login.php");
