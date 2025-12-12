<?php
// debug.php - untuk troubleshooting redirect
session_start();
echo "<h1>Debug Information</h1>";
echo "<h3>Session Data:</h3>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

echo "<h3>GET Parameters:</h3>";
echo "<pre>";
print_r($_GET);
echo "</pre>";

echo "<h3>POST Parameters:</h3>";
echo "<pre>";
print_r($_POST);
echo "</pre>";

echo "<h3>Cookies:</h3>";
echo "<pre>";
print_r($_COOKIE);
echo "</pre>";

echo '<p><a href="kategori.php">Coba akses kategori.php</a></p>';
echo '<p><a href="index.php">Kembali ke index</a></p>';
?>