<?php
session_start();
require_once __DIR__ . '/auth.php';

if (isset($_GET['action']) && $_GET['action'] === 'logout') {
  session_unset();
  session_destroy();
  header('Location: edit.php');
  exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $user = isset($_POST['user']) ? $_POST['user'] : '';
  $pass = isset($_POST['pass']) ? $_POST['pass'] : '';
  if (login_user($user, $pass)) {
    $_SESSION['user'] = $user;
    $_SESSION['logged'] = true;
    header('Location: edit.php');
    exit;
  } else {
    $error = '登入失敗';
  }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="robots" content="noindex, nofollow">
  <meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1">
  <title>登入</title>
</head>
<body>
  <h1>登入</h1>
  <?php if ($error): ?><p class="error"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>
  <form method="post">
    <label>帳號：<input name="user" required></label>
    <label>密碼：<input name="pass" type="password" required></label>
    <button type="submit">登入</button>
  </form>
</body>
</html>
