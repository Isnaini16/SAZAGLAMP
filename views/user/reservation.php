
<?php

// Membuat token keamanan reservasi
if (empty($_SESSION['booking_token'])) {
    $_SESSION['booking_token'] = bin2hex(random_bytes(32));
}

// Mengambil pesan dan input sebelumnya
$bookingError = $_SESSION['booking_error'] ?? '';
$old = $_SESSION['booking_old'] ?? [];

unset($_SESSION['booking_error']);
unset($_SESSION['booking_old']);

// Menentukan kamar dan tanggal yang dipilih
$selectedRoomId = (string) ($old['room_type_id'] ?? $room['id'] ?? '');

$room = find_by(
    $data['room_types'],
    'id',
    $selectedRoomId
);

$checkIn = $old['check_in'] ?? $checkIn;
$checkOut = $old['check_out'] ?? $checkOut;

// Mengambil asuransi aktif dari database
$insuranceResult = mysqli_query(
    $koneksi,
    "SELECT * FROM insurance_plans
     WHERE id = 1 AND is_active = 1"
);

$insurance = mysqli_fetch_assoc($insuranceResult);

?>

<header class="wrap bk-head">
    <p class="eyebrow"><span></span> Reservasi SAZAGLAMP</p>
    <ol class="bk-steps" aria-label="Tahapan reservasi">
        <li class="is-done"><span>✓</span>Pilih kamar</li>
        <li class="is-current" aria-current="step"><span>2</span>Data reservasi</li>
        <li><span>3</span>Pembayaran</li>
        <li><span>4</span>Konfirmasi</li>
    </ol>
</header>

<div class="wrap bk-layout">

    <form method="post" action="proses/booking.php" class="box stack bk-form" id="booking-form">

