<?php
include 'config.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = htmlspecialchars(trim($_POST['username']));
  $password = $_POST['password'];

  $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
  $stmt->execute([$username]);
  $user = $stmt->fetch();

  if ($user && password_verify($password, $user['password'])) {
    $_SESSION['user_id'] = $user['id'];
    header("Location: dashboard.php");
    exit();
  } else {
    $error = "Invalid username or password.";
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Login | My Flower Shop</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
:root {
    --soft-pink: #f8cdd2;  /* pastel pink */
    --medium-pink: #f497a0; /* slightly darker for accents */
    --dark-pink: #e67284;   /* hover color */
}

/* Background */
body {
    background: url('images/1.jpg') no-repeat center center fixed; /* replace with your image path */
    background-size: cover;
}

/* Heading */
h2.text-primary {
    color: var(--medium-pink) !important;
    font-family: 'Segoe UI', sans-serif;
}

/* Button */
.btn-pink {
    background-color: var(--medium-pink);
    border: none;
    color: white;
    border-radius: 25px;
    font-weight: 500;
}
.btn-pink:hover {
    background-color: var(--dark-pink);
}

/* Links */
.link-pink {
    color: var(--medium-pink);
    text-decoration: none;
}
.link-pink:hover {
    color: var(--dark-pink);
    text-decoration: underline;
}

/* Card */
.card {
    background: rgba(255,255,255,0.85);
    border-radius: 20px;
    box-shadow: 0px 4px 15px rgba(0,0,0,0.1);
}
</style>
</head>
<body>

<div class="container d-flex justify-content-center align-items-center vh-100">
  <div class="card shadow p-4" style="max-width: 400px; width: 100%;">
    <h2 class="text-center mb-3 text-primary">Login</h2>

    <form method="POST">
      <div class="mb-3">
        <input type="text" name="username" class="form-control" placeholder="Username" required>
      </div>
      <div class="mb-3">
        <input type="password" name="password" class="form-control" placeholder="Password" required>
      </div>
      <button class="btn btn-pink w-100">Login</button>
    </form>

    <p class="mt-3 text-center">
      Don't have an account? <a href="register.php" class="link-pink">Register</a>
    </p>
  </div>
</div>

</body>
</html>
