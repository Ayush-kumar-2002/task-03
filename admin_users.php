<?php
require_once 'auth.php';
requireAdmin();

$message = '';
$error = '';

// DELETE user
if (isset($_GET['delete'])) {
    $deleteId = (int) $_GET['delete'];
    if ($deleteId === (int) $_SESSION['user_id']) {
        $error = 'You cannot delete your own admin account.';
    } else {
        $stmt = mysqli_prepare($conn, 'DELETE FROM users WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'i', $deleteId);
        if (mysqli_stmt_execute($stmt)) {
            $message = 'User deleted successfully.';
        } else {
            $error = 'Failed to delete user.';
        }
        mysqli_stmt_close($stmt);
    }
}

// CREATE or UPDATE user
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $editId   = isset($_POST['user_id']) ? (int) $_POST['user_id'] : 0;
    $fullName = trim($_POST['full_name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $roleId   = (int) ($_POST['role_id'] ?? 2);
    $password = $_POST['password'] ?? '';

    if (strlen($fullName) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Valid name and email are required.';
    } elseif ($editId > 0) {
        // Update existing user
        $stmt = mysqli_prepare($conn, 'UPDATE users SET full_name = ?, email = ?, role_id = ? WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'ssii', $fullName, $email, $roleId, $editId);
        if (mysqli_stmt_execute($stmt)) {
            $message = 'User updated successfully.';
        } else {
            $error = 'Update failed (email may already exist).';
        }
        mysqli_stmt_close($stmt);
    } else {
        // Create new user
        if (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters for new users.';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, 'INSERT INTO users (role_id, full_name, email, password) VALUES (?, ?, ?, ?)');
            mysqli_stmt_bind_param($stmt, 'isss', $roleId, $fullName, $email, $hashed);
            if (mysqli_stmt_execute($stmt)) {
                $message = 'User added successfully.';
            } else {
                $error = 'Failed to add user (email may already exist).';
            }
            mysqli_stmt_close($stmt);
        }
    }
}

// Fetch user for edit form if requested
$editUser = null;
if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    $stmt = mysqli_prepare($conn, 'SELECT id, full_name, email, role_id FROM users WHERE id = ?');
    mysqli_stmt_bind_param($stmt, 'i', $editId);
    mysqli_stmt_execute($stmt);
    $editUser = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
}

// Fetch all users
$usersResult = mysqli_query(
    $conn,
    'SELECT u.id, u.full_name, u.email, u.profile_pic, u.created_at, r.role_name
     FROM users u
     JOIN roles r ON u.role_id = r.id
     ORDER BY u.id DESC'
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin CRUD | User Management System</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="style.css" />
</head>
<body class="d-flex flex-column min-vh-100">

<nav class="navbar navbar-dark navbar-custom">
  <div class="container">
    <a class="navbar-brand fw-semibold" href="admin_users.php">Admin Panel | UMS</a>
    <div class="d-flex gap-2">
      <a href="dashboard.php" class="btn btn-outline-light btn-sm">My Profile</a>
      <a href="logout.php" class="btn btn-accent btn-sm">Logout</a>
    </div>
  </div>
</nav>

<main class="container my-4 flex-grow-1">
  <?php if ($message): ?>
    <div class="alert alert-success py-2 small"><?= e($message) ?></div>
  <?php endif; ?>
  <?php if ($error): ?>
    <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
  <?php endif; ?>

  <div class="row g-4">
    <!-- Add / Edit Form -->
    <div class="col-lg-4">
      <div class="card border-0 shadow-sm rounded-4 p-4">
        <h5 class="fw-bold mb-3"><?= $editUser ? 'Edit User' : 'Add New User' ?></h5>
        <form method="POST">
          <?php if ($editUser): ?>
            <input type="hidden" name="user_id" value="<?= (int) $editUser['id'] ?>" />
          <?php endif; ?>
          <div class="mb-3">
            <label class="form-label">Full Name</label>
            <input type="text" name="full_name" class="form-control" required value="<?= e($editUser['full_name'] ?? '') ?>" />
          </div>
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" required value="<?= e($editUser['email'] ?? '') ?>" />
          </div>
          <div class="mb-3">
            <label class="form-label">Role</label>
            <select name="role_id" class="form-select">
              <option value="2" <?= (($editUser['role_id'] ?? 2) == 2) ? 'selected' : '' ?>>User</option>
              <option value="1" <?= (($editUser['role_id'] ?? 2) == 1) ? 'selected' : '' ?>>Admin</option>
            </select>
          </div>
          <?php if (!$editUser): ?>
            <div class="mb-3">
              <label class="form-label">Password</label>
              <input type="password" name="password" class="form-control" required placeholder="Min 6 characters" />
            </div>
          <?php endif; ?>
          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-accent flex-fill"><?= $editUser ? 'Update' : 'Add User' ?></button>
            <?php if ($editUser): ?>
              <a href="admin_users.php" class="btn btn-outline-secondary">Cancel</a>
            <?php endif; ?>
          </div>
        </form>
      </div>
    </div>

    <!-- Users Table -->
    <div class="col-lg-8">
      <div class="card border-0 shadow-sm rounded-4 p-4">
        <h5 class="fw-bold mb-3">All Users</h5>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>ID</th>
                <th>User</th>
                <th>Email</th>
                <th>Role</th>
                <th class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($row = mysqli_fetch_assoc($usersResult)): ?>
                <?php
                  $pic = !empty($row['profile_pic']) && file_exists('uploads/' . $row['profile_pic'])
                      ? 'uploads/' . $row['profile_pic']
                      : 'https://ui-avatars.com/api/?name=' . urlencode($row['full_name']) . '&background=0f3d3e&color=fff&size=64';
                ?>
                <tr>
                  <td><?= (int) $row['id'] ?></td>
                  <td>
                    <div class="d-flex align-items-center gap-2">
                      <img src="<?= e($pic) ?>" alt="" class="avatar-sm" />
                      <span class="fw-medium"><?= e($row['full_name']) ?></span>
                    </div>
                  </td>
                  <td class="small"><?= e($row['email']) ?></td>
                  <td><span class="badge <?= $row['role_name'] === 'admin' ? 'bg-primary' : 'bg-secondary' ?>"><?= e($row['role_name']) ?></span></td>
                  <td class="text-end">
                    <a href="admin_users.php?edit=<?= (int) $row['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                    <?php if ((int) $row['id'] !== (int) $_SESSION['user_id']): ?>
                      <a href="admin_users.php?delete=<?= (int) $row['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this user?');">Delete</a>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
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
