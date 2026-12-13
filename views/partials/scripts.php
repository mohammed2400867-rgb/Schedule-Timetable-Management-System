<script>
  window.__BASE_URL__ = <?= json_encode(baseUrl(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
  window.__CURRENT_USER__ = <?= json_encode($user ?? null, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
</script>
<script src="<?= e(url('/public/js/config.js')) ?>"></script>
<script src="<?= e(url('/public/js/api.js')) ?>"></script>
<script src="<?= e(url('/public/js/auth.js')) ?>"></script>
<script src="<?= e(url('/public/js/app.js')) ?>"></script>
