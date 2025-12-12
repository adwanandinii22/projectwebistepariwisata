<?php
session_start();
include '../koneksi.php';

// Cek apakah user adalah admin
if (!isset($_SESSION['username']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}

// Handle tambah user (admin only)
if (isset($_POST['tambah_user']) && $_SESSION['role'] == 'admin') {
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $email = mysqli_real_escape_string($koneksi, $_POST['email']);
    $password = mysqli_real_escape_string($koneksi, $_POST['password']);
    $role = mysqli_real_escape_string($koneksi, $_POST['role']);
    
    // Validasi
    $errors = [];
    
    // Cek username sudah ada
    $cek_username = mysqli_query($koneksi, "SELECT * FROM users WHERE username='$username'");
    if (mysqli_num_rows($cek_username) > 0) {
        $errors[] = "Username sudah terdaftar!";
    }
    
    // Cek email sudah ada
    $cek_email = mysqli_query($koneksi, "SELECT * FROM users WHERE email='$email'");
    if (mysqli_num_rows($cek_email) > 0) {
        $errors[] = "Email sudah terdaftar!";
    }
    
    // Validasi password
    if (strlen($password) < 6) {
        $errors[] = "Password minimal 6 karakter!";
    }
    
    // Jika tidak ada error
    if (empty($errors)) {
        $hashed_password = md5($password);
        $query = "INSERT INTO users (username, email, password, role) 
                  VALUES ('$username', '$email', '$hashed_password', '$role')";
        
        if (mysqli_query($koneksi, $query)) {
            $_SESSION['success'] = "User berhasil ditambahkan!";
            header("Location: users.php");
            exit;
        } else {
            $_SESSION['error'] = "Gagal menambahkan user: " . mysqli_error($koneksi);
        }
    } else {
        $_SESSION['error'] = implode("<br>", $errors);
    }
}

// Handle edit user
if (isset($_POST['edit_user'])) {
    $id = $_POST['id'];
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $email = mysqli_real_escape_string($koneksi, $_POST['email']);
    $role = mysqli_real_escape_string($koneksi, $_POST['role']);
    
    // Cek apakah username sudah digunakan oleh user lain
    $cek_username = mysqli_query($koneksi, "SELECT * FROM users WHERE username='$username' AND id != $id");
    if (mysqli_num_rows($cek_username) > 0) {
        $_SESSION['error'] = "Username sudah digunakan oleh user lain!";
        header("Location: users.php");
        exit;
    }
    
    // Cek apakah email sudah digunakan oleh user lain
    $cek_email = mysqli_query($koneksi, "SELECT * FROM users WHERE email='$email' AND id != $id");
    if (mysqli_num_rows($cek_email) > 0) {
        $_SESSION['error'] = "Email sudah digunakan oleh user lain!";
        header("Location: users.php");
        exit;
    }
    
    // Update password jika diisi
    $update_password = "";
    if (!empty($_POST['password'])) {
        if (strlen($_POST['password']) < 6) {
            $_SESSION['error'] = "Password minimal 6 karakter!";
            header("Location: users.php");
            exit;
        }
        $password = md5($_POST['password']);
        $update_password = ", password='$password'";
    }
    
    $query = "UPDATE users SET 
              username='$username', 
              email='$email', 
              role='$role'
              $update_password
              WHERE id=$id";
    
    if (mysqli_query($koneksi, $query)) {
        $_SESSION['success'] = "User berhasil diupdate!";
        header("Location: users.php");
        exit;
    } else {
        $_SESSION['error'] = "Gagal mengupdate user: " . mysqli_error($koneksi);
    }
}

// Handle hapus user
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    
    // Tidak boleh hapus diri sendiri
    if ($id == $_SESSION['user_id']) {
        $_SESSION['error'] = "Tidak dapat menghapus akun sendiri!";
        header("Location: users.php");
        exit;
    }
    
    // Hapus favorit user terlebih dahulu
    mysqli_query($koneksi, "DELETE FROM favorit WHERE username IN (SELECT username FROM users WHERE id=$id)");
    
    if (mysqli_query($koneksi, "DELETE FROM users WHERE id=$id")) {
        $_SESSION['success'] = "User berhasil dihapus!";
        header("Location: users.php");
        exit;
    } else {
        $_SESSION['error'] = "Gagal menghapus user: " . mysqli_error($koneksi);
    }
}

