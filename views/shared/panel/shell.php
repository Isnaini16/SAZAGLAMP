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
                <div class="ops-workspace"><span class="avatar"><?= e(mb_strtoupper(mb_substr($authUser['name'], 0, 2))) ?></span><div><b><?= e($authUser['name']) ?></b><small><?= e($activeBranchLabel) ?></small></div></div>
        <?php $branchPeriod = in_array($tab, ['dashboard', 'reports'], true) ? ['from' => $period['from_key'], 'to' => $period['to_key']] : []; ?>
        <div class="branch-switch" style="margin:10px 0 4px">
            <label for="branch-switch" style="display:block;font-size:.78rem;color:#c8d7c4;margin-bottom:4px">Cabang aktif</label>
            <select id="branch-switch" aria-label="Pilih cabang aktif" style="width:100%;padding:9px 10px;background:#274438;color:#fff;border:1px solid #3c5548;border-radius:8px;font:inherit" onchange="if (this.value) { window.location.href = this.value; }">
                <option value="<?= e(panel_url($tab, $role, ['cabang' => 0] + $branchPeriod)) ?>" <?= $activeBranch === 0 ? 'selected' : '' ?>>Semua cabang</option>
                <?php foreach ($branchOptions as $branchId => $branchName): ?>
                    <option value="<?= e(panel_url($tab, $role, ['cabang' => (int) $branchId] + $branchPeriod)) ?>" <?= $activeBranch === (int) $branchId ? 'selected' : '' ?>><?= e($branchName) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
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
