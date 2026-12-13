<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/partials/head.php'; ?>
  <meta name="description" content="Add and manage class time slots for scheduling." />
</head>
<body>
<?php
$pageIcon = '⏰';
$singularLabel = 'Time Slot';
$pluralLabel = 'Time Slots';
$countLabel = 'time slots';
$subtitle = 'Define class start and end time slots.';
$formSubtitle = 'Enter the start and end time for a class slot.';
$headers = ['Start Time', 'End Time', 'Duration'];
require __DIR__ . '/partials/manage-layout.php';
require __DIR__ . '/partials/scripts.php';
?>
<script src="<?= e(url('/public/js/manage.js')) ?>"></script>
<script>
  function calcDuration(s, e) {
    if (!s || !e) return '';
    const [sh, sm] = s.split(':').map(Number);
    const [eh, em] = e.split(':').map(Number);
    const diff = (eh * 60 + em) - (sh * 60 + sm);
    if (diff <= 0) return '—';
    return diff + ' min';
  }

  initManagePage({
    activePage: 'times',
    endpoint: '/api/times',
    entityName: 'Time Slot',
    fields: [
      { name: 'startTime', label: 'Start Time', type: 'time', placeholder: '' },
      { name: 'endTime',   label: 'End Time',   type: 'time', placeholder: '' },
    ],
    validate(data) {
      if (data.endTime <= data.startTime) return 'End time must be after start time.';
      return null;
    },
    columns: [
      { label: 'Start Time', render: i => `<span class="badge badge-teal">🕐 ${formatTime(i.startTime)}</span>` },
      { label: 'End Time',   render: i => `<span class="badge badge-purple">🕐 ${formatTime(i.endTime)}</span>` },
      { label: 'Duration',   render: i => `<span class="badge badge-green">${calcDuration(i.startTime, i.endTime)}</span>` },
    ],
  });
</script>
</body>
</html>
