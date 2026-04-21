<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

if (!isAuth()) {
    header('Location: /site4/login.php');
    exit;
}

$phone = (string)$_SESSION['user_phone'];
$stmt = $conn->prepare("SELECT phone_number, name_client, email, birthday FROM clients WHERE phone_number = ?");
$stmt->bind_param('s', $phone);
$stmt->execute();
$client = $stmt->get_result()->fetch_assoc();

$resSql = "
  SELECT reservation_id, check_in, departure, guest_count, cost, reservation_date
  FROM reservations
  WHERE phone_number = ?
  ORDER BY reservation_id DESC
";
$resStmt = $conn->prepare($resSql);
$resStmt->bind_param('s', $phone);
$resStmt->execute();
$reservations = $resStmt->get_result()->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Личный кабинет';
require __DIR__ . '/includes/header.php';
?>
<h1>Личный кабинет</h1>
<?php if ($client): ?>
  <p><b>Имя:</b> <?= h($client['name_client']) ?></p>
  <p><b>Телефон:</b> <?= h($client['phone_number']) ?></p>
  <p><b>Email:</b> <?= h($client['email']) ?></p>
<?php endif; ?>

<h2>История бронирований</h2>
<table>
  <thead><tr><th>ID</th><th>Заезд</th><th>Выезд</th><th>Гостей</th><th>Стоимость</th></tr></thead>
  <tbody>
    <?php if (!$reservations): ?>
      <tr><td colspan="5">Бронирований нет.</td></tr>
    <?php else: foreach ($reservations as $r): ?>
      <tr>
        <td><?= (int)$r['reservation_id'] ?></td>
        <td><?= h((string)$r['check_in']) ?></td>
        <td><?= h((string)$r['departure']) ?></td>
        <td><?= (int)$r['guest_count'] ?></td>
        <td><?= h(number_format((float)$r['cost'], 2, ',', ' ')) ?></td>
      </tr>
    <?php endforeach; endif; ?>
  </tbody>
</table>
<?php require __DIR__ . '/includes/footer.php'; ?>
