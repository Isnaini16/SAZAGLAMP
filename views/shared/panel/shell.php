<?php
require __DIR__ . '/../../../includes/panel-state.php';

$panelViews = [
    'dashboard' => $role === 'admin' ? '../../admin/dashboard.php' : '../../staff/dashboard.php',
    'reports' => 'statistics.php',
    'users' => '../../admin/accounts.php',
    'activity' => '../../admin/activity-log.php',
];
$panelView = $panelViews[$tab] ?? 'operations.php';
?>
<div class="ops">
    <aside class="ops-side">
        <?php brand(); ?>
        <div class="ops-workspace"><span class="avatar"><?= $role === 'admin' ? 'AD' : 'ST' ?></span><div><b><?= e(ucfirst($role)) ?></b><small><?= $role === 'admin' ? 'Semua cabang' : 'SAZAGLAMP Highland' ?></small></div></div>
        <nav class="ops-nav" aria-label="Panel pengelola">
            <?php foreach ($tabs as $key => [$label, $icon]): ?><a href="<?= e(panel_url($key, $role)) ?>" <?= $tab === $key ? 'aria-current="page"' : '' ?>><span aria-hidden="true"><?= e($icon) ?></span><?= e($label) ?></a><?php endforeach; ?>
        </nav>
                <div class="ops-exit"><a href="<?= e(url()) ?>">← Ke situs publik</a><a href="<?= e(url('home', ['action' => 'logout'])) ?>">Keluar</a></div>
    </aside>
    <div class="ops-main">
        <header class="ops-header"><span>SAZAGLAMP <span aria-hidden="true">/</span> <?= e(ucfirst($role)) ?></span></header>
                <div class="ops-content stack">
            <?php if ($flash = flash_pull()): ?><p class="flash flash-<?= e($flash['type']) ?>" role="status"><strong><?= e($flash['message']) ?></strong></p><?php endif; ?>
            <?php require __DIR__ . '/' . $panelView; ?>
        </div>
    </div>
</div>
