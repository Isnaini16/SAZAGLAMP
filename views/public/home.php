<section class="hero">
    <div class="wrap hero-inner">
        <p class="eyebrow on-dark"><span></span> Glamping di Jawa Tengah</p>
        <h1>Jeda sejenak,<br><em>lebih dekat ke alam.</em></h1>
        <p class="hero-copy">Bangun dengan udara sejuk, habiskan sore di teras, dan temukan penginapan yang pas untuk liburanmu.</p>
        <a class="button lime" href="<?= e(url('destinations')) ?>">Jelajahi Destinasi <span aria-hidden="true">→</span></a>
    </div>
</section>
<div class="wrap booking-bar-wrap">
    <form class="booking-bar" action="index.php" method="get">
        <input type="hidden" name="page" value="destinations">
        <label>Destinasi<select name="branch"><option value="">Semua destinasi</option><?php foreach ($data['branches'] as $item): ?><option value="<?= e($item['slug']) ?>"><?= e(brand_name($item['name'])) ?></option><?php endforeach; ?></select></label>
        <?php dates_fields('', '', $today); ?>
        <button class="button" type="submit">Cari penginapan <span aria-hidden="true">→</span></button>
    </form>
</div>
<section class="section destination-flow" aria-labelledby="destinasi-title">
    <div class="wrap df-heading">
        <p class="df-pill">Destinasi pilihan</p>
        <h2 id="destinasi-title">Mau bangun <em>di mana</em> besok pagi?</h2>
        <p>Dari kabut Dieng hingga hutan pinus Tawangmangu.</p>
    </div>
    <div class="df-stage" aria-roledescription="carousel" aria-label="Destinasi SAZAGLAMP" tabindex="0">
        <?php foreach (array_values($data['branches']) as $index => $item): destination_slide($item, $data['room_types'], $index); endforeach; ?>
    </div>
    <div class="df-controls">
        <button type="button" class="df-arrow" data-dir="-1" aria-label="Destinasi sebelumnya">←</button>
        <a class="df-more" href="<?= e(url('destinations')) ?>">Lihat semua lokasi</a>
        <button type="button" class="df-arrow" data-dir="1" aria-label="Destinasi berikutnya">→</button>
    </div>
    <script>
    (function () {
        var stage = document.querySelector('.df-stage');
        if (!stage) { return; }
        var cards = Array.prototype.slice.call(stage.querySelectorAll('.df-card'));
        var total = cards.length;
        var active = Math.floor((total - 1) / 2);

        function render() {
            var wide = stage.clientWidth;
            var step1 = Math.min(265, wide * 0.30);
            var step2 = Math.min(455, wide * 0.52);
            cards.forEach(function (card, i) {
                var d = i - active;
                if (d > total / 2) { d -= total; }
                if (d < -total / 2) { d += total; }
                var abs = Math.abs(d);
                var x = abs === 0 ? 0 : (abs === 1 ? step1 : step2) * (d < 0 ? -1 : 1);
                var scale = abs === 0 ? 1 : (abs === 1 ? 0.86 : 0.74);
                card.style.transform = 'translate(-50%, -50%) translateX(' + x + 'px) scale(' + scale + ')';
                card.style.zIndex = 10 - abs;
                card.style.opacity = abs > 2 ? 0 : 1;
                card.style.pointerEvents = abs > 2 ? 'none' : '';
                card.classList.toggle('is-active', abs === 0);
                card.setAttribute('aria-hidden', abs === 0 ? 'false' : 'true');
                card.querySelector('.df-button').tabIndex = abs === 0 ? 0 : -1;
            });
        }
        function go(dir) { active = (active + dir + total) % total; render(); }

        stage.classList.add('is-ready');
        render();
        window.addEventListener('resize', render);
        document.querySelectorAll('.df-arrow').forEach(function (button) {
            button.addEventListener('click', function () { go(+button.getAttribute('data-dir')); });
        });
        cards.forEach(function (card, i) {
            card.addEventListener('click', function (event) {
                if (i !== active) { event.preventDefault(); active = i; render(); }
            });
        });
        stage.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowLeft') { go(-1); }
            if (event.key === 'ArrowRight') { go(1); }
        });
        var startX = null;
        stage.addEventListener('touchstart', function (event) { startX = event.touches[0].clientX; }, { passive: true });
        stage.addEventListener('touchend', function (event) {
            if (startX === null) { return; }
            var dx = event.changedTouches[0].clientX - startX;
            if (Math.abs(dx) > 40) { go(dx < 0 ? 1 : -1); }
            startX = null;
        });
    })();
    </script>
</section>
<section class="feature-strip">
    <div class="wrap feature-inner"><div><p class="eyebrow on-dark"><span></span> SAZAGLAMP Stay Protection</p><h2>Rencana bisa berubah.</h2><p>Tambahkan asuransi Rp50.000 per reservasi untuk opsi refund saat mengajukan pembatalan.</p></div><a class="button lime" href="<?= e(url('guide')) ?>#asuransi">Lihat aturan asuransi <span aria-hidden="true">→</span></a></div>
</section>
<section class="wrap section">
    <div class="section-heading"><div><p class="eyebrow"><span></span> Artikel SAZAGLAMP</p><h2>Sebelum berangkat.</h2></div><a class="button outline" href="<?= e(url('articles')) ?>">Buka artikel <span aria-hidden="true">→</span></a></div>
    <div class="journal-spot"><?php foreach (array_values($data['articles']) as $index => $entry): journal_spot($entry, $index === 0); endforeach; ?></div>
</section>
<script>
// Animasi muncul saat di-scroll (hanya tampilan).
(function () {
    if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
    var groups = [
        ['.df-heading', 0], ['.df-stage', 120], ['.df-controls', 200],
        ['.feature-inner > div', 0], ['.feature-inner > .button', 150],
        ['.journal-spot', 0, true]
    ];
    var targets = [];
    groups.forEach(function (group) {
        document.querySelectorAll(group[0]).forEach(function (el) {
            if (group[2]) {
                // Kartu artikel muncul bergantian.
                Array.prototype.forEach.call(el.children, function (child, i) {
                    child.classList.add('reveal');
                    child.style.transitionDelay = (i * 120) + 'ms';
                    targets.push(child);
                });
                var heading = el.parentNode.querySelector('.section-heading');
                if (heading) { heading.classList.add('reveal'); targets.push(heading); }
                return;
            }
            el.classList.add('reveal');
            el.style.transitionDelay = group[1] + 'ms';
            targets.push(el);
        });
    });
    var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                var el = entry.target;
                el.classList.add('is-visible');
                observer.unobserve(el);
                // Setelah selesai, kembalikan ke gaya normal (hover tetap responsif).
                setTimeout(function () {
                    el.classList.remove('reveal', 'is-visible');
                    el.style.transitionDelay = '';
                }, 900 + (parseInt(el.style.transitionDelay, 10) || 0));
            }
        });
    }, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' });
    targets.forEach(function (el) { observer.observe(el); });
})();
</script>
