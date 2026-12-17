<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/partials/head.php'; ?>
  <meta name="description" content="Add and manage academic courses under each faculty." />
</head>
<body>
<?php
$pageIcon = '📚';
$singularLabel = 'Course';
$pluralLabel = 'Courses';
$countLabel = 'courses';
$subtitle = 'Add, view and remove courses belonging to each faculty.';
$formSubtitle = 'Select the faculty, then enter the course code and name.';
$headers = ['Course Code', 'Course Name', 'Faculty'];
require __DIR__ . '/partials/manage-layout.php';
require __DIR__ . '/partials/scripts.php';
$facultyOptions = array_map(fn($f) => ['value' => $f['id'], 'label' => "{$f['code']} — {$f['name']}"], $faculties ?? []);
?>
<script src="<?= e(assetUrl('/public/js/manage.js')) ?>"></script>
<script>
  initManagePage({
    activePage: 'courses',
    endpoint: '/api/courses',
    entityName: 'Course',
    fields: [
      {
        name: 'facultyId',
        label: 'Faculty',
        type: 'select',
        placeholder: '— Select Faculty —',
        options: <?= json_encode($facultyOptions, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,
      },
      { name: 'code', label: 'Course Code', placeholder: 'e.g. CS 201' },
      { name: 'name', label: 'Course Name', placeholder: 'e.g. Data Structures' },
    ],
    columns: [
      { label: 'Course Code', render: i => `<span class="badge badge-teal">${escHtml(i.code)}</span>` },
      { label: 'Course Name', render: i => escHtml(i.name) },
      { label: 'Faculty',     render: i => `<span class="badge badge-purple">${escHtml(i.facultyName || '—')}</span>` },
    ],
  });
</script>
</body>
</html>
