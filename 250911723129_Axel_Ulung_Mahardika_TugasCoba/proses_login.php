<?php
$tanpa_tampilan = true;
require __DIR__ . "/layout/header.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    redirect("login.php");
}

$email    = strtolower(trim($_POST["email"] ?? ""));
$password = $_POST["password"] ?? "";

$pengguna = $email !== "" ? cari_pengguna_by_email($email) : null;

// Pesan sengaja disamakan agar tidak membocorkan email mana yang terdaftar
if ($pengguna === null || !password_verify($password, $pengguna["password_hash"])) {
    $_SESSION["old"] = ["email" => $email];
    set_pesan("error", "Email atau kata sandi salah.");
    redirect("login.php");
}

// Berhasil: buat session baru (cegah session fixation) lalu simpan data tampil
session_regenerate_id(true);
unset($_SESSION["old"]);
$_SESSION["pengguna"] = [
    "id"    => $pengguna["id"],
    "nama"  => $pengguna["nama"],
    "email" => $pengguna["email"],
    "peran" => $pengguna["peran"],
];

// Kembali ke halaman yang tadi dituju (mis. koleksi.php), atau beranda
$tujuan = $_SESSION["tujuan_setelah_login"] ?? "index.php";
unset($_SESSION["tujuan_setelah_login"]);
redirect($tujuan);
