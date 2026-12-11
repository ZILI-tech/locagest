<?php
/**
 * Gabarit commun : fin du document HTML.
 * Variable facultative : $scriptPage (JavaScript propre à la page, exécuté après Bootstrap).
 */
?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php if (!empty($scriptPage)): ?>
<script>
<?= $scriptPage ?>
</script>
<?php endif; ?>
</body>
</html>
