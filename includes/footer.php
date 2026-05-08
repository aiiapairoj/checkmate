<?php
/**
 * File: includes/footer.php
 * Purpose: ปิด <main>, layout, body — load app.js
 */
if (!defined('BASE_URL')) { http_response_code(403); exit; }
?>

  </main>
</div>

<footer class="hidden lg:block max-w-screen-xl mx-auto px-6 py-4 text-center">
  <div class="text-[11px] text-muted-c">
    © <?= date('Y') ?> <?= e(setting('company_name', 'BUGpairoj Group')) ?> • พัฒนาโดย AI Pairoj • เวอร์ชัน <?= e(SITE_VERSION) ?>
  </div>
</footer>

<script src="<?= asset('js/app.js') ?>"></script>
<?php if (!empty($extra_scripts)) foreach ($extra_scripts as $s): ?>
<script src="<?= asset($s) ?>"></script>
<?php endforeach; ?>
</body>
</html>