<?php $cardLocation = $room ? find_by($data['branches'], 'id', (string) $room['branch_id']) : null; ?>
        <div class="pay-room" id="bk-room-card"<?= $room ? '' : ' hidden' ?>>
            <img id="bk-room-photo" src="<?= e($room ? photo($room['branch_id']) : '') ?>" alt="">
            <div>
                <p class="pay-room-kicker">Kamar pilihanmu</p>
                <h2 id="bk-room-name"><?= e($room['name'] ?? '') ?></h2>
                <p class="pay-room-meta" id="bk-room-location"><?= e($cardLocation['location'] ?? '') ?></p>
            </div>
        </div>

        <ul class="pay-perks">
            <li><span class="pay-perk-icon i-card" aria-hidden="true"></span>Kartu menginap digital setelah lunas</li>
            <li><span class="pay-perk-icon i-shield" aria-hidden="true"></span>Opsi refund dengan Stay Protection</li>
            <li><span class="pay-perk-icon i-search" aria-hidden="true"></span>Status bisa dicek kapan saja</li>
        </ul>

        <h2 class="bk-section-title"><span>1</span>Kamar &amp; jadwal</h2>

        <?php if ($bookingError !== ''): ?>

            <div role="alert" style="background: #F3E2DF; color: #A34545; padding: 12px 16px; border-radius: 8px;">
                <?= e($bookingError) ?>
            </div>

        <?php endif; ?>

        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['booking_token']) ?>">

        <label>Tipe kamar

            <select name="room_type_id" required>

                <option value="">Pilih tipe kamar</option>

                <?php foreach ($data['room_types'] as $unit): ?>

                    <?php $location = find_by($data['branches'], 'id', (string) $unit['branch_id']); ?>

                    <option
                        value="<?= e($unit['id']) ?>"
                        data-price="<?= e($unit['price_per_night']) ?>"
                        data-name="<?= e($unit['name']) ?>"
                        data-capacity="<?= e($unit['capacity']) ?>"
                        data-photo="<?= e(photo($unit['branch_id'])) ?>"
                        data-location="<?= e($location['location']) ?>"
                        <?= $selectedRoomId === (string) $unit['id'] ? 'selected' : '' ?>
                    >
                        <?= e($unit['name'] . ' · ' . $location['location']) ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </label>

        <div class="form-grid">

            <?php dates_fields($checkIn, $checkOut, $today); ?>

            <label>Jumlah unit

                <input
                    type="number"
                    name="quantity"
                    min="1"
                    value="<?= e($old['quantity'] ?? 1) ?>"
                    required
                >

            </label>

            <label>Jumlah tamu

                <input
                    type="number"
                    name="guest_count"
                    min="1"
                    value="<?= e($old['guest_count'] ?? 2) ?>"
                    required
                >

            </label>

        </div>

        <!-- INTEGRASI AJAX - ZAHRA -->

        <p
            id="availability-message"
            class="notice"
            role="status"
            aria-live="polite"
        >
            Pilih tipe kamar dan tanggal menginap untuk memeriksa ketersediaan.
        </p>

        <!-- AKHIR INTEGRASI AJAX -->

        <h2 class="bk-section-title"><span>2</span>Data pemesan</h2>

        <label>Nama lengkap

            <input
                name="contact_name"
                maxlength="100"
                autocomplete="name"
                value="<?= e($old['contact_name'] ?? $currentUser['name']) ?>"
                required
            >

        </label>

        <div class="form-grid">

            <label>Email

                <input
                    type="email"
                    name="contact_email"
                    maxlength="150"
                    autocomplete="email"
                    value="<?= e($old['contact_email'] ?? $currentUser['email']) ?>"
                    required
                >

            </label>

            <label>Nomor telepon

                <input
                    type="tel"
                    name="contact_phone"
                    maxlength="20"
                    autocomplete="tel"
                    value="<?= e($old['contact_phone'] ?? $currentUser['phone'] ?? '') ?>"
                    required
                >

            </label>

        </div>

        <?php if ($insurance): ?>

            <h2 class="bk-section-title"><span>3</span>Tambahan untuk menginap</h2>

            <label class="check-card bk-addon">

                <input
                    type="checkbox"
                    name="insurance_plan_id"
                    value="1"
                    data-premium="<?= e($insurance['premium']) ?>"
                    <?= ($old['insurance_plan_id'] ?? '') === '1' ? 'checked' : '' ?>
                >

                <span class="bk-addon-icon" aria-hidden="true"></span>

                <span class="bk-addon-text">

                    <b>Tambahkan SAZAGLAMP Stay Protection</b>

                    <small>

                        <?= e(rupiah($insurance['premium'])) ?> per reservasi.

                        Refund <?= e((float) $insurance['early_refund_percent']) ?>%

                        untuk pembatalan lebih dari

                        <?= e($insurance['full_refund_days']) ?> hari sebelum check-in

                        dan <?= e((float) $insurance['late_refund_percent']) ?>%

                        untuk <?= e($insurance['full_refund_days']) ?> hari atau kurang.

                    </small>

                </span>

                <span class="bk-addon-price"><?= e(rupiah($insurance['premium'])) ?><small>/reservasi</small></span>

            </label>

        <?php endif; ?>

        <button
            class="button full"
            type="submit"
            id="booking-submit"
        >

            Lanjut ke pembayaran <span aria-hidden="true">→</span>

        </button>

    </form>

    <aside class="box sticky bk-summary">

        <p class="bk-summary-title">Ringkasan reservasi</p>

        <div class="bk-dates" aria-hidden="true">
            <div><small>Check-in</small><b id="bk-in">—</b></div>
            <div><small>Check-out</small><b id="bk-out">—</b></div>
        </div>

        <p class="bk-selected-label">Kamar dipilih</p>

        <h2 id="summary-room">

            <?= e($room['name'] ?? 'Pilih kamar') ?>

        </h2>

        <dl class="details">

            <div>
                <dt>Tarif per malam</dt>
                <dd id="summary-price">—</dd>
            </div>

            <div>
                <dt>Durasi × unit</dt>
                <dd id="summary-duration">—</dd>
            </div>

            <div>
                <dt>Ketersediaan</dt>
                <dd id="summary-availability">Belum diperiksa</dd>
            </div>

            <div>
                <dt>Asuransi</dt>
                <dd id="summary-insurance">—</dd>
            </div>

        </dl>

        <div class="total-row">

            <span>Total perkiraan</span>

            <strong id="summary-total">—</strong>

        </div>

        <p id="summary-capacity" role="status"></p>

    </aside>

</div>

<script>

// ==========================================
// INTEGRASI AJAX KETERSEDIAAN KAMAR - ZAHRA
// ==========================================

const bookingForm = document.getElementById('booking-form');

const availabilityMessage =
    document.getElementById('availability-message');

const summaryAvailability =
    document.getElementById('summary-availability');

const submitButton =
    document.getElementById('booking-submit');

const roomSelect =
    bookingForm.elements.room_type_id;

const checkInInput =
    bookingForm.elements.check_in;

const checkOutInput =
    bookingForm.elements.check_out;

// Menyimpan hasil pengecekan stok
let availableStock = null;

let isChecking = false;

let requestController = null;

let requestNumber = 0;

let availabilityState = 'idle';

let availabilityError = '';

// Fungsi format rupiah
function formatRupiah(value) {

    return 'Rp' + Number(value).toLocaleString('id-ID');

}

// Fungsi menghitung durasi
function getNights() {

    const checkIn = checkInInput.value;

    const checkOut = checkOutInput.value;

    return (
        Date.parse(checkOut) -
        Date.parse(checkIn)
    ) / 86400000;

}