// Handle aktif/nonaktif user
if (isset($_GET['toggle_status'])) {
    $id = $_GET['toggle_status'];
    
    // Tidak boleh nonaktifkan diri sendiri
    if ($id == $_SESSION['user_id']) {
        $_SESSION['error'] = "Tidak dapat menonaktifkan akun sendiri!";
        header("Location: users.php");
        exit;
    }
    
    // Ambil status saat ini
    $result = mysqli_query($koneksi, "SELECT status FROM users WHERE id=$id");
    if ($row = mysqli_fetch_assoc($result)) {
        $new_status = $row['status'] == 'aktif' ? 'nonaktif' : 'aktif';
        mysqli_query($koneksi, "UPDATE users SET status='$new_status' WHERE id=$id");
        $_SESSION['success'] = "Status user berhasil diubah!";
    }
    header("Location: users.php");
    exit;
}

// Tambahkan kolom status jika belum ada
$check_column = mysqli_query($koneksi, "SHOW COLUMNS FROM users LIKE 'status'");
if (mysqli_num_rows($check_column) == 0) {
    mysqli_query($koneksi, "ALTER TABLE users ADD COLUMN status ENUM('aktif', 'nonaktif') DEFAULT 'aktif'");
}

// Ambil semua user
$query_users = mysqli_query($koneksi, "SELECT * FROM users ORDER BY id DESC");

// Ambil data untuk edit
$user_edit = null;
if (isset($_GET['edit'])) {
    $id_edit = $_GET['edit'];
    $result_edit = mysqli_query($koneksi, "SELECT * FROM users WHERE id=$id_edit");
    if (mysqli_num_rows($result_edit) > 0) {
        $user_edit = mysqli_fetch_assoc($result_edit);
    }
}

