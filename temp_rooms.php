<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $roomId = isset($_POST['room_id']) ? (int)$_POST['room_id'] : 0;

    if ($action === 'create') {
        $roomNumber = isset($_POST['room_number']) ? (int)$_POST['room_number'] : 0;
        $floor = isset($_POST['floor']) ? (int)$_POST['floor'] : 0;
        $roomType = trim((string)($_POST['room_type'] ?? ''));
        $roomStatus = trim((string)($_POST['room_status'] ?? ''));
        $price = isset($_POST['cost_per_day']) ? (float)$_POST['cost_per_day'] : -1;

        if ($roomId <= 0 || $roomNumber <= 0 || $floor <= 0 || $roomType === '' || $roomStatus === '' || $price < 0) {
            $message = 'Заполните корректно все поля для добавления.';
        } else {
            $stmtCreate = $conn->prepare("
                INSERT INTO temp_rooms (room_id, room_number, floor, room_type, room_status, cost_per_day)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmtCreate->bind_param('iiissd', $roomId, $roomNumber, $floor, $roomType, $roomStatus, $price);
            if ($stmtCreate->execute()) {
                $message = 'Новая запись добавлена в список.';
            } else {
                $message = 'Не удалось добавить: возможно, такой ID уже существует.';
            }
        }
    } elseif ($action === 'update') {
        $newRoomId = isset($_POST['new_room_id']) ? (int)$_POST['new_room_id'] : 0;
        $roomNumber = isset($_POST['room_number']) ? (int)$_POST['room_number'] : 0;
        $floor = isset($_POST['floor']) ? (int)$_POST['floor'] : 0;
        $roomType = trim((string)($_POST['room_type'] ?? ''));
        $status = trim((string)($_POST['room_status'] ?? ''));
        $price = isset($_POST['cost_per_day']) ? (float)$_POST['cost_per_day'] : -1;

        if ($roomId <= 0 || $newRoomId <= 0 || $roomNumber <= 0 || $floor <= 0 || $roomType === '' || $status === '' || $price < 0) {
            $message = 'Заполните корректно все поля для обновления.';
        } else {
            $stmt = $conn->prepare("
                UPDATE temp_rooms
                SET room_id = ?, room_number = ?, floor = ?, room_type = ?, room_status = ?, cost_per_day = ?
                WHERE room_id = ?
            ");
            $stmt->bind_param('iiissdi', $newRoomId, $roomNumber, $floor, $roomType, $status, $price, $roomId);
            if ($stmt->execute()) {
                $message = 'Запись обновлена.';
            } else {
                $message = 'Не удалось обновить запись.';
            }
        }
    } elseif ($action === 'delete') {
        $stmt = $conn->prepare("DELETE FROM temp_rooms WHERE room_id = ?");
        $stmt->bind_param('i', $roomId);
        $stmt->execute();
        $message = 'Запись удалена из временной таблицы.';
    } elseif ($action === 'clear') {
        $conn->query("TRUNCATE TABLE temp_rooms");
        $message = 'Временная таблица очищена.';
    }
}

$rows = $conn->query("SELECT * FROM temp_rooms ORDER BY room_id")->fetch_all(MYSQLI_ASSOC);
$availableStatuses = $conn->query("SELECT name_status FROM room_statuses ORDER BY name_status")->fetch_all(MYSQLI_ASSOC);
$availableTypes = $conn->query("SELECT name FROM room_types ORDER BY name")->fetch_all(MYSQLI_ASSOC);
$statusNames = [];
foreach ($availableStatuses as $statusRow) {
    $statusNames[] = (string)$statusRow['name_status'];
}

$pageTitle = 'Управление номерами';
require __DIR__ . '/includes/header.php';
?>
<h1>Управление номерами</h1>
<p>Раздел для обновления, удаления и просмотра добавленных записей.</p>
<p><b>Допустимые статусы:</b>
  <?php if ($availableStatuses): ?>
    <?= h(implode(', ', $statusNames)) ?>
  <?php else: ?>
    статусы не найдены в справочнике.
  <?php endif; ?>
</p>
<?php if ($message): ?><div class="msg"><?= h($message) ?></div><?php endif; ?>

<h2>Добавление новой записи</h2>
<form method="post">
  <input type="hidden" name="action" value="create">
  <label>ID:</label>
  <input type="number" name="room_id" min="1" required>
  <label>Номер:</label>
  <input type="number" name="room_number" min="1" required>
  <label>Этаж:</label>
  <input type="number" name="floor" min="1" required>
  <label>Тип:</label>
  <select name="room_type" required>
    <?php foreach ($availableTypes as $typeRow): ?>
      <?php $typeName = (string)$typeRow['name']; ?>
      <option value="<?= h($typeName) ?>"><?= h($typeName) ?></option>
    <?php endforeach; ?>
  </select>
  <label>Статус:</label>
  <select name="room_status" required>
    <?php foreach ($availableStatuses as $statusRow): ?>
      <?php $statusName = (string)$statusRow['name_status']; ?>
      <option value="<?= h($statusName) ?>"><?= h($statusName) ?></option>
    <?php endforeach; ?>
  </select>
  <label>Цена:</label>
  <input type="number" step="0.01" min="0" name="cost_per_day" required>
  <button type="submit">Добавить в список</button>
</form>

<table>
  <thead>
    <tr>
      <th>ID</th><th>Номер</th><th>Этаж</th><th>Тип</th><th>Статус</th><th>Цена</th><th>Действия</th>
    </tr>
  </thead>
  <tbody>
    <?php if (!$rows): ?>
      <tr><td colspan="7">Список пока пустой.</td></tr>
    <?php else: foreach ($rows as $r): ?>
      <tr>
        <td><?= (int)$r['room_id'] ?></td>
        <td><?= (int)$r['room_number'] ?></td>
        <td><?= (int)$r['floor'] ?></td>
        <td><?= h($r['room_type']) ?></td>
        <td><?= h($r['room_status']) ?></td>
        <td><?= h(number_format((float)$r['cost_per_day'], 2, ',', ' ')) ?></td>
        <td>
          <form class="inline" method="post">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="room_id" value="<?= (int)$r['room_id'] ?>">
            <button type="submit">Удалить</button>
          </form>
        </td>
      </tr>
      <tr>
        <td colspan="7">
          <form method="post">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="room_id" value="<?= (int)$r['room_id'] ?>">
            Новый ID:
            <input type="number" name="new_room_id" min="1" value="<?= (int)$r['room_id'] ?>" required>
            Номер:
            <input type="number" name="room_number" min="1" value="<?= (int)$r['room_number'] ?>" required>
            Этаж:
            <input type="number" name="floor" min="1" value="<?= (int)$r['floor'] ?>" required>
            Тип:
            <select name="room_type" required>
              <?php foreach ($availableTypes as $typeRow): ?>
                <?php $typeName = (string)$typeRow['name']; ?>
                <option value="<?= h($typeName) ?>" <?= $typeName === (string)$r['room_type'] ? 'selected' : '' ?>>
                  <?= h($typeName) ?>
                </option>
              <?php endforeach; ?>
            </select>
            Новый статус:
            <select name="room_status" required>
              <?php foreach ($availableStatuses as $statusRow): ?>
                <?php $statusName = (string)$statusRow['name_status']; ?>
                <option value="<?= h($statusName) ?>" <?= $statusName === (string)$r['room_status'] ? 'selected' : '' ?>>
                  <?= h($statusName) ?>
                </option>
              <?php endforeach; ?>
            </select>
            Новая цена:
            <input type="number" step="0.01" min="0" name="cost_per_day" value="<?= h((string)$r['cost_per_day']) ?>" required>
            <button type="submit">Обновить запись</button>
          </form>
        </td>
      </tr>
    <?php endforeach; endif; ?>
  </tbody>
</table>

<form method="post">
  <input type="hidden" name="action" value="clear">
  <button type="submit">Очистить список</button>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
