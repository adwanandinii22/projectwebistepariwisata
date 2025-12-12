<?php 
$server = "localhost"; 
$username = "root"; 
$password = ""; 
$database = "wisata_jateng"; 
 
$koneksi = mysqli_connect($server,$username,$password,$database); 
 
// if ($koneksi) { 
//     echo "berhasil terkoneksi"; 
// } else { 
//     echo "gagal terkoneksi"; 
// }