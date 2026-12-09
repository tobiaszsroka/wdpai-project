    <script src="/js/theme.js" defer></script>
    <script src="/js/form-validation.js" defer></script>
    <?php foreach ($scripts ?? [] as $script): ?>
        <script src="<?= htmlspecialchars($script, ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <?php endforeach; ?>
</body>
</html>
