<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string)($_POST['email'] ?? ''));
    $password = trim((string)($_POST['password'] ?? ''));

    $stmt = $conn->prepare("SELECT phone_number, name_client FROM clients WHERE email = ? AND password = ? LIMIT 1");
    $stmt->bind_param('ss', $email, $password);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if ($user) {
        $_SESSION['user_phone'] = $user['phone_number'];
        $_SESSION['user_name'] = $user['name_client'];
        header('Location: /site4/profile.php');
        exit;
    }
    $error = 'Неверный email или пароль.';
}

$pageTitle = 'Вход';
require __DIR__ . '/includes/header.php';
?>
<h1>Вход</h1>
<?php if ($error): ?><div class="err"><?= h($error) ?></div><?php endif; ?>
<form method="post">
  <label>Email</label><br>
  <input type="email" name="email" required><br>
  <label>Пароль</label><br>
  <input type="password" name="password" required><br>
  <button type="submit">Войти</button>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
