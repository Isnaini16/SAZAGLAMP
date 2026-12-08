<div class="section-heading compact">
       <div><p class="eyebrow"><span></span>Panel <?= e($role) ?></p><h1><?= e($tabs[$tab][0]) ?></h1><p><?= e('SAZAGLAMP · ' . $activeBranchLabel) ?></p></div>
    <?php if (isset($recordNames[$tab])): ?><a class="button" href="<?= e(panel_url($tab, $role, ['form' => 'add'])) ?>#form-panel">Tambah <?= e($recordNames[$tab]) ?> <span aria-hidden="true">+</span></a><?php endif; ?>
</div>