// Hitung statistik
$total_users = mysqli_num_rows(mysqli_query($koneksi, "SELECT * FROM users"));
$total_admins = mysqli_num_rows(mysqli_query($koneksi, "SELECT * FROM users WHERE role='admin'"));
$total_aktif = mysqli_num_rows(mysqli_query($koneksi, "SELECT * FROM users WHERE status='aktif'"));
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kelola Users - Admin</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
    
    .stat-card.users { border-top: 4px solid #3498db; }
    .stat-card.admins { border-top: 4px solid #27ae60; }
    .stat-card.aktif { border-top: 4px solid #f39c12; }
    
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
    
    /* Status Badge */
    .status-badge {
      padding: 4px 10px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: 600;
    }
    
    .status-aktif {
      background-color: #d4edda;
      color: #155724;
    }
    
    .status-nonaktif {
      background-color: #f8d7da;
      color: #721c24;
    }
    
    /* Role Badge */
    .role-badge {
      padding: 4px 10px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: 600;
    }
    
    .role-admin {
      background-color: #d1ecf1;
      color: #0c5460;
    }
    
    .role-user {
      background-color: #d4edda;
      color: #155724;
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
    .form-group input[type="email"],
    .form-group input[type="password"],
    .form-group select {
      width: 100%;
      padding: 12px 15px;
      border: 1px solid #ddd;
      border-radius: 5px;
      font-size: 14px;
      transition: border 0.3s;
    }
    
    .form-group input:focus,
    .form-group select:focus {
      border-color: #3498db;
      outline: none;
      box-shadow: 0 0 0 2px rgba(52, 152, 219, 0.2);
    }
    
    .form-note {
      font-size: 12px;
      color: #7f8c8d;
      margin-top: 5px;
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
        <li><a href="users.php" class="active"><i class="fas fa-users"></i> <span>Kelola Users</span></a></li>
        <li><a href="kategori.php"><i class="fas fa-tags"></i> <span>Kelola Kategori</span></a></li>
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
      <h1><i class="fas fa-users"></i> Kelola Users</h1>
      <button class="btn btn-primary" onclick="tambahUser()">
        <i class="fas fa-user-plus"></i> Tambah User
      </button>
    </div>
    
    <!-- Stats Cards -->
    <div class="stats-container">
      <div class="stat-card users">
        <div class="stat-icon" style="color: #3498db;">
          <i class="fas fa-users"></i>
        </div>
        <div class="stat-number"><?php echo $total_users; ?></div>
        <div class="stat-label">Total Users</div>
      </div>
      
      <div class="stat-card admins">
        <div class="stat-icon" style="color: #27ae60;">
          <i class="fas fa-user-shield"></i>
        </div>
        <div class="stat-number"><?php echo $total_admins; ?></div>
        <div class="stat-label">Admin</div>
      </div>
      
      <div class="stat-card aktif">
        <div class="stat-icon" style="color: #f39c12;">
          <i class="fas fa-user-check"></i>
        </div>
        <div class="stat-number"><?php echo $total_aktif; ?></div>
        <div class="stat-label">User Aktif</div>
      </div>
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
    
    <!-- Table Users -->
    <div class="table-container">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Username</th>
            <th>Email</th>
            <th>Role</th>
            <th>Status</th>
            <th>Tanggal Daftar</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (mysqli_num_rows($query_users) > 0): ?>
            <?php while ($row = mysqli_fetch_assoc($query_users)): ?>
            <tr>
              <td><?php echo $row['id']; ?></td>
              <td>
                <strong><?php echo $row['username']; ?></strong>
                <?php if ($row['id'] == $_SESSION['user_id']): ?>
                  <span style="color: #3498db; font-size: 12px;">(Anda)</span>
                <?php endif; ?>
              </td>
              <td><?php echo $row['email']; ?></td>
              <td>
                <span class="role-badge role-<?php echo $row['role']; ?>">
                  <?php echo strtoupper($row['role']); ?>
                </span>
              </td>
              <td>
                <span class="status-badge status-<?php echo $row['status'] ?? 'aktif'; ?>">
                  <?php echo strtoupper($row['status'] ?? 'aktif'); ?>
                </span>
              </td>
              <td><?php echo date('d/m/Y', strtotime($row['created_at'] ?? 'now')); ?></td>
              <td>
                <div class="action-buttons">
                  <a href="?edit=<?php echo $row['id']; ?>" class="btn btn-warning btn-sm">
                    <i class="fas fa-edit"></i> Edit
                  </a>
                  
                  <?php if ($row['id'] != $_SESSION['user_id']): ?>
                    <a href="?toggle_status=<?php echo $row['id']; ?>" class="btn btn-info btn-sm"
                       onclick="return confirm('Yakin <?php echo ($row['status'] ?? 'aktif') == 'aktif' ? 'menonaktifkan' : 'mengaktifkan'; ?> user ini?')">
                      <i class="fas fa-power-off"></i>
                      <?php echo ($row['status'] ?? 'aktif') == 'aktif' ? 'Nonaktifkan' : 'Aktifkan'; ?>
                    </a>
                    
                    <a href="?hapus=<?php echo $row['id']; ?>" class="btn btn-danger btn-sm"
                       onclick="return confirm('Yakin menghapus user <?php echo $row['username']; ?>?\nSemua data favorit user ini juga akan dihapus.')">
                      <i class="fas fa-trash"></i> Hapus
                    </a>
                  <?php else: ?>
                    <span class="btn btn-sm" style="background-color: #95a5a6; color: white; cursor: not-allowed;">
                      <i class="fas fa-lock"></i> Terkunci
                    </span>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="7" style="text-align: center; padding: 30px; color: #7f8c8d;">
                <i class="fas fa-users-slash" style="font-size: 48px; margin-bottom: 15px; display: block;"></i>
                <p style="font-size: 16px;">Belum ada data user</p>
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
  
  <!-- Modal Tambah/Edit User -->
  <div id="modalUser" class="modal" style="<?php echo $user_edit ? 'display: block;' : ''; ?>">
    <div class="modal-content">
      <div class="modal-header">
        <h2>
          <i class="fas <?php echo $user_edit ? 'fa-user-edit' : 'fa-user-plus'; ?>"></i>
          <?php echo $user_edit ? 'Edit User' : 'Tambah User Baru'; ?>
        </h2>
        <span class="close" onclick="closeModal()">&times;</span>
      </div>
      <form method="POST">
        <?php if ($user_edit): ?>
          <input type="hidden" name="id" value="<?php echo $user_edit['id']; ?>">
          <input type="hidden" name="edit_user" value="1">
        <?php else: ?>
          <input type="hidden" name="tambah_user" value="1">
        <?php endif; ?>
        
        <div class="form-group">
          <label>Username *</label>
          <input type="text" name="username" 
                 value="<?php echo $user_edit ? $user_edit['username'] : ''; ?>" 
                 required 
                 placeholder="Masukkan username">
        </div>
        
        <div class="form-group">
          <label>Email *</label>
          <input type="email" name="email" 
                 value="<?php echo $user_edit ? $user_edit['email'] : ''; ?>" 
                 required 
                 placeholder="contoh@email.com">
        </div>
        
        <div class="form-group">
          <label>
            Password <?php echo $user_edit ? '(biarkan kosong jika tidak ingin mengubah)' : '*'; ?>
          </label>
          <input type="password" name="password" 
                 <?php echo !$user_edit ? 'required' : ''; ?>
                 placeholder="Minimal 6 karakter">
          <?php if ($user_edit): ?>
            <div class="form-note">Kosongkan jika tidak ingin mengubah password</div>
          <?php endif; ?>
        </div>
        
        <div class="form-group">
          <label>Role *</label>
          <select name="role" required>
            <option value="user" <?php echo ($user_edit && $user_edit['role'] == 'user') ? 'selected' : ''; ?>>
              User
            </option>
            <option value="admin" <?php echo ($user_edit && $user_edit['role'] == 'admin') ? 'selected' : ''; ?>>
              Admin
            </option>
          </select>
        </div>
        
        <div style="display: flex; gap: 10px; margin-top: 30px;">
          <button type="submit" class="btn btn-success" style="flex: 1;">
            <i class="fas fa-save"></i> <?php echo $user_edit ? 'Update User' : 'Simpan User'; ?>
          </button>
          <button type="button" class="btn btn-danger" onclick="closeModal()" style="flex: 1;">
            <i class="fas fa-times"></i> Batal
          </button>
        </div>
      </form>
    </div>
  </div>
  
  <script>
    function tambahUser() {
      document.getElementById('modalUser').style.display = 'block';
      // Reset form jika ada
      const form = document.querySelector('#modalUser form');
      if (form) form.reset();
    }
    
    function closeModal() {
      document.getElementById('modalUser').style.display = 'none';
      // Redirect ke halaman tanpa parameter edit
      if (window.location.search.includes('edit=')) {
        window.location.href = 'users.php';
      }
    }
    
    // Tutup modal saat klik di luar
    window.onclick = function(event) {
      const modal = document.getElementById('modalUser');
      if (event.target === modal) {
        closeModal();
      }
    }
    
    // Auto close alert setelah 5 detik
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
    
    // Konfirmasi sebelum nonaktif/aktif user
    function confirmToggleStatus(userId, currentStatus, username) {
      const action = currentStatus === 'aktif' ? 'menonaktifkan' : 'mengaktifkan';
      return confirm(`Yakin ${action} user "${username}"?`);
    }
    
    // Konfirmasi sebelum hapus user
    function confirmDelete(username) {
      return confirm(`Yakin menghapus user "${username}"?\n\nSemua data favorit user ini juga akan dihapus.`);
    }
  </script>
</body>
</html>