</main>
<?php if (Auth::check()): ?>
<?php $user = $user ?? Auth::user(); ?>
<?php if (!Auth::isReadOnly()): ?>
<footer class="app-footer">
    <span><?= APP_NAME ?> &copy; <?= date('Y') ?></span>
    <?php if (defined('APP_BUILD')): ?><span class="app-build" title="Версия для проверки заливки"><?= APP_BUILD ?></span><?php endif; ?>
</footer>
<?php endif; ?>
<?php endif; ?>

<div id="lightbox" class="lightbox" aria-hidden="true">
    <img id="lightboxImg" src="" alt="">
</div>

<script src="<?= APP_URL ?>/assets/js/app.js?v=18"></script>
</body>
</html>
