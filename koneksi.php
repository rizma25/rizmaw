<?php

date_default_timezone_set('Asia/Jakarta');

$db_host = 'localhost'; 
$db_user = 'root';      
$db_pass = '';          
$db_name = 'stokku'; 

$koneksi = mysqli_connect($db_host, $db_user, $db_pass, $db_name);

if (!$koneksi) {
    die("Koneksi ke database gagal: " . mysqli_connect_error());
}

mysqli_query($koneksi, "SET time_zone = '+07:00'");

mysqli_set_charset($koneksi, "utf8mb4");

?>