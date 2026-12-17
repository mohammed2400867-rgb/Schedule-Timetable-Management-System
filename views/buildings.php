<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/partials/head.php'; ?>
  <meta name="description" content="Add and manage campus buildings for class scheduling." />
</head>
<body>
<?php
$pageIcon = '🏢';
$singularLabel = 'Building';
$pluralLabel = 'Buildings';
$countLabel = 'buildings';
$subtitle = 'Add, view and remove campus buildings.';
$formSubtitle = 'Enter the building name.';
$headers = ['Building Name'];
require __DIR__ . '/partials/manage-layout.php';
require __DIR__ . '/partials/scripts.php';
?>
<script src="<?= e(assetUrl('/public/js/manage.js')) ?>"></script>
<script>
  initManagePage({
    activePage: 'buildings',
    endpoint: '/api/buildings',
    entityName: 'Building',
    fields: [
      { name: 'name', label: 'Building Name', placeholder: 'e.g. Main Building' },
    ],
    columns: [
      { label: 'Building Name', render: i => `<span class="badge badge-blue">🏢 ${escHtml(i.name)}</span>` },
    ],
  });
</script>
</body>
</html>
