<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$message = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string)($_POST['email'] ?? ''));
    $text = trim((string)($_POST['message'] ?? ''));
    if ($email === '' || $text === '') {
        $error = 'Заполните все поля.';
    } else {
        $message = 'Сообщение принято.';
    }
}

$pageTitle = 'Контакты';
require __DIR__ . '/includes/header.php';
?>
<h1>Контакты</h1>
<?php if ($message): ?><div class="msg"><?= h($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="err"><?= h($error) ?></div><?php endif; ?>
<form method="post">
  <label>Email</label><br>
  <input type="email" name="email" required><br>
  <label>Сообщение</label><br>
  <textarea name="message" rows="5" required></textarea><br>
  <button type="submit">Отправить</button>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
