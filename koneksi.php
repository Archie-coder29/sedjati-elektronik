<?php
$host = "sql306.infinityfree.com";
$user = "if0_43478514";
$pass = "Nit3p3ngyou";
$db   = "if0_43478514_sedjati";

$koneksi = new mysqli($host, $user, $pass, $db);
if ($koneksi->connect_error) {
    die("Koneksi database gagal: " . $koneksi->connect_error);
}
$koneksi->set_charset("utf8mb4");