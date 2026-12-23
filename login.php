<?php
require_once 'auth.php';

if (isLoggedIn()) {
    header('Location: ' . ($_SESSION['role_name'] === 'admin' ? 'admin_users.php' : 'dashboard.php'));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || empty($password)) {
        $error = 'Please enter a valid email and password.';
    } else {
        $stmt = mysqli_prepare(
            $conn,
            'SELECT u.id, u.full_name, u.email, u.password, u.profile_pic, r.role_name
             FROM users u
             JOIN roles r ON u.role_id = r.id
             WHERE u.email = ?'
        );
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email']     = $user['email'];
            $_SESSION['role_name'] = $user['role_name'];

            if ($user['role_name'] === 'admin') {
                header('Location: admin_users.php');
            } else {
                header('Location: dashboard.php');
            }
            exit;
        } else {
            $error = 'Invalid email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Login | User Management System</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="style.css" />
</head>
<body class="d-flex flex-column min-vh-100">

<nav class="navbar navbar-dark navbar-custom">
  <div class="container">
    <a class="navbar-brand fw-semibold" href="index.php">Sandeep Kumar | UMS</a>
    <a href="register.php" class="btn btn-outline-light btn-sm">Register</a>
  </div>
</nav>

<main class="container my-5 flex-grow-1">
  <div class="row justify-content-center">
    <div class="col-md-6 col-lg-4">
      <div class="card shadow-sm border-0 rounded-4 p-4">
        <h4 class="fw-bold mb-1">Welcome Back</h4>
        <p class="text-muted small mb-4">Sign in to manage your account</p>

        <?php if ($error): ?>
          <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" novalidate>
          <div class="mb-3">
            <label class="form-label">Email Address</label>
            <input type="email" name="email" class="form-control" required placeholder="sandeepk572y@gmail.com" />
          </div>
          <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" required placeholder="Enter password" />
          </div>
          <button type="submit" class="btn btn-accent w-100 py-2 fw-semibold">Login</button>
        </form>
        <p class="text-center small mt-3 mb-0">New user? <a href="register.php">Create an account</a></p>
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
