<?php
session_start();
include '../koneksi.php';

// Cek apakah user adalah admin
if (!isset($_SESSION['username']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard Admin - Pariwisata Indonesia</title>
    <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    
    body {
      background-color: #f5f5f5;
    }
    
    .sidebar {
      width: 250px;
      background-color: #202A44;
      color: white;
      height: 100vh;
      position: fixed;
      padding: 20px 0;
    }
    
    .sidebar-header {
      padding: 20px;
      text-align: center;
      border-bottom: 1px solid #34495e;
    }
    
    .sidebar-header h2 {
      font-size: 20px;
      margin-bottom: 5px;
    }
    
    .sidebar-header p {
      font-size: 14px;
      color: #bdc3c7;
    }
    
    .sidebar-menu {
      padding: 20px 0;
    }
    
    .sidebar-menu ul {
      list-style: none;
    }
    
    .sidebar-menu li {
      margin-bottom: 5px;
    }
    
    .sidebar-menu a {
      display: block;
      padding: 12px 20px;
      color: #ecf0f1;
      text-decoration: none;
      transition: 0.3s;
    }
    
    .sidebar-menu a:hover {
      background-color: #34495e;
      border-left: 4px solid #3498db;
    }
    
    .sidebar-menu .active {
      background-color: #34495e;
      border-left: 4px solid #3498db;
    }
    
    .sidebar-logout {
      position: absolute;
      bottom: 20px;
      width: 100%;
    }
    
    .main-content {
      margin-left: 250px;
      padding: 20px;
    }
    
    .header {
      background-color: white;
      padding: 15px;
      border-radius: 8px;
      box-shadow: 0 2px 5px rgba(0,0,0,0.1);
      margin-bottom: 20px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    
    .header h1 {
      color: #2c3e50;
      font-size: 24px;
    }
    
    .user-info {
      display: flex;
      align-items: center;
      gap: 10px;
    }
    
    .user-info span {
      color: #7f8c8d;
    }
    
    .dashboard-cards {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 20px;
      margin-bottom: 30px;
    }
    
    .card {
      background-color: white;
      padding: 20px;
      border-radius: 8px;
      box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }
    
    .card-icon {
      font-size: 40px;
      margin-bottom: 15px;
      color: #3498db;
    }
    
    .card h3 {
      color: #2c3e50;
      margin-bottom: 5px;
    }
    
    .card p {
      color: #7f8c8d;
      font-size: 14px;
    }
    
    .card-number {
      font-size: 32px;
      font-weight: bold;
      color: #2c3e50;
      margin: 10px 0;
    }
    
    .recent-activity {
      background-color: white;
      padding: 20px;
      border-radius: 8px;
      box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }
    
    .activity-item {
      padding: 15px 0;
      border-bottom: 1px solid #eee;
      display: flex;
      align-items: center;
    }
    
    .activity-item:last-child {
      border-bottom: none;
    }
    
    .activity-icon {
      width: 40px;
      height: 40px;
      background-color: #e8f4fc;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin-right: 15px;
      color: #3498db;
    }
    
    .activity-details h4 {
      color: #2c3e50;
      margin-bottom: 5px;
    }
    
    .activity-details p {
      color: #7f8c8d;
      font-size: 14px;
    }
    
    .btn {
      padding: 8px 15px;
      background-color: #3498db;
      color: white;
      border: none;
      border-radius: 4px;
      cursor: pointer;
      text-decoration: none;
      display: inline-block;
      font-size: 14px;
    }
    
    .btn:hover {
      background-color: #2980b9;
    }
    
    .btn-danger {
      background-color: #e74c3c;
    }
    
    .btn-danger:hover {
      background-color: #c0392b;
    }
    
    .btn-success {
      background-color: #27ae60;
    }
    
    .btn-success:hover {
      background-color: #219653;
    }
  </style>
</head>
<body>
  <!-- Sidebar -->
  <div class="sidebar">
    <div class="sidebar-header">
      <h2>Admin Panel</h2>
      <p>Pariwisata Indonesia</p>
    </div>
    
    <div class="sidebar-menu">
      <ul>
        <li><a href="dashboard.php" class="active">Dashboard</a></li>
        <li><a href="wisata.php">Kelola Wisata</a></li>
        <li><a href="users.php">Kelola Users</a></li>
        <li><a href="kategori.php">Kelola Kategori</a></li>
      </ul>
    </div>
    
    <div class="sidebar-logout">
      <ul>
        <li><a href="../index.php">Lihat Website</a></li>
        <li><a href="../logout.php">Logout</a></li>
      </ul>
    </div>
  </div>
  
  <!-- Main Content -->
  <div class="main-content">
    <div class="header">
      <h1>Dashboard Admin</h1>
      <div class="user-info">
        <span>Selamat datang, <strong><?php echo $_SESSION['username']; ?></strong> (Admin)</span>
      </div>
    </div>
    
    <!-- Stats Cards -->
    <div class="dashboard-cards">
      <?php
      // Hitung jumlah wisata
      $query_wisata = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM wisata");
      $total_wisata = mysqli_fetch_assoc($query_wisata)['total'];
      
      // Hitung jumlah users
      $query_users = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM users");
      $total_users = mysqli_fetch_assoc($query_users)['total'];
      
      // Hitung jumlah favorit
      $query_favorit = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM favorit");
      $total_favorit = mysqli_fetch_assoc($query_favorit)['total'];
      ?>
      
      <div class="card">
        <div class="card-icon">🏞️</div>
        <h3>Total Wisata</h3>
        <div class="card-number"><?php echo $total_wisata; ?></div>
        <p>Destinasi wisata terdaftar</p>
        <a href="wisata.php" class="btn">Kelola</a>
      </div>
      
      <div class="card">
        <div class="card-icon">👥</div>
        <h3>Total Users</h3>
        <div class="card-number"><?php echo $total_users; ?></div>
        <p>Pengguna terdaftar</p>
        <a href="users.php" class="btn">Kelola</a>
      </div>
      
      <div class="card">
        <div class="card-icon">❤️</div>
        <h3>Total Favorit</h3>
        <div class="card-number"><?php echo $total_favorit; ?></div>
        <p>Wisata difavoritkan</p>
      </div>
    </div>
    
    <!-- Recent Activity -->
    <div class="recent-activity">
      <h3 style="margin-bottom: 20px; color: #2c3e50;">Aktivitas Terbaru</h3>
      
      <?php
      // PERBAIKAN: Hapus created_at dari query atau tambahkan kolom ke tabel
      // Opsi 1: Jika tabel wisata tidak punya created_at, gunakan id saja
      $query_activity = mysqli_query($koneksi, "
        SELECT 'wisata' as type, nama_wisata as name, id as identifier FROM wisata 
        ORDER BY id DESC LIMIT 3
      ");
      
      $query_users_activity = mysqli_query($koneksi, "
        SELECT 'user' as type, username as name, id as identifier FROM users 
        ORDER BY id DESC LIMIT 2
      ");
      
      // Gabungkan hasil
      $activities = array();
      
      // Ambil data wisata
      while ($row = mysqli_fetch_assoc($query_activity)) {
        $activities[] = $row;
      }
      
      // Ambil data users
      while ($row = mysqli_fetch_assoc($query_users_activity)) {
        $activities[] = $row;
      }
      
      // Tampilkan aktivitas
      foreach ($activities as $activity):
        $icon = $activity['type'] == 'wisata' ? '🏞️' : '👤';
        $text = $activity['type'] == 'wisata' ? 'Wisata ditambahkan' : 'User terdaftar';
      ?>
      <div class="activity-item">
        <div class="activity-icon"><?php echo $icon; ?></div>
        <div class="activity-details">
          <h4><?php echo $activity['name']; ?></h4>
          <p><?php echo $text; ?></p>
        </div>
      </div>
      <?php endforeach; ?>
      
      <!-- Jika tidak ada aktivitas -->
      <?php if (empty($activities)): ?>
      <div class="activity-item">
        <div class="activity-icon">ℹ️</div>
        <div class="activity-details">
          <h4>Tidak ada aktivitas terbaru</h4>
          <p>Belum ada data yang ditambahkan</p>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>