// Menampilkan informasi ketersediaan
function showAvailability(message, summary, type) {

    availabilityMessage.textContent = message;

    summaryAvailability.textContent = summary;

    const colors = {

        success: {
            background: '#E2EDDF',
            color: '#346448',
            border: '#78906C'
        },

        error: {
            background: '#F3E2DF',
            color: '#A34545',
            border: '#A34545'
        },

        neutral: {
            background: '#EDF1E7',
            color: '#233D30',
            border: '#78906C'
        }

    };

    const selected = colors[type] || colors.neutral;

    availabilityMessage.style.background =
        selected.background;

    availabilityMessage.style.color =
        selected.color;

    availabilityMessage.style.borderLeftColor =
        selected.border;

    summaryAvailability.style.color =
        selected.color;

}

// Memeriksa input, stok, dan kapasitas
function validateBooking() {

    const selectedRoom =
        roomSelect.options[roomSelect.selectedIndex];

    const capacity =
        Number(selectedRoom.dataset.capacity || 0);

    const quantity =
        Number(bookingForm.elements.quantity.value);

    const guests =
        Number(bookingForm.elements.guest_count.value);

    const nights = getNights();

    const invalidDates =
        !checkInInput.value ||
        !checkOutInput.value ||
        checkInInput.value < <?= json_encode($today) ?> ||
        !Number.isFinite(nights) ||
        nights <= 0 ||
        nights > 90;

    const invalidQuantity =
        !Number.isInteger(quantity) ||
        quantity < 1;

    const invalidGuests =
        !Number.isInteger(guests) ||
        guests < 1;

    const stockExceeded =
        availableStock !== null &&
        quantity > availableStock;

    const capacityExceeded =
        capacity > 0 &&
        guests > capacity * quantity;

    // Menampilkan hasil pemeriksaan stok
    if (isChecking) {

        showAvailability(
            'Sedang memeriksa ketersediaan kamar...',
            'Memeriksa...',
            'neutral'
        );

    } else if (availableStock !== null) {

        if (availableStock === 0) {

            showAvailability(
                'Kamar tidak tersedia pada tanggal yang dipilih.',
                'Habis',
                'error'
            );

        } else if (stockExceeded) {

            showAvailability(
                'Jumlah unit melebihi stok. Maksimal ' +
                availableStock + ' unit tersedia.',
                availableStock + ' unit tersedia',
                'error'
            );

        } else {

            showAvailability(
                'Tersedia ' + availableStock +
                ' unit kamar pada tanggal yang dipilih.',
                availableStock + ' unit tersedia',
                'success'
            );
        }

    } else if (availabilityState === 'error') {

        showAvailability(
            availabilityError,
            'Gagal diperiksa',
            'error'
        );

    } else {

        showAvailability(
            'Pilih tipe kamar dan tanggal menginap yang valid.',
            'Belum diperiksa',
            'neutral'
        );

    }

    // Memeriksa jumlah tamu
    const capacityMessage =
        document.getElementById('summary-capacity');

    capacityMessage.textContent =
        capacityExceeded
            ? 'Jumlah tamu melebihi kapasitas kamar.'
            : '';

    capacityMessage.style.color = '#A34545';

    // Menonaktifkan tombol jika input tidak valid
    // atau stok diketahui tidak mencukupi
    submitButton.disabled =
        isChecking ||
        !roomSelect.value ||
        invalidDates ||
        invalidQuantity ||
        invalidGuests ||
        stockExceeded ||
        capacityExceeded ||
        availableStock === 0;

}

// Fungsi AJAX untuk mengecek ketersediaan
async function checkAvailability() {

    // Membatalkan request lama jika tanggal berubah
    if (requestController) {

        requestController.abort();

    }

    const currentRequest = ++requestNumber;

    availableStock = null;

    isChecking = false;

    availabilityState = 'idle';

    availabilityError = '';

    const roomId = roomSelect.value;

    const checkIn = checkInInput.value;

    const checkOut = checkOutInput.value;

    const nights = getNights();

    // Memastikan parameter sudah lengkap
    if (
        !roomId ||
        !checkIn ||
        !checkOut ||
        checkIn < <?= json_encode($today) ?> ||
        !Number.isFinite(nights) ||
        nights <= 0 ||
        nights > 90
    ) {

        validateBooking();

        return;
    }

    isChecking = true;

    validateBooking();

    // Membuat parameter GET
    const params = new URLSearchParams({

        room_type_id: roomId,

        check_in: checkIn,

        check_out: checkOut

    });

    // Membuat controller untuk request baru
    requestController = new AbortController();

    try {

        // Mengambil data API tanpa refresh halaman
        const response = await fetch(
            'api/availability.php?' + params.toString(),
            {
                method: 'GET',
                cache: 'no-store',
                signal: requestController.signal
            }
        );

        // Mengubah respons JSON menjadi object
        const result = await response.json();

        // Mengabaikan respons dari request lama
        if (currentRequest !== requestNumber) {

            return;

        }

        // Memeriksa hasil respons
        if (!response.ok || !result.success) {

            throw new Error(
                result.message ||
                'Ketersediaan kamar gagal diperiksa.'
            );

        }

        const stock = Number(
            result.data.available_stock
        );

        if (!Number.isInteger(stock) || stock < 0) {

            throw new Error(
                'Data ketersediaan tidak valid.'
            );

        }

        // Menyimpan hasil stok dari API
        availableStock = stock;

        availabilityState = 'success';

    } catch (error) {

        if (
            error.name === 'AbortError' ||
            currentRequest !== requestNumber
        ) {

            return;

        }

        availableStock = null;

        availabilityState = 'error';

        availabilityError =
            'Stok belum dapat diperiksa. ' +
            'Ketersediaan akan diperiksa kembali saat reservasi dikirim.';

    } finally {

        if (currentRequest === requestNumber) {

            isChecking = false;

            validateBooking();

        }

    }

}

