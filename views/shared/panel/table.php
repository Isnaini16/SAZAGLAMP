<section class="box stack">
    <div class="section-heading compact"><h2><?= e($tableHeading ?? ('Daftar ' . strtolower($tabs[$tab][0]))) ?></h2><label class="search-label">Cari<input type="search" placeholder="Cari dalam tabel" disabled></label></div>
    <?php panel_table($tab, $headers[$tab], $rows[$tab], $data, $role); ?>
</section>
