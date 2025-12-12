<?php
session_start();
include '../koneksi.php';

// Cek apakah user adalah admin
if (!isset($_SESSION['username']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}

// Cek dan buat tabel kategori jika belum ada
$check_table = mysqli_query($koneksi, "SHOW TABLES LIKE 'kategori'");
if (mysqli_num_rows($check_table) == 0) {
    $create_table = "CREATE TABLE kategori (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        nama_kategori VARCHAR(100) NOT NULL UNIQUE,
        deskripsi TEXT,
        icon VARCHAR(50) DEFAULT 'fas fa-tag',
        warna VARCHAR(20) DEFAULT '#3498db',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    mysqli_query($koneksi, $create_table);
    
    // Tambahkan kategori default
    $default_categories = [
        ['Alam', 'Wisata alam seperti gunung, pantai, danau, dll.', 'fas fa-mountain', '#27ae60'],
        ['Budaya', 'Wisata budaya dan tradisi lokal', 'fas fa-landmark', '#8e44ad'],
        ['Sejarah', 'Wisata sejarah dan peninggalan', 'fas fa-monument', '#d35400'],
        ['Religi', 'Wisata religi dan tempat ibadah', 'fas fa-pray', '#3498db'],
        ['Kuliner', 'Wisata kuliner dan makanan khas', 'fas fa-utensils', '#e74c3c'],
        ['Hiburan', 'Tempat hiburan dan rekreasi', 'fas fa-theater-masks', '#f39c12'],
        ['Edukasi', 'Wisata edukasi dan pembelajaran', 'fas fa-graduation-cap', '#16a085'],
        ['Lainnya', 'Kategori lainnya', 'fas fa-tag', '#95a5a6']
    ];
    
    foreach ($default_categories as $category) {
        $nama = mysqli_real_escape_string($koneksi, $category[0]);
        $deskripsi = mysqli_real_escape_string($koneksi, $category[1]);
        $icon = mysqli_real_escape_string($koneksi, $category[2]);
        $warna = mysqli_real_escape_string($koneksi, $category[3]);
        
        mysqli_query($koneksi, "INSERT INTO kategori (nama_kategori, deskripsi, icon, warna) 
                                VALUES ('$nama', '$deskripsi', '$icon', '$warna')");
    }
}

// Handle tambah kategori
if (isset($_POST['tambah_kategori'])) {
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama_kategori']);
    $deskripsi = mysqli_real_escape_string($koneksi, $_POST['deskripsi']);
    $icon = mysqli_real_escape_string($koneksi, $_POST['icon']);
    $warna = mysqli_real_escape_string($koneksi, $_POST['warna']);
    
    // Validasi
    $cek_kategori = mysqli_query($koneksi, "SELECT * FROM kategori WHERE nama_kategori='$nama'");
    if (mysqli_num_rows($cek_kategori) > 0) {
        $_SESSION['error'] = "Kategori '$nama' sudah ada!";
        header("Location: kategori.php");
        exit;
    }
    
    $query = "INSERT INTO kategori (nama_kategori, deskripsi, icon, warna) 
              VALUES ('$nama', '$deskripsi', '$icon', '$warna')";
    
    if (mysqli_query($koneksi, $query)) {
        $_SESSION['success'] = "Kategori berhasil ditambahkan!";
        header("Location: kategori.php");
        exit;
    } else {
        $_SESSION['error'] = "Gagal menambahkan kategori: " . mysqli_error($koneksi);
    }
}

// Handle edit kategori
if (isset($_POST['edit_kategori'])) {
    $id = $_POST['id'];
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama_kategori']);
    $deskripsi = mysqli_real_escape_string($koneksi, $_POST['deskripsi']);
    $icon = mysqli_real_escape_string($koneksi, $_POST['icon']);
    $warna = mysqli_real_escape_string($koneksi, $_POST['warna']);
    
    // Cek apakah nama kategori sudah digunakan oleh kategori lain
    $cek_kategori = mysqli_query($koneksi, "SELECT * FROM kategori WHERE nama_kategori='$nama' AND id != $id");
    if (mysqli_num_rows($cek_kategori) > 0) {
        $_SESSION['error'] = "Nama kategori '$nama' sudah digunakan!";
        header("Location: kategori.php");
        exit;
    }
    
    $query = "UPDATE kategori SET 
              nama_kategori='$nama', 
              deskripsi='$deskripsi', 
              icon='$icon', 
              warna='$warna' 
              WHERE id=$id";
    
    if (mysqli_query($koneksi, $query)) {
        $_SESSION['success'] = "Kategori berhasil diupdate!";
        header("Location: kategori.php");
        exit;
    } else {
        $_SESSION['error'] = "Gagal mengupdate kategori: " . mysqli_error($koneksi);
    }
}

// Handle hapus kategori
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    
    // Cek apakah kategori digunakan oleh wisata
    $cek_wisata = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM wisata WHERE kategori IN (SELECT nama_kategori FROM kategori WHERE id=$id)");
    $data = mysqli_fetch_assoc($cek_wisata);
    
    if ($data['total'] > 0) {
        $_SESSION['error'] = "Kategori tidak dapat dihapus karena masih digunakan oleh " . $data['total'] . " wisata!";
        header("Location: kategori.php");
        exit;
    }
    
    // Hapus kategori
    if (mysqli_query($koneksi, "DELETE FROM kategori WHERE id=$id")) {
        $_SESSION['success'] = "Kategori berhasil dihapus!";
        header("Location: kategori.php");
        exit;
    } else {
        $_SESSION['error'] = "Gagal menghapus kategori: " . mysqli_error($koneksi);
    }
}

// Handle update kategori di wisata (mass update)
if (isset($_POST['update_kategori_wisata'])) {
    $kategori_lama = mysqli_real_escape_string($koneksi, $_POST['kategori_lama']);
    $kategori_baru = mysqli_real_escape_string($koneksi, $_POST['kategori_baru']);
    
    // Update semua wisata yang menggunakan kategori lama
    $query = "UPDATE wisata SET kategori='$kategori_baru' WHERE kategori='$kategori_lama'";
    
    if (mysqli_query($koneksi, $query)) {
        // Hapus kategori lama jika sudah tidak digunakan
        $cek_penggunaan = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM wisata WHERE kategori='$kategori_lama'");
        $data = mysqli_fetch_assoc($cek_penggunaan);
        
        if ($data['total'] == 0) {
            mysqli_query($koneksi, "DELETE FROM kategori WHERE nama_kategori='$kategori_lama'");
        }
        
        $_SESSION['success'] = "Kategori wisata berhasil diperbarui!";
        header("Location: kategori.php");
        exit;
    } else {
        $_SESSION['error'] = "Gagal memperbarui kategori wisata: " . mysqli_error($koneksi);
    }
}

// Ambil semua kategori
$query_kategori = mysqli_query($koneksi, "SELECT * FROM kategori ORDER BY nama_kategori");

// Ambil statistik kategori
$statistik_kategori = [];
$query_statistik = mysqli_query($koneksi, 
    "SELECT k.nama_kategori, COUNT(w.id) as jumlah_wisata, k.warna, k.icon 
     FROM kategori k 
     LEFT JOIN wisata w ON k.nama_kategori = w.kategori 
     GROUP BY k.nama_kategori 
     ORDER BY jumlah_wisata DESC"
);

while ($row = mysqli_fetch_assoc($query_statistik)) {
    $statistik_kategori[] = $row;
}

// Ambil data untuk edit
$kategori_edit = null;
if (isset($_GET['edit'])) {
    $id_edit = $_GET['edit'];
    $result_edit = mysqli_query($koneksi, "SELECT * FROM kategori WHERE id=$id_edit");
    if (mysqli_num_rows($result_edit) > 0) {
        $kategori_edit = mysqli_fetch_assoc($result_edit);
    }
}

// Ambil semua kategori untuk dropdown
$query_all_kategori = mysqli_query($koneksi, "SELECT * FROM kategori ORDER BY nama_kategori");
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kelola Kategori - Admin</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    
    body {
      background-color: #f5f5f5;
      display: flex;
    }
    
    /* Sidebar */
    .sidebar {
      width: 250px;
      background-color: #202A44;
      color: white;
      height: 100vh;
      position: fixed;
      padding-top: 20px;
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
    
    /* Main Content */
    .main-content {
      flex: 1;
      margin-left: 250px;
      padding: 20px;
    }
    
    .header {
      background-color: white;
      padding: 20px;
      border-radius: 8px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
      margin-bottom: 20px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    
    .header h1 {
      color: #2c3e50;
      font-size: 24px;
    }
    
    /* Stats Cards */
    .stats-container {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 20px;
      margin-bottom: 20px;
    }
    
    .stat-card {
      background-color: white;
      padding: 20px;
      border-radius: 8px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
      text-align: center;
    }
    
    .stat-icon {
      font-size: 40px;
      margin-bottom: 10px;
    }
    
    .stat-number {
      font-size: 32px;
      font-weight: bold;
      color: #2c3e50;
      margin-bottom: 5px;
    }
    
    .stat-label {
      color: #7f8c8d;
      font-size: 14px;
    }
    
    /* Chart Container */
    .chart-container {
      background-color: white;
      padding: 20px;
      border-radius: 8px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
      margin-bottom: 20px;
    }
    
    .chart-title {
      margin-bottom: 20px;
      color: #2c3e50;
      font-size: 18px;
      display: flex;
      align-items: center;
      gap: 10px;
    }
    
    /* Buttons */
    .btn {
      padding: 10px 20px;
      border: none;
      border-radius: 5px;
      cursor: pointer;
      font-size: 14px;
      font-weight: 600;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      transition: all 0.3s;
    }
    
    .btn i {
      font-size: 16px;
    }
    
    .btn-primary {
      background-color: #3498db;
      color: white;
    }
    
    .btn-primary:hover {
      background-color: #2980b9;
      transform: translateY(-2px);
    }
    
    .btn-success {
      background-color: #27ae60;
      color: white;
    }
    
    .btn-success:hover {
      background-color: #219653;
      transform: translateY(-2px);
    }
    
    .btn-warning {
      background-color: #f39c12;
      color: white;
    }
    
    .btn-warning:hover {
      background-color: #d68910;
      transform: translateY(-2px);
    }
    
    .btn-danger {
      background-color: #e74c3c;
      color: white;
    }
    
    .btn-danger:hover {
      background-color: #c0392b;
      transform: translateY(-2px);
    }
    
    .btn-info {
      background-color: #17a2b8;
      color: white;
    }
    
    .btn-info:hover {
      background-color: #138496;
      transform: translateY(-2px);
    }
    
    .btn-sm {
      padding: 6px 12px;
      font-size: 12px;
    }
    
    /* Table */
    .table-container {
      background-color: white;
      padding: 20px;
      border-radius: 8px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
      overflow-x: auto;
      margin-bottom: 20px;
    }
    
    table {
      width: 100%;
      border-collapse: collapse;
      min-width: 800px;
    }
    
    th, td {
      padding: 12px 15px;
      text-align: left;
      border-bottom: 1px solid #e0e0e0;
    }
    
    th {
      background-color: #f8f9fa;
      color: #333;
      font-weight: 600;
      position: sticky;
      top: 0;
    }
    
    tr:hover {
      background-color: #f9f9f9;
    }
    
    .action-buttons {
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
    }
    
    /* Category Badge */
    .category-badge {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 6px 12px;
      border-radius: 20px;
      font-size: 14px;
      font-weight: 600;
      color: white;
    }
    
    .category-icon {
      font-size: 16px;
    }
    
    /* Modal */
    .modal {
      display: none;
      position: fixed;
      z-index: 1000;
      left: 0;
      top: 0;
      width: 100%;
      height: 100%;
      background-color: rgba(0,0,0,0.5);
      overflow-y: auto;
      padding: 20px 0;
    }
    
    .modal-content {
      background-color: white;
      margin: 50px auto;
      padding: 30px;
      border-radius: 10px;
      width: 90%;
      max-width: 500px;
      box-shadow: 0 5px 20px rgba(0,0,0,0.2);
    }
    
    .modal-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 25px;
      padding-bottom: 15px;
      border-bottom: 1px solid #eee;
    }
    
    .modal-header h2 {
      color: #2c3e50;
      font-size: 24px;
    }
    
    .close {
      font-size: 28px;
      color: #7f8c8d;
      cursor: pointer;
      transition: color 0.3s;
    }
    
    .close:hover {
      color: #e74c3c;
    }
    
    /* Form */
    .form-group {
      margin-bottom: 20px;
    }
    
    .form-group label {
      display: block;
      margin-bottom: 8px;
      font-weight: 600;
      color: #2c3e50;
    }
    
    .form-group input[type="text"],
    .form-group input[type="color"],
    .form-group select,
    .form-group textarea {
      width: 100%;
      padding: 12px 15px;
      border: 1px solid #ddd;
      border-radius: 5px;
      font-size: 14px;
      transition: border 0.3s;
    }
    
    .form-group input:focus,
    .form-group select:focus,
    .form-group textarea:focus {
      border-color: #3498db;
      outline: none;
      box-shadow: 0 0 0 2px rgba(52, 152, 219, 0.2);
    }
    
    .form-group textarea {
      height: 100px;
      resize: vertical;
    }
    
    .icon-preview {
      font-size: 24px;
      margin-right: 10px;
      vertical-align: middle;
    }
    
    .color-preview {
      display: inline-block;
      width: 20px;
      height: 20px;
      border-radius: 4px;
      margin-right: 10px;
      vertical-align: middle;
      border: 1px solid #ddd;
    }
    
    /* Alert */
    .alert {
      padding: 15px 20px;
      margin-bottom: 20px;
      border-radius: 5px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    
    .alert-success {
      background-color: #d4edda;
      color: #155724;
      border: 1px solid #c3e6cb;
    }
    
    .alert-danger {
      background-color: #f8d7da;
      color: #721c24;
      border: 1px solid #f5c6cb;
    }
    
    .close-alert {
      background: none;
      border: none;
      font-size: 20px;
      cursor: pointer;
      color: inherit;
    }
    
    /* Icons Grid */
    .icons-grid {
      display: grid;
      grid-template-columns: repeat(5, 1fr);
      gap: 10px;
      max-height: 200px;
      overflow-y: auto;
      padding: 10px;
      border: 1px solid #ddd;
      border-radius: 5px;
      margin-top: 10px;
    }
    
    .icon-option {
      padding: 10px;
      text-align: center;
      border-radius: 5px;
      cursor: pointer;
      transition: all 0.3s;
    }
    
    .icon-option:hover {
      background-color: #f0f0f0;
    }
    
    .icon-option.selected {
      background-color: #3498db;
      color: white;
    }
    
    .icon-option i {
      font-size: 20px;
      margin-bottom: 5px;
      display: block;
    }
    
    .icon-option span {
      font-size: 10px;
      display: block;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }
    
    /* Responsive */
    @media (max-width: 768px) {
      .sidebar {
        width: 70px;
      }
      
      .sidebar-header h2,
      .sidebar-header p,
      .sidebar-menu a span {
        display: none;
      }
      
      .sidebar-menu a {
        text-align: center;
        padding: 15px 10px;
      }
      
      .main-content {
        margin-left: 70px;
      }
      
      .action-buttons {
        flex-direction: column;
      }
      
      .btn {
        padding: 8px 12px;
        font-size: 12px;
      }
      
      .stats-container {
        grid-template-columns: 1fr;
      }
      
      .icons-grid {
        grid-template-columns: repeat(3, 1fr);
      }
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
        <li><a href="dashboard.php"><i class="fas fa-home"></i> <span>Dashboard</span></a></li>
        <li><a href="wisata.php"><i class="fas fa-mountain"></i> <span>Kelola Wisata</span></a></li>
        <li><a href="users.php"><i class="fas fa-users"></i> <span>Kelola Users</span></a></li>
        <li><a href="kategori.php" class="active"><i class="fas fa-tags"></i> <span>Kelola Kategori</span></a></li>
      </ul>
    </div>
    
    <div class="sidebar-logout">
      <ul>
        <li><a href="../index.php"><i class="fas fa-globe"></i> <span>Lihat Website</span></a></li>
        <li><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a></li>
      </ul>
    </div>
  </div>
  
  <!-- Main Content -->
  <div class="main-content">
    <div class="header">
      <h1><i class="fas fa-tags"></i> Kelola Kategori</h1>
      <button class="btn btn-primary" onclick="tambahKategori()">
        <i class="fas fa-plus"></i> Tambah Kategori
      </button>
    </div>
    
    <!-- Stats Cards -->
    <div class="stats-container">
      <?php
      $total_kategori = mysqli_num_rows($query_kategori);
      $total_wisata = mysqli_num_rows(mysqli_query($koneksi, "SELECT * FROM wisata"));
      $kategori_terbanyak = !empty($statistik_kategori) ? $statistik_kategori[0]['nama_kategori'] : '-';
      ?>
      
      <div class="stat-card">
        <div class="stat-icon" style="color: #3498db;">
          <i class="fas fa-tags"></i>
        </div>
        <div class="stat-number"><?php echo $total_kategori; ?></div>
        <div class="stat-label">Total Kategori</div>
      </div>
      
      <div class="stat-card">
        <div class="stat-icon" style="color: #27ae60;">
          <i class="fas fa-mountain"></i>
        </div>
        <div class="stat-number"><?php echo $total_wisata; ?></div>
        <div class="stat-label">Total Wisata</div>
      </div>
      
      <div class="stat-card">
        <div class="stat-icon" style="color: #f39c12;">
          <i class="fas fa-chart-bar"></i>
        </div>
        <div class="stat-number"><?php echo $kategori_terbanyak; ?></div>
        <div class="stat-label">Kategori Terpopuler</div>
      </div>
    </div>
    
    <!-- Chart -->
    <div class="chart-container">
      <div class="chart-title">
        <i class="fas fa-chart-pie"></i> Distribusi Wisata per Kategori
      </div>
      <canvas id="kategoriChart" height="100"></canvas>
    </div>
    
    <!-- Update Kategori Massal -->
    <div class="table-container">
      <h3 style="margin-bottom: 15px; color: #2c3e50;">
        <i class="fas fa-sync-alt"></i> Update Kategori Massal
      </h3>
      <form method="POST" style="display: flex; gap: 10px; align-items: flex-end;">
        <div style="flex: 1;">
          <label style="display: block; margin-bottom: 5px; font-weight: 600;">Kategori Lama</label>
          <select name="kategori_lama" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
            <option value="">Pilih Kategori</option>
            <?php mysqli_data_seek($query_all_kategori, 0); ?>
            <?php while ($kategori = mysqli_fetch_assoc($query_all_kategori)): ?>
            <option value="<?php echo $kategori['nama_kategori']; ?>">
              <?php echo $kategori['nama_kategori']; ?>
            </option>
            <?php endwhile; ?>
          </select>
        </div>
        <div style="flex: 1;">
          <label style="display: block; margin-bottom: 5px; font-weight: 600;">Kategori Baru</label>
          <select name="kategori_baru" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
            <option value="">Pilih Kategori</option>
            <?php mysqli_data_seek($query_all_kategori, 0); ?>
            <?php while ($kategori = mysqli_fetch_assoc($query_all_kategori)): ?>
            <option value="<?php echo $kategori['nama_kategori']; ?>">
              <?php echo $kategori['nama_kategori']; ?>
            </option>
            <?php endwhile; ?>
          </select>
        </div>
        <button type="submit" name="update_kategori_wisata" class="btn btn-warning">
          <i class="fas fa-sync-alt"></i> Update Semua Wisata
        </button>
      </form>
      <p style="margin-top: 10px; color: #7f8c8d; font-size: 12px;">
        <i class="fas fa-info-circle"></i> Fitur ini akan mengubah semua wisata dengan kategori lama menjadi kategori baru
      </p>
    </div>
    
    <!-- Alert Messages -->
    <?php if (isset($_SESSION['success'])): ?>
      <div class="alert alert-success">
        <?php echo $_SESSION['success']; ?>
        <button class="close-alert" onclick="this.parentElement.style.display='none'">&times;</button>
      </div>
      <?php unset($_SESSION['success']); ?>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
      <div class="alert alert-danger">
        <?php echo $_SESSION['error']; ?>
        <button class="close-alert" onclick="this.parentElement.style.display='none'">&times;</button>
      </div>
      <?php unset($_SESSION['error']); ?>
    <?php endif; ?>
    
    <!-- Table Kategori -->
    <div class="table-container">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Kategori</th>
            <th>Deskripsi</th>
            <th>Icon & Warna</th>
            <th>Jumlah Wisata</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (mysqli_num_rows($query_kategori) > 0): ?>
            <?php mysqli_data_seek($query_kategori, 0); ?>
            <?php while ($row = mysqli_fetch_assoc($query_kategori)): 
              // Hitung jumlah wisata untuk kategori ini
              $query_count = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM wisata WHERE kategori='" . $row['nama_kategori'] . "'");
              $count_data = mysqli_fetch_assoc($query_count);
              $jumlah_wisata = $count_data['total'];
            ?>
            <tr>
              <td><?php echo $row['id']; ?></td>
              <td>
                <div class="category-badge" style="background-color: <?php echo $row['warna']; ?>">
                  <i class="<?php echo $row['icon']; ?> category-icon"></i>
                  <?php echo $row['nama_kategori']; ?>
                </div>
              </td>
              <td><?php echo $row['deskripsi']; ?></td>
              <td>
                <div style="display: flex; align-items: center; gap: 15px;">
                  <div>
                    <i class="<?php echo $row['icon']; ?>" style="font-size: 20px; color: <?php echo $row['warna']; ?>"></i>
                    <div style="font-size: 12px; color: #7f8c8d;"><?php echo $row['icon']; ?></div>
                  </div>
                  <div>
                    <div style="width: 30px; height: 30px; background-color: <?php echo $row['warna']; ?>; border-radius: 4px; border: 1px solid #ddd;"></div>
                    <div style="font-size: 12px; color: #7f8c8d;"><?php echo $row['warna']; ?></div>
                  </div>
                </div>
              </td>
              <td>
                <span style="font-weight: bold; font-size: 18px;"><?php echo $jumlah_wisata; ?></span>
                <span style="color: #7f8c8d; font-size: 12px;">wisata</span>
              </td>
              <td>
                <div class="action-buttons">
                  <a href="?edit=<?php echo $row['id']; ?>" class="btn btn-warning btn-sm">
                    <i class="fas fa-edit"></i> Edit
                  </a>
                  
                  <a href="?hapus=<?php echo $row['id']; ?>" class="btn btn-danger btn-sm"
                     onclick="return confirm('Yakin menghapus kategori <?php echo $row['nama_kategori']; ?>?\n<?php echo $jumlah_wisata > 0 ? "Kategori ini digunakan oleh $jumlah_wisata wisata!" : ""; ?>')">
                    <i class="fas fa-trash"></i> Hapus
                  </a>
                </div>
              </td>
            </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="6" style="text-align: center; padding: 30px; color: #7f8c8d;">
                <i class="fas fa-tags" style="font-size: 48px; margin-bottom: 15px; display: block;"></i>
                <p style="font-size: 16px;">Belum ada data kategori</p>
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
  
  <!-- Modal Tambah/Edit Kategori -->
  <div id="modalKategori" class="modal" style="<?php echo $kategori_edit ? 'display: block;' : ''; ?>">
    <div class="modal-content">
      <div class="modal-header">
        <h2>
          <i class="fas <?php echo $kategori_edit ? 'fa-edit' : 'fa-plus'; ?>"></i>
          <?php echo $kategori_edit ? 'Edit Kategori' : 'Tambah Kategori Baru'; ?>
        </h2>
        <span class="close" onclick="closeModal()">&times;</span>
      </div>
      <form method="POST">
        <?php if ($kategori_edit): ?>
          <input type="hidden" name="id" value="<?php echo $kategori_edit['id']; ?>">
          <input type="hidden" name="edit_kategori" value="1">
        <?php else: ?>
          <input type="hidden" name="tambah_kategori" value="1">
        <?php endif; ?>
        
        <div class="form-group">
          <label>Nama Kategori *</label>
          <input type="text" name="nama_kategori" 
                 value="<?php echo $kategori_edit ? $kategori_edit['nama_kategori'] : ''; ?>" 
                 required 
                 placeholder="Contoh: Alam, Budaya, Sejarah">
        </div>
        
        <div class="form-group">
          <label>Deskripsi</label>
          <textarea name="deskripsi" placeholder="Deskripsi singkat tentang kategori..."><?php echo $kategori_edit ? $kategori_edit['deskripsi'] : ''; ?></textarea>
        </div>
        
        <div class="form-group">
          <label>Icon *</label>
          <input type="text" name="icon" id="iconInput"
                 value="<?php echo $kategori_edit ? $kategori_edit['icon'] : 'fas fa-tag'; ?>" 
                 required 
                 readonly
                 style="background-color: #f8f9fa;">
          <div class="icons-grid" id="iconsGrid">
            <?php
            $icons = [
              'fas fa-mountain', 'fas fa-water', 'fas fa-tree', 'fas fa-sun', 'fas fa-cloud',
              'fas fa-landmark', 'fas fa-monument', 'fas fa-archway', 'fas fa-torii-gate', 'fas fa-place-of-worship',
              'fas fa-utensils', 'fas fa-ice-cream', 'fas fa-coffee', 'fas fa-birthday-cake', 'fas fa-wine-glass',
              'fas fa-theater-masks', 'fas fa-film', 'fas fa-gamepad', 'fas fa-music', 'fas fa-dice',
              'fas fa-graduation-cap', 'fas fa-book', 'fas fa-microscope', 'fas fa-flask', 'fas fa-atom',
              'fas fa-shopping-cart', 'fas fa-store', 'fas fa-gem', 'fas fa-tshirt', 'fas fa-shopping-bag',
              'fas fa-heart', 'fas fa-star', 'fas fa-tag', 'fas fa-hashtag', 'fas fa-flag'
            ];
            
            foreach ($icons as $icon):
              $selected = ($kategori_edit && $kategori_edit['icon'] == $icon) ? 'selected' : '';
            ?>
            <div class="icon-option <?php echo $selected; ?>" data-icon="<?php echo $icon; ?>">
              <i class="<?php echo $icon; ?>"></i>
              <span><?php echo str_replace('fas fa-', '', $icon); ?></span>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        
        <div class="form-group">
          <label>Warna *</label>
          <input type="color" name="warna" id="colorInput"
                 value="<?php echo $kategori_edit ? $kategori_edit['warna'] : '#3498db'; ?>" 
                 required 
                 style="width: 100%; height: 50px;">
          <div id="colorPreview" style="margin-top: 10px; padding: 10px; border-radius: 5px; text-align: center; font-weight: bold; color: white;"
               style="background-color: <?php echo $kategori_edit ? $kategori_edit['warna'] : '#3498db'; ?>">
            Preview Warna
          </div>
        </div>
        
        <div style="display: flex; gap: 10px; margin-top: 30px;">
          <button type="submit" class="btn btn-success" style="flex: 1;">
            <i class="fas fa-save"></i> <?php echo $kategori_edit ? 'Update Kategori' : 'Simpan Kategori'; ?>
          </button>
          <button type="button" class="btn btn-danger" onclick="closeModal()" style="flex: 1;">
            <i class="fas fa-times"></i> Batal
          </button>
        </div>
      </form>
    </div>
  </div>
  
  <script>
    // Chart.js
    const ctx = document.getElementById('kategoriChart').getContext('2d');
    const kategoriData = <?php echo json_encode($statistik_kategori); ?>;
    
    const labels = kategoriData.map(item => item.nama_kategori);
    const data = kategoriData.map(item => item.jumlah_wisata);
    const backgroundColors = kategoriData.map(item => item.warna);
    const borderColors = kategoriData.map(item => item.warna + '99');
    
    const kategoriChart = new Chart(ctx, {
      type: 'doughnut',
      data: {
        labels: labels,
        datasets: [{
          data: data,
          backgroundColor: backgroundColors,
          borderColor: borderColors,
          borderWidth: 1
        }]
      },
      options: {
        responsive: true,
        plugins: {
          legend: {
            position: 'bottom',
            labels: {
              padding: 20,
              usePointStyle: true,
              pointStyle: 'circle'
            }
          },
          tooltip: {
            callbacks: {
              label: function(context) {
                let label = context.label || '';
                if (label) {
                  label += ': ';
                }
                label += context.parsed + ' wisata';
                return label;
              }
            }
          }
        }
      }
    });
    
    function tambahKategori() {
      document.getElementById('modalKategori').style.display = 'block';
    }
    
    function closeModal() {
      document.getElementById('modalKategori').style.display = 'none';
      if (window.location.search.includes('edit=')) {
        window.location.href = 'kategori.php';
      }
    }
    
    // Tutup modal saat klik di luar
    window.onclick = function(event) {
      const modal = document.getElementById('modalKategori');
      if (event.target === modal) {
        closeModal();
      }
    }
    
    // Pilih icon
    document.querySelectorAll('.icon-option').forEach(option => {
      option.addEventListener('click', function() {
        // Hapus selected dari semua
        document.querySelectorAll('.icon-option').forEach(opt => {
          opt.classList.remove('selected');
        });
        
        // Tambah selected ke yang dipilih
        this.classList.add('selected');
        
        // Update input
        document.getElementById('iconInput').value = this.dataset.icon;
      });
    });
    
    // Preview warna
    const colorInput = document.getElementById('colorInput');
    const colorPreview = document.getElementById('colorPreview');
    
    colorInput.addEventListener('input', function() {
      colorPreview.style.backgroundColor = this.value;
      colorPreview.textContent = 'Preview Warna: ' + this.value;
    });
    
    // Auto close alert
    setTimeout(() => {
      const alerts = document.querySelectorAll('.alert');
      alerts.forEach(alert => {
        alert.style.transition = 'opacity 0.5s';
        alert.style.opacity = '0';
        setTimeout(() => {
          alert.style.display = 'none';
        }, 500);
      });
    }, 5000);
    
    // Konfirmasi sebelum hapus kategori
    function confirmDelete(nama, jumlah) {
      let message = `Yakin menghapus kategori "${nama}"?`;
      if (jumlah > 0) {
        message += `\n\nKategori ini digunakan oleh ${jumlah} wisata!`;
        message += `\nAnda harus mengganti kategori wisata tersebut terlebih dahulu.`;
        return confirm(message);
      }
      return confirm(message);
    }
  </script>
</body>
</html>