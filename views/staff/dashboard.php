<?php $myBranch = find_by($data['branches'], 'id', (string) $staffBranch); ?>
<div class="section-heading compact">
    <div><p class="eyebrow"><span></span>Panel staff</p><h1>Ringkasan</h1><p><?= e($myBranch ? brand_name($myBranch['name']) . ' · ' . $myBranch['location'] : 'SAZAGLAMP') ?></p></div>
</div>
<?php require __DIR__ . '/../shared/panel/dashboard-content.php'; ?>