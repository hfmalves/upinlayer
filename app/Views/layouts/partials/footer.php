<footer class="ah-footer">
    <span>&copy; <?= date('Y') ?> <?= esc(brand()->name) ?></span>
    <div class="ah-actions">
        <?= $this->include('layouts/partials/legal_links') ?>
        <?php if (brand()->vendorName !== ''): ?>
            <a href="<?= esc(brand()->vendorUrl, 'attr') ?>"><?= esc(brand()->vendorName) ?></a>
        <?php endif ?>
    </div>
</footer>
