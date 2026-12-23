<?php
require_once 'auth.php';
requireLogin();

$userId = $_SESSION['user_id'];
$error = '';
$success = '';

$stmt = mysqli_prepare($conn, 'SELECT full_name, email, profile_pic FROM users WHERE id = ?');
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $newPic   = $user['profile_pic'];

    if (strlen($fullName) < 2) {
        $error = 'Full name must be at least 2 characters.';
    }

    // Handle optional profile picture upload
    if (!$error && isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['profile_pic'];
        $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        $maxSize = 2 * 1024 * 1024; // 2MB

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $error = 'File upload error.';
        } elseif (!in_array(mime_content_type($file['tmp_name']), $allowedTypes, true)) {
            $error = 'Only JPG, PNG, and WEBP images are allowed.';
        } elseif ($file['size'] > $maxSize) {
            $error = 'Image size must be 2MB or less.';
        } else {
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $fileName = 'user_' . $userId . '_' . time() . '.' . $ext;
            $destination = __DIR__ . '/uploads/' . $fileName;

            if (move_uploaded_file($file['tmp_name'], $destination)) {
                $newPic = $fileName;
            } else {
                $error = 'Failed to save uploaded image.';
            }
        }
    }

    if (!$error) {
        $update = mysqli_prepare($conn, 'UPDATE users SET full_name = ?, profile_pic = ? WHERE id = ?');
        mysqli_stmt_bind_param($update, 'ssi', $fullName, $newPic, $userId);
        if (mysqli_stmt_execute($update)) {
            $_SESSION['full_name'] = $fullName;
            $user['full_name'] = $fullName;
            $user['profile_pic'] = $newPic;
            $success = 'Profile updated successfully!';
        } else {
            $error = 'Failed to update profile.';
        }
        mysqli_stmt_close($update);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Edit Profile | User Management System</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="style.css" />
</head>
<body class="d-flex flex-column min-vh-100">

<nav class="navbar navbar-dark navbar-custom">
  <div class="container">
    <a class="navbar-brand fw-semibold" href="dashboard.php">Sandeep Kumar | UMS</a>
    <a href="dashboard.php" class="btn btn-outline-light btn-sm">Back to Dashboard</a>
  </div>
</nav>

<main class="container my-5 flex-grow-1">
  <div class="card border-0 shadow-sm rounded-4 p-4 mx-auto" style="max-width: 520px;">
    <h4 class="fw-bold mb-3">Edit Profile</h4>

    <?php if ($error): ?>
      <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
      <div class="alert alert-success py-2 small"><?= e($success) ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
      <div class="mb-3">
        <label class="form-label">Full Name</label>
        <input type="text" name="full_name" class="form-control" required value="<?= e($user['full_name']) ?>" />
      </div>
      <div class="mb-3">
        <label class="form-label">Email (read-only)</label>
        <input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled />
      </div>
      <div class="mb-3">
        <label class="form-label">Profile Picture (JPG, PNG, WEBP — max 2MB)</label>
        <input type="file" name="profile_pic" class="form-control" accept="image/jpeg,image/png,image/webp" />
      </div>
      <button type="submit" class="btn btn-accent w-100 py-2 fw-semibold">Save Changes</button>
    </form>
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
