<?php $myBranch = $activeBranch ? find_by($data['branches'], 'id', (string) $activeBranch) : null; ?>
<div class="section-heading compact">
    <div><p class="eyebrow"><span></span>Panel staff</p><h1>Ringkasan</h1><p><?= e($myBranch ? brand_name($myBranch['name']) . ' · ' . $myBranch['location'] : 'SAZAGLAMP · Semua cabang') ?></p></div>
</div>
<?php require __DIR__ . '/../shared/panel/dashboard-content.php'; ?>