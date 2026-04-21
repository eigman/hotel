<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$message = '';
$error = '';

if (isset($_GET['add'])) {
    $roomId = (int)$_GET['add'];
    $sqlAdd = "
        INSERT INTO temp_rooms (room_id, room_number, floor, room_type, room_status, cost_per_day)
        SELECT
            r.room_id, r.room_number, r.floor, rt.name, rs.name_status, rt.cost_per_day
        FROM rooms r
        JOIN room_types rt ON rt.type_id = r.type_id
        JOIN room_statuses rs ON rs.status_id = r.status_id
        WHERE r.room_id = ?
        ON DUPLICATE KEY UPDATE
            room_number = VALUES(room_number),
            floor = VALUES(floor),
            room_type = VALUES(room_type),
            room_status = VALUES(room_status),
            cost_per_day = VALUES(cost_per_day)
    ";
    $stmtAdd = $conn->prepare($sqlAdd);
    $stmtAdd->bind_param('i', $roomId);
    if ($stmtAdd->execute()) {
        $message = 'Номер добавлен.';
    } else {
        $error = 'Не удалось добавить номер.';
    }
}

if (isset($_GET['book'])) {
    $roomId = (int)$_GET['book'];
    if (!isAuth()) {
        header('Location: /site4/login.php');
        exit;
    }
    if (!in_array($roomId, $_SESSION['booking_cart'], true)) {
        $_SESSION['booking_cart'][] = $roomId;
    }
    $message = 'Номер добавлен в бронь.';
}

$selectedType = isset($_GET['type_id']) ? (int)$_GET['type_id'] : 0;
$sort = strtolower($_GET['sort'] ?? 'asc');
$sortSql = $sort === 'desc' ? 'DESC' : 'ASC';

$types = $conn->query("SELECT type_id, name FROM room_types ORDER BY name")->fetch_all(MYSQLI_ASSOC);

$sql = "
    SELECT
      r.room_id,
      r.room_number,
      r.floor,
      rt.name AS type_name,
      rt.capacity,
      rt.cost_per_day,
      rs.name_status,
      r.description_room
    FROM rooms r
    JOIN room_types rt ON rt.type_id = r.type_id
    JOIN room_statuses rs ON rs.status_id = r.status_id
";

if ($selectedType > 0) {
    $sql .= " WHERE r.type_id = ? ";
}
$sql .= " ORDER BY rt.cost_per_day {$sortSql}, r.room_number ASC";

$stmt = $conn->prepare($sql);
if ($selectedType > 0) {
    $stmt->bind_param('i', $selectedType);
}
$stmt->execute();
$rooms = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Главная';
require __DIR__ . '/includes/header.php';
?>

<h1>Главная страница</h1>
<p>Список номеров с фильтрацией и сортировкой по цене.</p>

<?php if ($message): ?><div class="msg"><?= h($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="err"><?= h($error) ?></div><?php endif; ?>

<form method="get">
  <label>Тип номера:</label>
  <select name="type_id">
    <option value="0">Все типы</option>
    <?php foreach ($types as $type): ?>
      <option value="<?= (int)$type['type_id'] ?>" <?= $selectedType === (int)$type['type_id'] ? 'selected' : '' ?>>
        <?= h($type['name']) ?>
      </option>
    <?php endforeach; ?>
  </select>

  <label>Сортировка цены:</label>
  <select name="sort">
    <option value="asc" <?= $sortSql === 'ASC' ? 'selected' : '' ?>>По возрастанию</option>
    <option value="desc" <?= $sortSql === 'DESC' ? 'selected' : '' ?>>По убыванию</option>
  </select>
  <button type="submit">Показать</button>
</form>

<table>
  <thead>
    <tr>
      <th>ID</th><th>Номер</th><th>Этаж</th><th>Тип</th><th>Вместимость</th><th>Цена</th><th>Статус</th><th>Действия</th>
    </tr>
  </thead>
  <tbody>
    <?php if (!$rooms): ?>
      <tr><td colspan="8">Нет данных.</td></tr>
    <?php else: foreach ($rooms as $r): ?>
      <tr>
        <td><?= (int)$r['room_id'] ?></td>
        <td><?= (int)$r['room_number'] ?></td>
        <td><?= (int)$r['floor'] ?></td>
        <td><?= h($r['type_name']) ?></td>
        <td><?= (int)$r['capacity'] ?></td>
        <td><?= h(number_format((float)$r['cost_per_day'], 2, ',', ' ')) ?></td>
        <td><?= h($r['name_status']) ?></td>
        <td>
          <a href="/site4/index.php?add=<?= (int)$r['room_id'] ?>&type_id=<?= $selectedType ?>&sort=<?= strtolower($sortSql) ?>">Добавить</a>
          |
          <a href="/site4/index.php?book=<?= (int)$r['room_id'] ?>&type_id=<?= $selectedType ?>&sort=<?= strtolower($sortSql) ?>">Забронировать</a>
        </td>
      </tr>
    <?php endforeach; endif; ?>
  </tbody>
</table>

<?php require __DIR__ . '/includes/footer.php'; ?>
