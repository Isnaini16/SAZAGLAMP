<section class="box stack">
    <div class="section-heading compact"><h2><?= e($tableHeading ?? ('Daftar ' . strtolower($tabs[$tab][0]))) ?></h2><?php panel_search_box($tab); ?></div>
    <?php panel_table($tab, $headers[$tab], $rows[$tab], $data, $role); ?>
</section>
