<?php
if (!defined('IGD_BOOTSTRAPPED') && PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
?>
</main>
<footer class="site-footer">
    <?php if (in_array($activePage ?? '', ['login', 'informasi'], true)): ?>
        <small>Aplikasi untuk simulasi akademik dengan data sintetis. Bukan untuk pelayanan nyata.</small>
    <?php endif; ?>
    <a href="<?= e(url('informasi')) ?>">Informasi aplikasi</a>
</footer>
<script src="assets/js/app.js" defer></script>
</body>
</html>
