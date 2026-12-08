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
                <div class="ops-workspace"><span class="avatar"><?= e(mb_strtoupper(mb_substr($authUser['name'], 0, 2))) ?></span><div><b><?= e($authUser['name']) ?></b><small><?= $role === 'admin' ? 'Semua cabang' : e($branchOptions[$staffBranch] ?? 'Cabang') ?></small></div></div>
        <nav class="ops-nav" aria-label="Panel pengelola">
            <?php foreach ($tabs as $key => [$label, $icon]): ?><a href="<?= e(panel_url($key, $role)) ?>" <?= $tab === $key ? 'aria-current="page"' : '' ?>><span aria-hidden="true"><?= e($icon) ?></span><?= e($label) ?></a><?php endforeach; ?>
        </nav>
        <script>
        // Di HP menu digeser ke samping: pastikan menu yang aktif terlihat.
        (function (nav) {
            var active = nav && nav.querySelector('[aria-current]');
            if (active && nav.scrollWidth > nav.clientWidth) {
                nav.scrollLeft = active.offsetLeft - (nav.clientWidth - active.offsetWidth) / 2;
            }
        })(document.querySelector('.ops-nav'));
        </script>
                <div class="ops-exit"><a href="<?= e(url()) ?>">← Ke situs publik</a><form method="post" action="proses/logout.php" style="margin: 0;"><input type="hidden" name="csrf_token" value="<?= e($_SESSION['logout_token']) ?>"><button type="submit">Keluar</button></form></div>
    </aside>
    <div class="ops-main">
        <header class="ops-header"><span>SAZAGLAMP <span aria-hidden="true">/</span> <?= e(ucfirst($role)) ?></span></header>
                <div class="ops-content stack">
            <?php if ($flash = flash_pull()): ?><p class="flash flash-<?= e($flash['type']) ?>" role="status"><strong><?= e($flash['message']) ?></strong></p><?php endif; ?>
            <?php require __DIR__ . '/' . $panelView; ?>
        </div>
    </div>
</div>
