<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $author = trim((string)($_POST['author_name'] ?? ''));
    $text = trim((string)($_POST['message'] ?? ''));

    if ($author === '' || $text === '') {
        $error = 'Заполните имя и сообщение.';
    } else {
        $stmt = $conn->prepare("INSERT INTO guestbook (author_name, message) VALUES (?, ?)");
        $stmt->bind_param('ss', $author, $text);
        if ($stmt->execute()) {
            $message = 'Сообщение добавлено.';
        } else {
            $error = 'Не удалось сохранить сообщение.';
        }
    }
}

$entries = $conn->query("SELECT id, author_name, message, created_at FROM guestbook ORDER BY id DESC")->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Гостевая';
require __DIR__ . '/includes/header.php';
?>
<h1>Гостевая</h1>
<?php if ($message): ?><div class="msg"><?= h($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="err"><?= h($error) ?></div><?php endif; ?>

<form method="post">
  <label>Имя</label><br>
  <input type="text" name="author_name" required><br>
  <label>Сообщение</label><br>
  <textarea name="message" rows="4" required></textarea><br>
  <button type="submit">Оставить сообщение</button>
</form>

<h2>Сообщения</h2>
<?php if (!$entries): ?>
  <p>Пока нет записей.</p>
<?php else: ?>
  <?php foreach ($entries as $entry): ?>
    <div class="card">
      <p><b><?= h($entry['author_name']) ?></b> · <?= h($entry['created_at']) ?></p>
      <p><?= nl2br(h($entry['message'])) ?></p>
    </div>
  <?php endforeach; ?>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
