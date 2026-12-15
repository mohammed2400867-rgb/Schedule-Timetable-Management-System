<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/partials/head.php'; ?>
  <meta name="description" content="Add and manage rooms under each campus building." />
</head>
<body>
<?php
$pageIcon = '🚪';
$singularLabel = 'Room';
$pluralLabel = 'Rooms';
$countLabel = 'rooms';
$subtitle = 'Add, view and remove classroom rooms by building.';
$formSubtitle = 'Select the building and enter the room number or name.';
$headers = ['Room Number / Name', 'Building'];
require __DIR__ . '/partials/manage-layout.php';
require __DIR__ . '/partials/scripts.php';
$buildingOptions = array_map(fn($b) => ['value' => $b['id'], 'label' => $b['name']], $buildings ?? []);
?>
<script src="<?= e(assetUrl('/public/js/manage.js')) ?>"></script>
<script>
  initManagePage({
    activePage: 'rooms',
    endpoint: '/api/rooms',
    entityName: 'Room',
    fields: [
      {
        name: 'buildingId',
        label: 'Building',
        type: 'select',
        placeholder: '— Select Building —',
        options: <?= json_encode($buildingOptions, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,
      },
      { name: 'number', label: 'Room Number / Name', placeholder: 'e.g. Room 101 or Lab A' },
    ],
    columns: [
      { label: 'Room Number / Name', render: i => `<span class="badge badge-amber">🚪 ${escHtml(i.number)}</span>` },
      { label: 'Building',           render: i => `<span class="badge badge-blue">🏢 ${escHtml(i.buildingName || '—')}</span>` },
    ],
  });
</script>
</body>
</html>
