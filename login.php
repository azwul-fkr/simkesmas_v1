<?php
session_start();
require 'config.php';

// tampilkan error saat development
error_reporting(E_ALL);
ini_set('display_errors', 1);

// generate CSRF token
if (empty($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  // validasi CSRF
  if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    die("CSRF token tidak valid");
  }

  // ambil input
  $username = trim($_POST['username'] ?? '');
  $password = trim($_POST['password'] ?? '');

  if ($username === '' || $password === '') {
    $error = "Username dan password wajib diisi";
  } else {

    // ambil user dari database
    $stmt = $pdo->prepare("SELECT id, username, password, role, patient_id FROM users WHERE username = ? LIMIT 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {

      // validasi password
      $validPassword = false;

      // cek apakah password di database sudah hash
      if (password_get_info($user['password'])['algo'] !== 0) {
        $validPassword = password_verify($password, $user['password']);
      } else {
        // fallback jika masih plaintext
        $validPassword = ($password === $user['password']);
      }

      if ($validPassword) {

        // simpan session
        $_SESSION['user'] = [
          'id' => $user['id'],
          'username' => $user['username'],
          'role' => $user['role'],
          'patient_id' => $user['patient_id']
        ];

        // redirect
        if (strtolower(trim($user['role'])) === 'admin') {
          header("Location: admin/dashboard.php");
        } else {
          header("Location: user/dashboard.php");
        }
        exit;
      }
    }

    $error = "Username atau password salah";
  }
}
?>

<!DOCTYPE html>
<html>

<head>
  <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100 flex items-center justify-center h-screen">
  <form method="POST" class="bg-white p-6 rounded shadow w-80">
    <h2 class="text-xl mb-4 text-center font-bold">Login SIMKESMAS</h2>

    <?php if (isset($error)): ?>
      <p class="text-red-500 mb-2 text-sm"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

    <input name="username" class="w-full border p-2 mb-3 rounded" placeholder="Username" required>

    <input type="password" name="password" class="w-full border p-2 mb-3 rounded" placeholder="Password" required>

    <button type="submit" class="bg-blue-500 text-white w-full py-2 rounded">
      Masuk
    </button>
  </form>

</body>

</html>