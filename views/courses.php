<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/partials/head.php'; ?>
  <meta name="description" content="Add and manage academic courses in the scheduling system." />
</head>
<body>
<?php
$pageIcon = '📖';
$singularLabel = 'Course';
$pluralLabel = 'Courses';
$countLabel = 'courses';
$subtitle = 'Add, view and remove courses.';
$formSubtitle = 'Enter the course code and full name.';
$headers = ['Course Code', 'Course Name'];
require __DIR__ . '/partials/manage-layout.php';
require __DIR__ . '/partials/scripts.php';
?>
<script src="<?= e(url('/public/js/manage.js')) ?>"></script>
<script>
  initManagePage({
    activePage: 'courses',
    endpoint: '/api/courses',
    entityName: 'Course',
    fields: [
      { name: 'code', label: 'Course Code', placeholder: 'e.g. BSCS' },
      { name: 'name', label: 'Course Name', placeholder: 'e.g. Bachelor of Science in Computer Science' },
    ],
    columns: [
      { label: 'Course Code', render: i => `<span class="badge badge-green">${escHtml(i.code)}</span>` },
      { label: 'Course Name', render: i => escHtml(i.name) },
    ],
  });
</script>
</body>
</html>