// Menghitung estimasi harga secara otomatis
function updateBookingSummary() {

    const selectedRoom =
        roomSelect.options[roomSelect.selectedIndex];

    const price =
        Number(selectedRoom.dataset.price || 0);

    const quantity =
        Number(bookingForm.elements.quantity.value);

    const insurance =
        bookingForm.elements.insurance_plan_id;

    const premium =
        insurance && insurance.checked
            ? Number(insurance.dataset.premium)
            : 0;

    const nights = getNights();

    document.getElementById('summary-room').textContent =
        selectedRoom.dataset.name || 'Pilih kamar';

    document.getElementById('summary-price').textContent =
        roomSelect.value ? formatRupiah(price) : '—';

    document.getElementById('summary-insurance').textContent =
        formatRupiah(premium);

    if (
        roomSelect.value &&
        nights > 0 &&
        Number.isInteger(quantity) &&
        quantity > 0
    ) {

        document.getElementById('summary-duration').textContent =
            nights + ' malam × ' + quantity + ' unit';

        document.getElementById('summary-total').textContent =
            formatRupiah(
                price * nights * quantity + premium
            );

    } else {

        document.getElementById('summary-duration').textContent =
            '—';

        document.getElementById('summary-total').textContent =
            '—';

    }

    validateBooking();

}

// Menjalankan AJAX ketika kamar atau tanggal berubah
roomSelect.addEventListener(
    'change',
    checkAvailability
);

checkInInput.addEventListener(
    'change',
    checkAvailability
);

checkOutInput.addEventListener(
    'change',
    checkAvailability
);

// Memperbarui ringkasan saat input form berubah
bookingForm.addEventListener(
    'input',
    updateBookingSummary
);

bookingForm.addEventListener(
    'change',
    updateBookingSummary
);

// Memeriksa ulang kondisi sebelum mengirim reservasi
bookingForm.addEventListener(
    'submit',
    function (event) {

        validateBooking();

        if (submitButton.disabled) {

            event.preventDefault();

        }

    }
);

// Menampilkan data awal
updateBookingSummary();

checkAvailability();

// ==========================================
// AKHIR INTEGRASI AJAX - ZAHRA
// ==========================================

</script>

<script>
// Kotak tanggal di ringkasan (hanya tampilan, membaca input tanggal yang sudah ada).
(function () {
    var form = document.getElementById('booking-form');
    if (!form) { return; }
    var months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    function pretty(value) {
        if (!value) { return '—'; }
        var p = value.split('-');
        return parseInt(p[2], 10) + ' ' + months[parseInt(p[1], 10) - 1] + ' ' + p[0];
    }
    function sync() {
        document.getElementById('bk-in').textContent = pretty(form.elements.check_in.value);
        document.getElementById('bk-out').textContent = pretty(form.elements.check_out.value);
    }
    var roomSelect = form.elements.room_type_id;
    function syncRoom() {
        var option = roomSelect.options[roomSelect.selectedIndex];
        var card = document.getElementById('bk-room-card');
        if (!option || !option.value) { card.hidden = true; return; }
        card.hidden = false;
        document.getElementById('bk-room-photo').src = option.getAttribute('data-photo');
        document.getElementById('bk-room-name').textContent = option.getAttribute('data-name');
        document.getElementById('bk-room-location').textContent = option.getAttribute('data-location');
    }
    roomSelect.addEventListener('change', syncRoom);
    syncRoom();
    form.elements.check_in.addEventListener('change', sync);
    form.elements.check_out.addEventListener('change', sync);
    sync();
})();
</script>
