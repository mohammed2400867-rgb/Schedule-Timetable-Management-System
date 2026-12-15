<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/partials/head.php'; ?>
  <meta name="description" content="Add and manage academic faculties in the scheduling system." />
</head>
<body>
<?php
$pageIcon = '🏛️';
$singularLabel = 'Faculty';
$pluralLabel = 'Faculties';
$countLabel = 'faculties';
$subtitle = 'Add, view and remove academic faculties.';
$formSubtitle = 'Enter the faculty code and full name.';
$headers = ['Faculty Code', 'Faculty Name'];
require __DIR__ . '/partials/manage-layout.php';
require __DIR__ . '/partials/scripts.php';
?>
<script src="<?= e(assetUrl('/public/js/manage.js')) ?>"></script>
<script>
  initManagePage({
    activePage: 'faculties',
    endpoint: '/api/faculties',
    entityName: 'Faculty',
    fields: [
      { name: 'code', label: 'Faculty Code', placeholder: 'e.g. COMP' },
      { name: 'name', label: 'Faculty Name', placeholder: 'e.g. Computer Science' },
    ],
    columns: [
      { label: 'Faculty Code', render: i => `<span class="badge badge-green">${escHtml(i.code)}</span>` },
      { label: 'Faculty Name', render: i => escHtml(i.name) },
    ],
  });
</script>
</body>
</html>
