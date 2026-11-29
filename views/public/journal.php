<?php intro('Jurnal SAZAGLAMP', 'Bekal sebelum berangkat.', 'Panduan memilih tempat menginap dan menyiapkan perjalanan glampingmu.'); ?>
<section class="wrap section"><div class="cards"><?php foreach ($data['articles'] as $entry): if ($entry['status'] === 'published') journal_card($entry); endforeach; ?></div></section>
