<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = trim((string)($_POST['phone_number'] ?? ''));
    $name = trim((string)($_POST['name_client'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $password = trim((string)($_POST['password'] ?? ''));
    $birthday = trim((string)($_POST['birthday'] ?? ''));

    if ($phone === '' || $name === '' || $email === '' || $password === '') {
        $error = 'Заполните обязательные поля.';
    } else {
        // Проверка и нормализация телефона к формату +7XXXXXXXXXX.
        $digits = preg_replace('/\D+/', '', $phone);
        if (!preg_match('/^(7|8)\d{10}$/', (string)$digits)) {
            $error = 'Введите корректный телефон в формате +7XXXXXXXXXX.';
        } else {
            $phone = '+7' . substr((string)$digits, 1);
        }
    }

    if ($error === '') {
        $stmt = $conn->prepare("INSERT INTO clients (phone_number, name_client, email, password, birthday) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param('sssss', $phone, $name, $email, $password, $birthday);
        if ($stmt->execute()) {
            $message = 'Регистрация успешна. Теперь можно войти.';
        } else {
            $error = 'Ошибка регистрации: возможно, телефон или email уже существуют.';
        }
    }
}

$pageTitle = 'Регистрация';
require __DIR__ . '/includes/header.php';
?>
<h1>Регистрация</h1>
<?php if ($message): ?><div class="msg"><?= h($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="err"><?= h($error) ?></div><?php endif; ?>

<form method="post">
  <label>Телефон</label><br>
  <input
    type="tel"
    name="phone_number"
    placeholder="+79991234567"
    pattern="^(\+7|7|8)\d{10}$"
    title="Введите номер в формате +79991234567"
    required
  ><br>
  <label>Имя</label><br>
  <input type="text" name="name_client" required><br>
  <label>Email</label><br>
  <input type="email" name="email" required><br>
  <label>Пароль</label><br>
  <input type="password" name="password" required><br>
  <label>Дата рождения</label><br>
  <input type="date" name="birthday"><br>
  <button type="submit">Зарегистрироваться</button>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
