</main>
<?php $footer_text = get_setting('footer_text', ''); if ($footer_text): ?>
<footer style="text-align:center;padding:1.25rem;font-size:12px;color:#a8a29e;border-top:1px solid var(--border);margin-top:2rem">
  <?= h($footer_text) ?>
</footer>
<?php endif; ?>
<div class="toast-container" id="toastContainer"></div>
<?php if (!empty($page_scripts)) echo $page_scripts; ?>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
