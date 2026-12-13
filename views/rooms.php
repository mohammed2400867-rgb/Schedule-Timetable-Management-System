<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/partials/head.php'; ?>
  <meta name="description" content="Add and manage rooms for class scheduling." />
</head>
<body>
<?php
$pageIcon = '🚪';
$singularLabel = 'Room';
$pluralLabel = 'Rooms';
$countLabel = 'rooms';
$subtitle = 'Add, view and remove classroom rooms.';
$formSubtitle = 'Enter the room number or name.';
$headers = ['Room Number / Name'];
require __DIR__ . '/partials/manage-layout.php';
require __DIR__ . '/partials/scripts.php';
?>
<script src="<?= e(url('/public/js/manage.js')) ?>"></script>
<script>
  initManagePage({
    activePage: 'rooms',
    endpoint: '/api/rooms',
    entityName: 'Room',
    fields: [
      { name: 'number', label: 'Room Number / Name', placeholder: 'e.g. Room 101 or Lab A' },
    ],
    columns: [
      { label: 'Room Number / Name', render: i => `<span class="badge badge-amber">🚪 ${escHtml(i.number)}</span>` },
    ],
  });
</script>
</body>
</html>
