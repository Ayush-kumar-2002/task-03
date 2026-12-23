<?php
require_once 'auth.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (strlen($fullName) < 2) {
        $error = 'Full name must be at least 2 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        // Check duplicate email using prepared statement
        $check = mysqli_prepare($conn, 'SELECT id FROM users WHERE email = ?');
        mysqli_stmt_bind_param($check, 's', $email);
        mysqli_stmt_execute($check);
        mysqli_stmt_store_result($check);

        if (mysqli_stmt_num_rows($check) > 0) {
            $error = 'Email is already registered.';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $roleId = 2; // Default role: user

            $stmt = mysqli_prepare($conn, 'INSERT INTO users (role_id, full_name, email, password) VALUES (?, ?, ?, ?)');
            mysqli_stmt_bind_param($stmt, 'isss', $roleId, $fullName, $email, $hashed);

            if (mysqli_stmt_execute($stmt)) {
                $success = 'Registration successful! You can now log in.';
            } else {
                $error = 'Registration failed. Please try again.';
            }
            mysqli_stmt_close($stmt);
        }
        mysqli_stmt_close($check);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Register | User Management System</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="style.css" />
</head>
<body class="d-flex flex-column min-vh-100">

<nav class="navbar navbar-dark navbar-custom">
  <div class="container">
    <a class="navbar-brand fw-semibold" href="index.php">Sandeep Kumar | UMS</a>
    <a href="login.php" class="btn btn-outline-light btn-sm">Login</a>
  </div>
</nav>

<main class="container my-5 flex-grow-1">
  <div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
      <div class="card shadow-sm border-0 rounded-4 p-4">
        <h4 class="fw-bold mb-1">Create Account</h4>
        <p class="text-muted small mb-4">Government Engineering College, Siwan</p>

        <?php if ($error): ?>
          <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
          <div class="alert alert-success py-2 small"><?= e($success) ?> <a href="login.php">Login here</a>.</div>
        <?php endif; ?>

        <form method="POST" novalidate>
          <div class="mb-3">
            <label class="form-label">Full Name</label>
            <input type="text" name="full_name" class="form-control" required value="<?= e($_POST['full_name'] ?? '') ?>" />
          </div>
          <div class="mb-3">
            <label class="form-label">Email Address</label>
            <input type="email" name="email" class="form-control" required value="<?= e($_POST['email'] ?? '') ?>" />
          </div>
          <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" required />
          </div>
          <div class="mb-3">
            <label class="form-label">Confirm Password</label>
            <input type="password" name="confirm_password" class="form-control" required />
          </div>
          <button type="submit" class="btn btn-accent w-100 py-2 fw-semibold">Register</button>
        </form>
        <p class="text-center small mt-3 mb-0">Already have an account? <a href="login.php">Login</a></p>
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
