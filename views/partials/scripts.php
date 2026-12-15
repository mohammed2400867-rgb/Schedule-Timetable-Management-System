<script>
  window.__BASE_URL__ = <?= json_encode(baseUrl(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
  window.__CURRENT_USER__ = <?= json_encode($user ?? null, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
  window.__UNI_HOURS__ = <?= json_encode(['start' => UNI_START_TIME, 'end' => UNI_END_TIME], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
</script>
<script src="<?= e(assetUrl('/public/js/config.js')) ?>"></script>
<script src="<?= e(assetUrl('/public/js/api.js')) ?>"></script>
<script src="<?= e(assetUrl('/public/js/auth.js')) ?>"></script>
<script src="<?= e(assetUrl('/public/js/app.js')) ?>"></script>
