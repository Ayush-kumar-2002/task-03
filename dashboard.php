<?php
require_once 'auth.php';
requireLogin();

$stmt = mysqli_prepare(
    $conn,
    'SELECT u.id, u.full_name, u.email, u.profile_pic, u.created_at, r.role_name
     FROM users u
     JOIN roles r ON u.role_id = r.id
     WHERE u.id = ?'
);
mysqli_stmt_bind_param($stmt, 'i', $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

$avatar = !empty($user['profile_pic']) && file_exists('uploads/' . $user['profile_pic'])
    ? 'uploads/' . $user['profile_pic']
    : 'https://ui-avatars.com/api/?name=' . urlencode($user['full_name']) . '&background=0f3d3e&color=fff&size=128';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Dashboard | User Management System</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="style.css" />
</head>
<body class="d-flex flex-column min-vh-100">

<nav class="navbar navbar-expand-lg navbar-dark navbar-custom">
  <div class="container">
    <a class="navbar-brand fw-semibold" href="dashboard.php">Sandeep Kumar | UMS</a>
    <div class="d-flex gap-2">
      <?php if ($_SESSION['role_name'] === 'admin'): ?>
        <a href="admin_users.php" class="btn btn-outline-light btn-sm">Manage Users</a>
      <?php endif; ?>
      <a href="edit_profile.php" class="btn btn-accent btn-sm">Edit Profile</a>
      <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
    </div>
  </div>
</nav>

<main class="container my-5 flex-grow-1">
  <?php if (isset($_GET['error']) && $_GET['error'] === 'unauthorized'): ?>
    <div class="alert alert-warning small">Admin access required for that page.</div>
  <?php endif; ?>

  <div class="card border-0 shadow-sm rounded-4 p-4 text-center mx-auto" style="max-width: 520px;">
    <img src="<?= e($avatar) ?>" alt="Profile Picture" class="avatar-lg mx-auto mb-3" />
    <h4 class="fw-bold mb-1"><?= e($user['full_name']) ?></h4>
    <p class="text-muted mb-2"><?= e($user['email']) ?></p>
    <span class="badge bg-success mb-3 text-uppercase"><?= e($user['role_name']) ?></span>
    <p class="small text-muted mb-4">Member since <?= date('d M Y', strtotime($user['created_at'])) ?></p>
    <div class="d-flex justify-content-center gap-2">
      <a href="edit_profile.php" class="btn btn-accent px-4">Edit Profile & Photo</a>
      <?php if ($user['role_name'] === 'admin'): ?>
        <a href="admin_users.php" class="btn btn-outline-dark px-4">Admin CRUD</a>
      <?php endif; ?>
    </div>
  </div>
</main>

<footer class="footer-custom py-3 text-center small mt-auto">
  <div class="container">
    Sandeep Kumar &bull; Government Engineering College, Siwan &bull;
    <a href="mailto:sandeepk572y@gmail.com">Email</a> &bull;
    <a href="https://github.com/dev-sandeepk/" target="_blank">GitHub</a> &bull;
    <a href="https://www.linkedin.com/in/sandeep-kumar-24673036a/" target="_blank">LinkedIn</a>
  </div>
</footer>
</body>
</html>
