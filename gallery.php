<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Галерея';
require __DIR__ . '/includes/header.php';
?>
<h1>Галерея номеров</h1>
<div class="grid">
  <div class="card">
    <img src="/site4/images/room_standard.jpg" alt="Standard" style="width:100%;height:180px;object-fit:cover;">
    <h3>Standard</h3>
    <p>Уютный номер для 1-2 гостей.</p>
  </div>
  <div class="card">
    <img src="/site4/images/room_comfort.jpg" alt="Comfort" style="width:100%;height:180px;object-fit:cover;">
    <h3>Comfort</h3>
    <p>Комфортный номер с расширенным набором услуг.</p>
  </div>
  <div class="card">
    <img src="/site4/images/room_suite.jpg" alt="Suite" style="width:100%;height:180px;object-fit:cover;">
    <h3>Suite</h3>
    <p>Номер повышенной категории.</p>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
