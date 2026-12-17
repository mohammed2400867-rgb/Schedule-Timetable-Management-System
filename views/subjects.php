<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/partials/head.php'; ?>
  <meta name="description" content="Add and manage academic subjects in the scheduling system." />
</head>
<body>
<?php
$pageIcon = '📚';
$singularLabel = 'Subject';
$pluralLabel = 'Subjects';
$countLabel = 'subjects';
$subtitle = 'Add, view and remove academic subjects.';
$formSubtitle = 'Enter the subject code and description below.';
$headers = ['Subject Code', 'Description'];
require __DIR__ . '/partials/manage-layout.php';
require __DIR__ . '/partials/scripts.php';
?>
<script src="<?= e(url('/public/js/manage.js')) ?>"></script>
<script>
  initManagePage({
    activePage: 'subjects',
    endpoint: '/api/subjects',
    entityName: 'Subject',
    fields: [
      { name: 'code',        label: 'Subject Code',        placeholder: 'e.g. CS101' },
      { name: 'description', label: 'Subject Description', placeholder: 'e.g. Introduction to Computer Science' },
    ],
    columns: [
      { label: 'Subject Code', render: i => `<span class="badge badge-teal">${escHtml(i.code)}</span>` },
      { label: 'Description',  render: i => escHtml(i.description) },
    ],
  });
</script>
</body>
</html>
