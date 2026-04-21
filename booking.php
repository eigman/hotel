<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

if (!isAuth()) {
    header('Location: /site4/login.php');
    exit;
}

$message = '';
$error = '';

if (isset($_GET['remove'])) {
    $removeId = (int)$_GET['remove'];
    $_SESSION['booking_cart'] = array_values(array_filter(
        $_SESSION['booking_cart'],
        static function ($id) use ($removeId) {
            return (int)$id !== $removeId;
        }
    ));
    header('Location: /site4/booking.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'checkout') {
    $checkIn = trim((string)($_POST['check_in'] ?? ''));
    $departure = trim((string)($_POST['departure'] ?? ''));
    $guests = isset($_POST['guest_count']) ? (int)$_POST['guest_count'] : 1;
    $note = trim((string)($_POST['note'] ?? ''));

    if ($checkIn === '' || $departure === '') {
        $error = 'Выберите даты заезда и выезда.';
    } elseif (strtotime($checkIn) === false || strtotime($departure) === false || strtotime($checkIn) >= strtotime($departure)) {
        $error = 'Период бронирования задан некорректно.';
    } elseif (count($_SESSION['booking_cart']) === 0) {
        $error = 'Список брони пуст.';
    } else {
        $checkInDb = date('Y-m-d H:i:s', strtotime(str_replace('T', ' ', $checkIn)));
        $departureDb = date('Y-m-d H:i:s', strtotime(str_replace('T', ' ', $departure)));
        $dateStart = date('Y-m-d', strtotime($checkIn));
        $dateEnd = date('Y-m-d', strtotime($departure . ' -1 day'));

        $roomsData = [];
        $totalCost = 0.0;

        foreach ($_SESSION['booking_cart'] as $roomId) {
            $roomId = (int)$roomId;
            $stmtRoom = $conn->prepare("
                SELECT r.room_id, r.room_number, rt.cost_per_day
                FROM rooms r
                JOIN room_types rt ON rt.type_id = r.type_id
                WHERE r.room_id = ?
                LIMIT 1
            ");
            $stmtRoom->bind_param('i', $roomId);
            $stmtRoom->execute();
            $room = $stmtRoom->get_result()->fetch_assoc();

            if (!$room) {
                $error = 'Один из номеров не найден.';
                break;
            }

            $stmtBusy = $conn->prepare("
                SELECT COUNT(*) AS cnt
                FROM schedules
                WHERE room_id = ?
                  AND schedule_date BETWEEN ? AND ?
            ");
            $stmtBusy->bind_param('iss', $roomId, $dateStart, $dateEnd);
            $stmtBusy->execute();
            $busyRow = $stmtBusy->get_result()->fetch_assoc();
            if ((int)$busyRow['cnt'] > 0) {
                $error = 'Номер ' . (int)$room['room_number'] . ' уже занят на выбранные даты.';
                break;
            }

            $days = max(1, (int)round((strtotime($departure) - strtotime($checkIn)) / 86400));
            $roomCost = (float)$room['cost_per_day'] * $days;
            $totalCost += $roomCost;
            $roomsData[] = $room;
        }

        if ($error === '') {
            $phone = (string)$_SESSION['user_phone'];
            $reservationDate = date('Y-m-d H:i:s');

            $stmtRes = $conn->prepare("
                INSERT INTO reservations (check_in, departure, guest_count, cost, note, reservation_date, phone_number, state_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, 1)
            ");
            $stmtRes->bind_param('ssidsss', $checkInDb, $departureDb, $guests, $totalCost, $note, $reservationDate, $phone);
            $stmtRes->execute();
            $reservationId = (int)$conn->insert_id;

            foreach ($roomsData as $room) {
                $roomId = (int)$room['room_id'];
                $current = $dateStart;
                while (strtotime($current) <= strtotime($dateEnd)) {
                    $stmtSch = $conn->prepare("
                        INSERT INTO schedules (schedule_date, room_id, reservation_id)
                        VALUES (?, ?, ?)
                    ");
                    $stmtSch->bind_param('sii', $current, $roomId, $reservationId);
                    $stmtSch->execute();
                    $current = date('Y-m-d', strtotime($current . ' +1 day'));
                }
            }

            $_SESSION['booking_cart'] = [];
            $message = 'Бронирование оформлено успешно.';
        }
    }
}

$cartItems = [];
if (count($_SESSION['booking_cart']) > 0) {
    $ids = array_map('intval', $_SESSION['booking_cart']);
    $in = implode(',', $ids);
    $cartItems = $conn->query("
        SELECT r.room_id, r.room_number, r.floor, rt.name AS type_name, rt.cost_per_day
        FROM rooms r
        JOIN room_types rt ON rt.type_id = r.type_id
        WHERE r.room_id IN ($in)
        ORDER BY r.room_id
    ")->fetch_all(MYSQLI_ASSOC);
}

$pageTitle = 'Бронь';
require __DIR__ . '/includes/header.php';
?>
<h1>Бронь</h1>
<?php if ($message): ?><div class="msg"><?= h($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="err"><?= h($error) ?></div><?php endif; ?>

<h2>Выбранные номера</h2>
<table>
  <thead><tr><th>ID</th><th>Номер</th><th>Этаж</th><th>Тип</th><th>Цена</th><th></th></tr></thead>
  <tbody>
    <?php if (!$cartItems): ?>
      <tr><td colspan="6">Список брони пуст.</td></tr>
    <?php else: foreach ($cartItems as $item): ?>
      <tr>
        <td><?= (int)$item['room_id'] ?></td>
        <td><?= (int)$item['room_number'] ?></td>
        <td><?= (int)$item['floor'] ?></td>
        <td><?= h($item['type_name']) ?></td>
        <td><?= h(number_format((float)$item['cost_per_day'], 2, ',', ' ')) ?></td>
        <td><a href="/site4/booking.php?remove=<?= (int)$item['room_id'] ?>">Убрать</a></td>
      </tr>
    <?php endforeach; endif; ?>
  </tbody>
</table>

<h2>Оформление</h2>
<form method="post">
  <input type="hidden" name="action" value="checkout">
  <label>Дата заезда</label><br>
  <input type="datetime-local" name="check_in" required><br>
  <label>Дата выезда</label><br>
  <input type="datetime-local" name="departure" required><br>
  <label>Количество гостей</label><br>
  <input type="number" name="guest_count" min="1" value="1" required><br>
  <label>Комментарий</label><br>
  <textarea name="note" rows="3"></textarea><br>
  <button type="submit">Оформить бронирование</button>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
