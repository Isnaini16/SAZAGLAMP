<?php
declare(strict_types=1);

/**
 * Mencatat aksi pengelola ke tabel activity_logs.
 */
function panel_log(array $authUser, string $action, string $entity, ?int $entityId, ?string $description): void
{
    $stmt = db()->prepare(
        'INSERT INTO activity_logs (user_id, action, entity, entity_id, description, ip_address)
         VALUES (:user_id, :action, :entity, :entity_id, :description, :ip)'
    );
    $stmt->execute([
        'user_id'     => $authUser['id'],
        'action'      => $action,
        'entity'      => $entity,
        'entity_id'   => $entityId,
        'description' => $description,
        'ip'          => $_SERVER['REMOTE_ADDR'] ?? null,
    ]);
}

/**
 * Tambah, ubah, hapus kategori kamar. Hanya admin.
 */
function panel_categories(array $authUser, string $form, int $id): string
{
    if ($authUser['role'] !== 'admin') {
        throw new RuntimeException('Hanya admin yang dapat mengelola kategori kamar.');
    }
    $pdo = db();

    if ($form === 'delete') {
        $stmt = $pdo->prepare('DELETE FROM room_categories WHERE id = :id');
        $stmt->execute(['id' => $id]);
        if ($stmt->rowCount() !== 1) {
            throw new RuntimeException('Kategori tidak ditemukan.');
        }
        panel_log($authUser, 'delete', 'room_categories', $id, null);
        return 'Kategori kamar dihapus.';
    }

    $name = trim((string) ($_POST['name'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    if ($name === '' || mb_strlen($name) > 100) {
        throw new RuntimeException('Nama kategori wajib diisi (maksimal 100 karakter).');
    }

    if ($form === 'add') {
        $stmt = $pdo->prepare('INSERT INTO room_categories (name, description) VALUES (:name, :description)');
        $stmt->execute(['name' => $name, 'description' => $description !== '' ? $description : null]);
        panel_log($authUser, 'create', 'room_categories', (int) $pdo->lastInsertId(), $name);
        return 'Kategori kamar ditambahkan.';
    }

    if ($form === 'edit') {
        $check = $pdo->prepare('SELECT 1 FROM room_categories WHERE id = :id');
        $check->execute(['id' => $id]);
        if (!$check->fetchColumn()) {
            throw new RuntimeException('Kategori tidak ditemukan.');
        }
        $stmt = $pdo->prepare('UPDATE room_categories SET name = :name, description = :description WHERE id = :id');
        $stmt->execute(['name' => $name, 'description' => $description !== '' ? $description : null, 'id' => $id]);
        panel_log($authUser, 'update', 'room_categories', $id, $name);
        return 'Kategori kamar diperbarui.';
    }

    throw new RuntimeException('Aksi tidak dikenali.');
}

/**
 * Pintu masuk semua POST di panel. Dipanggil dari index.php sebelum ada output.
 */
function panel_handle_post(array $authUser): void
{
    $role = $authUser['role'];
    $tab = query('tab', 'dashboard');
    $form = query('form');
    $id = (int) query('id', '0');
    $listUrl = panel_url($tab, $role);

    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash_set('error', 'Sesi formulir kedaluwarsa. Silakan coba lagi.');
        header('Location: ' . $listUrl);
        exit;
    }

    $target = $listUrl;
    try {
        if ($tab === 'categories') {
            $message = panel_categories($authUser, $form, $id);
        } elseif ($tab === 'rooms') {
            $message = panel_rooms($authUser, $form, $id);
        } elseif ($tab === 'articles') {
            $message = panel_articles($authUser, $form, $id);
        } elseif ($tab === 'users') {
            $message = panel_users($authUser, $form, $id);
        } elseif ($tab === 'stays') {
            $message = panel_stays($authUser, $form, $id);
        } elseif ($tab === 'cancellations') {
            $message = panel_cancellations($authUser, $form, $id);
        } else {
            throw new RuntimeException('Fitur ini belum tersedia.');
        }
        flash_set('success', $message);
    } catch (RuntimeException $e) {
        flash_set('error', $e->getMessage());
        if ($form !== 'delete') {
            $target = panel_url($tab, $role, array_filter(['form' => $form, 'id' => $id])) . '#form-panel';
        }
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            $text = 'Data tidak dapat diproses: nama sudah dipakai atau data masih digunakan.';
        } elseif ($e->getCode() === '45000') {
            // Pesan dari stored procedure (aturan bisnis), aman ditampilkan.
            $text = (string) ($e->errorInfo[2] ?? 'Aksi tidak dapat diproses.');
        } else {
            $text = 'Terjadi kesalahan pada database.';
        }
        flash_set('error', $text);
    }

    header('Location: ' . $target);
    exit;
}

/**
 * Ambil teks dari form, rapikan, dan validasi panjangnya.
 */
function panel_text(string $key, string $label, int $max, bool $required = true): ?string
{
    $value = trim((string) ($_POST[$key] ?? ''));
    if ($value === '') {
        if ($required) {
            throw new RuntimeException($label . ' wajib diisi.');
        }
        return null;
    }
    if (mb_strlen($value) > $max) {
        throw new RuntimeException($label . ' maksimal ' . $max . ' karakter.');
    }
    return $value;
}

/**
 * Ambil angka bulat dari form dengan batas minimum dan maksimum.
 */
function panel_int(string $key, string $label, int $min, ?int $max = null): int
{
    $raw = $_POST[$key] ?? '';
    if (!is_string($raw) || !preg_match('/^\d+$/', $raw)) {
        throw new RuntimeException($label . ' harus berupa angka bulat.');
    }
    $value = (int) $raw;
    if ($value < $min || ($max !== null && $value > $max)) {
        throw new RuntimeException($label . ' harus bernilai ' . $min . ($max !== null ? ' sampai ' . $max : ' atau lebih') . '.');
    }
    return $value;
}

/**
 * Tambah, ubah, hapus tipe kamar. Staff hanya boleh mengubah kamar cabangnya.
 */
function panel_rooms(array $authUser, string $form, int $id): string
{
    $pdo = db();
    $isAdmin = $authUser['role'] === 'admin';

    if (!$isAdmin && $form !== 'edit') {
        throw new RuntimeException('Hanya admin yang dapat menambah atau menghapus tipe kamar.');
    }

    // Untuk ubah/hapus: pastikan kamar ada dan staff hanya menyentuh cabangnya.
    if ($form === 'edit' || $form === 'delete') {
        $stmt = $pdo->prepare('SELECT branch_id FROM room_types WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $room = $stmt->fetch();
        if (!$room) {
            throw new RuntimeException('Tipe kamar tidak ditemukan.');
        }
        if (!$isAdmin && (int) $room['branch_id'] !== (int) $authUser['branch_id']) {
            throw new RuntimeException('Anda hanya dapat mengelola kamar di cabang Anda.');
        }
    }

    if ($form === 'delete') {
        $stmt = $pdo->prepare('DELETE FROM room_types WHERE id = :id');
        $stmt->execute(['id' => $id]);
        panel_log($authUser, 'delete', 'room_types', $id, null);
        return 'Tipe kamar dihapus.';
    }

    if ($form !== 'add' && $form !== 'edit') {
        throw new RuntimeException('Aksi tidak dikenali.');
    }

    $name        = panel_text('name', 'Nama kamar', 100);
    $branchId    = $isAdmin ? panel_int('branch_id', 'Cabang', 1) : (int) $authUser['branch_id'];
    $categoryId  = panel_int('category_id', 'Kategori', 1);
    $capacity    = panel_int('capacity', 'Kapasitas', 1, 50);
    $stock       = panel_int('total_stock', 'Stok total', 0, 1000);
    $price       = panel_int('price_per_night', 'Tarif per malam', 0, 999999999);
    $isActive    = panel_int('is_active', 'Status', 0, 1);
    $facilities  = panel_text('facilities', 'Fasilitas', 1000, false);
    $description = panel_text('description', 'Deskripsi', 2000, false);
    $cover       = panel_text('cover_image', 'Path gambar', 255, false);

    if ($cover !== null && !preg_match('#^assets/img/[A-Za-z0-9._/-]+$#', $cover)) {
        throw new RuntimeException('Path gambar harus diawali assets/img/.');
    }

    $check = $pdo->prepare('SELECT 1 FROM branches WHERE id = :id');
    $check->execute(['id' => $branchId]);
    if (!$check->fetchColumn()) {
        throw new RuntimeException('Cabang tidak ditemukan.');
    }
    $check = $pdo->prepare('SELECT 1 FROM room_categories WHERE id = :id');
    $check->execute(['id' => $categoryId]);
    if (!$check->fetchColumn()) {
        throw new RuntimeException('Kategori tidak ditemukan.');
    }

    $params = [
        'branch_id'       => $branchId,
        'category_id'     => $categoryId,
        'name'            => $name,
        'description'     => $description,
        'capacity'        => $capacity,
        'total_stock'     => $stock,
        'price_per_night' => $price,
        'facilities'      => $facilities,
        'cover_image'     => $cover,
        'is_active'       => $isActive,
    ];

    if ($form === 'add') {
        $stmt = $pdo->prepare(
            'INSERT INTO room_types (branch_id, category_id, name, description, capacity, total_stock, price_per_night, facilities, cover_image, is_active)
             VALUES (:branch_id, :category_id, :name, :description, :capacity, :total_stock, :price_per_night, :facilities, :cover_image, :is_active)'
        );
        $stmt->execute($params);
        panel_log($authUser, 'create', 'room_types', (int) $pdo->lastInsertId(), $name);
        return 'Tipe kamar ditambahkan.';
    }

    $params['id'] = $id;
    $stmt = $pdo->prepare(
        'UPDATE room_types SET branch_id = :branch_id, category_id = :category_id, name = :name, description = :description,
         capacity = :capacity, total_stock = :total_stock, price_per_night = :price_per_night, facilities = :facilities,
         cover_image = :cover_image, is_active = :is_active WHERE id = :id'
    );
    $stmt->execute($params);
    panel_log($authUser, 'update', 'room_types', $id, $name);
    return 'Tipe kamar diperbarui.';
}

/**
 * Tambah, ubah, hapus artikel. Hanya admin.
 */
function panel_articles(array $authUser, string $form, int $id): string
{
    if ($authUser['role'] !== 'admin') {
        throw new RuntimeException('Hanya admin yang dapat mengelola artikel.');
    }
    $pdo = db();

    if ($form === 'delete') {
        $stmt = $pdo->prepare('DELETE FROM articles WHERE id = :id');
        $stmt->execute(['id' => $id]);
        if ($stmt->rowCount() !== 1) {
            throw new RuntimeException('Artikel tidak ditemukan.');
        }
        panel_log($authUser, 'delete', 'articles', $id, null);
        return 'Artikel dihapus.';
    }

    if ($form !== 'add' && $form !== 'edit') {
        throw new RuntimeException('Aksi tidak dikenali.');
    }

    $title   = panel_text('title', 'Judul', 200);
    $slug    = panel_text('slug', 'Slug', 220);
    $excerpt = panel_text('excerpt', 'Ringkasan', 500, false);
    $content = panel_text('content', 'Isi artikel', 50000);
    $cover   = panel_text('cover_image', 'Path gambar', 255, false);
    $status  = (string) ($_POST['status'] ?? '');

    if (!in_array($status, ['draft', 'published'], true)) {
        throw new RuntimeException('Status artikel tidak valid.');
    }
    if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
        throw new RuntimeException('Slug hanya boleh huruf kecil, angka, dan tanda hubung.');
    }
    if ($cover !== null && !preg_match('#^assets/img/[A-Za-z0-9._/-]+$#', $cover)) {
        throw new RuntimeException('Path gambar harus diawali assets/img/.');
    }

    $check = $pdo->prepare('SELECT 1 FROM articles WHERE slug = :slug AND id <> :id');
    $check->execute(['slug' => $slug, 'id' => $id]);
    if ($check->fetchColumn()) {
        throw new RuntimeException('Slug sudah dipakai artikel lain.');
    }

    if ($form === 'add') {
        $stmt = $pdo->prepare(
            'INSERT INTO articles (author_id, title, slug, excerpt, content, cover_image, status, published_at)
             VALUES (:author_id, :title, :slug, :excerpt, :content, :cover_image, :status, :published_at)'
        );
        $stmt->execute([
            'author_id'    => $authUser['id'],
            'title'        => $title,
            'slug'         => $slug,
            'excerpt'      => $excerpt,
            'content'      => $content,
            'cover_image'  => $cover,
            'status'       => $status,
            'published_at' => $status === 'published' ? date('Y-m-d H:i:s') : null,
        ]);
        panel_log($authUser, 'create', 'articles', (int) $pdo->lastInsertId(), $title);
        return 'Artikel ditambahkan.';
    }

    $stmt = $pdo->prepare('SELECT published_at FROM articles WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $existing = $stmt->fetch();
    if (!$existing) {
        throw new RuntimeException('Artikel tidak ditemukan.');
    }
    // Tanggal terbit dipertahankan kalau sudah pernah terbit.
    $publishedAt = $status === 'published'
        ? ($existing['published_at'] ?: date('Y-m-d H:i:s'))
        : null;

    $stmt = $pdo->prepare(
        'UPDATE articles SET title = :title, slug = :slug, excerpt = :excerpt, content = :content,
         cover_image = :cover_image, status = :status, published_at = :published_at WHERE id = :id'
    );
    $stmt->execute([
        'title'        => $title,
        'slug'         => $slug,
        'excerpt'      => $excerpt,
        'content'      => $content,
        'cover_image'  => $cover,
        'status'       => $status,
        'published_at' => $publishedAt,
        'id'           => $id,
    ]);
    panel_log($authUser, 'update', 'articles', $id, $title);
    return 'Artikel diperbarui.';
}

/**
 * Validasi seluruh input form akun. Mengembalikan data siap simpan.
 * Password hanya di-hash jika diisi (wajib saat tambah akun).
 */
function panel_user_fields(string $form, int $id): array
{
    $pdo = db();

    $name  = panel_text('name', 'Nama', 100);
    $email = strtolower((string) panel_text('email', 'Email', 150));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Format email tidak valid.');
    }
    $phone = panel_text('phone', 'Telepon', 20, false);
    if ($phone !== null && !preg_match('/^[0-9+\-\s()]{6,20}$/', $phone)) {
        throw new RuntimeException('Format nomor telepon tidak valid.');
    }
    $address  = panel_text('address', 'Alamat', 1000, false);
    $role     = (string) ($_POST['role'] ?? '');
    $isActive = panel_int('is_active', 'Status', 0, 1);
    if (!in_array($role, ['admin', 'staff', 'user'], true)) {
        throw new RuntimeException('Peran tidak valid.');
    }

    // Hanya staff yang terikat ke cabang.
    $branchId = null;
    if ($role === 'staff') {
        $raw = (string) ($_POST['branch_id'] ?? '');
        if (!preg_match('/^\d+$/', $raw)) {
            throw new RuntimeException('Staff wajib dipilih cabangnya.');
        }
        $branchId = (int) $raw;
        $check = $pdo->prepare('SELECT 1 FROM branches WHERE id = :id');
        $check->execute(['id' => $branchId]);
        if (!$check->fetchColumn()) {
            throw new RuntimeException('Cabang tidak ditemukan.');
        }
    }

    $password = (string) ($_POST['password'] ?? '');
    $hash = null;
    if ($form === 'add' || $password !== '') {
        if (strlen($password) < 8 || strlen($password) > 72) {
            throw new RuntimeException('Password harus 8 sampai 72 karakter.');
        }
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    $check = $pdo->prepare('SELECT 1 FROM users WHERE email = :email AND id <> :id');
    $check->execute(['email' => $email, 'id' => $id]);
    if ($check->fetchColumn()) {
        throw new RuntimeException('Email sudah dipakai akun lain.');
    }

    return [
        'name'      => $name,
        'email'     => $email,
        'phone'     => $phone,
        'address'   => $address,
        'role'      => $role,
        'branch_id' => $branchId,
        'is_active' => $isActive,
        'password'  => $hash,
    ];
}

/**
 * Tambah, ubah, hapus akun. Hanya admin.
 */
function panel_users(array $authUser, string $form, int $id): string
{
    if ($authUser['role'] !== 'admin') {
        throw new RuntimeException('Hanya admin yang dapat mengelola akun.');
    }
    $pdo = db();
    $isSelf = $id === (int) $authUser['id'];

    if ($form === 'delete') {
        if ($isSelf) {
            throw new RuntimeException('Anda tidak dapat menghapus akun Anda sendiri.');
        }
        try {
            $stmt = $pdo->prepare('DELETE FROM users WHERE id = :id');
            $stmt->execute(['id' => $id]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new RuntimeException('Akun ini sudah memiliki riwayat dan tidak dapat dihapus. Nonaktifkan saja.');
            }
            throw $e;
        }
        if ($stmt->rowCount() !== 1) {
            throw new RuntimeException('Akun tidak ditemukan.');
        }
        panel_log($authUser, 'delete', 'users', $id, null);
        return 'Akun dihapus.';
    }

    if ($form !== 'add' && $form !== 'edit') {
        throw new RuntimeException('Aksi tidak dikenali.');
    }

    $f = panel_user_fields($form, $id);

    if ($form === 'add') {
        $stmt = $pdo->prepare(
            'INSERT INTO users (branch_id, name, email, password, phone, address, role, is_active)
             VALUES (:branch_id, :name, :email, :password, :phone, :address, :role, :is_active)'
        );
        $stmt->execute($f);
        panel_log($authUser, 'create', 'users', (int) $pdo->lastInsertId(), $f['email'] . ' (' . $f['role'] . ')');
        return 'Akun ditambahkan.';
    }

    $check = $pdo->prepare('SELECT 1 FROM users WHERE id = :id');
    $check->execute(['id' => $id]);
    if (!$check->fetchColumn()) {
        throw new RuntimeException('Akun tidak ditemukan.');
    }
    if ($isSelf && ($f['role'] !== 'admin' || $f['is_active'] !== 1)) {
        throw new RuntimeException('Anda tidak dapat menurunkan peran atau menonaktifkan akun Anda sendiri.');
    }

    $sql = 'UPDATE users SET branch_id = :branch_id, name = :name, email = :email, phone = :phone,
            address = :address, role = :role, is_active = :is_active';
    if ($f['password'] !== null) {
        $sql .= ', password = :password';
    } else {
        unset($f['password']);
    }
    $sql .= ' WHERE id = :id';
    $f['id'] = $id;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($f);
    panel_log($authUser, 'update', 'users', $id, $f['email'] . ' (' . $f['role'] . ')');
    return 'Akun diperbarui.';
}

/**
 * Daftar item checklist serah terima. Namanya harus sama dengan yang dibuat sp_check_in.
 */
function panel_checklist_items(): array
{
    return [
        'check_in'  => ['Kebersihan kamar', 'Kondisi fasilitas', 'Penyerahan kunci'],
        'check_out' => ['Pengembalian kunci', 'Pemeriksaan kamar'],
    ];
}

/**
 * Simpan centang checklist dari form untuk satu catatan menginap.
 */
function panel_save_checklist(PDO $pdo, array $authUser, int $stayId): void
{
    $stmt = $pdo->prepare(
        'UPDATE stay_checklists
         SET is_checked = :is_checked, checked_by = :checked_by, checked_at = :checked_at
         WHERE stay_id = :stay_id AND stage = :stage AND item_name = :item_name'
    );
    foreach (panel_checklist_items() as $stage => $names) {
        foreach ($names as $index => $itemName) {
            $checked = isset($_POST[$stage . '_' . $index]);
            $stmt->execute([
                'is_checked' => $checked ? 1 : 0,
                'checked_by' => $checked ? $authUser['id'] : null,
                'checked_at' => $checked ? date('Y-m-d H:i:s') : null,
                'stay_id'    => $stayId,
                'stage'      => $stage,
                'item_name'  => $itemName,
            ]);
        }
    }
}

/**
 * Check-in, check-out, dan simpan checklist. $id adalah ID reservasi.
 * Aturan bisnis utama dijalankan oleh stored procedure sp_check_in dan sp_check_out.
 */
function panel_stays(array $authUser, string $form, int $id): string
{
    if ($form !== 'stay') {
        throw new RuntimeException('Aksi tidak dikenali.');
    }
    $stage = (string) ($_POST['stage'] ?? 'save');
    if (!in_array($stage, ['check_in', 'check_out', 'save'], true)) {
        throw new RuntimeException('Aksi tidak dikenali.');
    }

    $pdo = db();
    $stmt = $pdo->prepare(
        'SELECT b.status, b.check_in, b.check_out, r.branch_id
         FROM bookings b JOIN room_types r ON r.id = b.room_type_id
         WHERE b.id = :id'
    );
    $stmt->execute(['id' => $id]);
    $booking = $stmt->fetch();
    if (!$booking) {
        throw new RuntimeException('Reservasi tidak ditemukan.');
    }
    if ($authUser['role'] !== 'admin' && (int) $booking['branch_id'] !== (int) $authUser['branch_id']) {
        throw new RuntimeException('Reservasi ini bukan milik cabang Anda.');
    }

    $findStay = function () use ($pdo, $id): int {
        $stmt = $pdo->prepare('SELECT id FROM stays WHERE booking_id = :id');
        $stmt->execute(['id' => $id]);
        return (int) $stmt->fetchColumn();
    };
    $today = date('Y-m-d');

    if ($stage === 'check_in') {
        if ($booking['status'] !== 'confirmed') {
            throw new RuntimeException('Hanya reservasi berstatus terkonfirmasi yang dapat check-in.');
        }
        if ($booking['check_in'] !== $today) {
            throw new RuntimeException('Check-in hanya dapat diproses pada tanggal check-in.');
        }
        $call = $pdo->prepare('CALL sp_check_in(:booking, :actor)');
        $call->execute(['booking' => $id, 'actor' => $authUser['id']]);
        $call->closeCursor();
        panel_save_checklist($pdo, $authUser, $findStay());
        return 'Check-in berhasil diproses.';
    }

    // Simpan checklist dan check-out membutuhkan catatan menginap (stay).
    $stayId = $findStay();
    if ($stayId === 0 || $booking['status'] !== 'checked_in') {
        throw new RuntimeException('Lakukan check-in terlebih dahulu.');
    }
    $notes = panel_text('notes', 'Catatan menginap', 1000, false);
    panel_save_checklist($pdo, $authUser, $stayId);
    $stmt = $pdo->prepare('UPDATE stays SET notes = :notes WHERE id = :id');
    $stmt->execute(['notes' => $notes, 'id' => $stayId]);

    if ($stage === 'save') {
        return 'Checklist disimpan.';
    }

    if ($booking['check_out'] !== $today) {
        throw new RuntimeException('Check-out hanya dapat diproses pada tanggal check-out.');
    }
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM stay_checklists WHERE stay_id = :id AND is_checked = 0');
    $stmt->execute(['id' => $stayId]);
    if ((int) $stmt->fetchColumn() > 0) {
        throw new RuntimeException('Semua item checklist harus dicentang sebelum check-out.');
    }
    $call = $pdo->prepare('CALL sp_check_out(:booking, :actor, :notes)');
    $call->execute(['booking' => $id, 'actor' => $authUser['id'], 'notes' => $notes]);
    $call->closeCursor();
    return 'Check-out berhasil diproses.';
}

/**
 * Tinjau pengajuan pembatalan (setuju/tolak) dan catat refund.
 * $id adalah ID pengajuan (cancellation_requests).
 * Perhitungan refund dilakukan oleh stored procedure sp_review_cancellation.
 */
function panel_cancellations(array $authUser, string $form, int $id): string
{
    if ($form !== 'review' && $form !== 'refund') {
        throw new RuntimeException('Aksi tidak dikenali.');
    }

    $pdo = db();
    $stmt = $pdo->prepare(
        'SELECT c.status, c.refund_status, r.branch_id
         FROM cancellation_requests c
         JOIN bookings b ON b.id = c.booking_id
         JOIN room_types r ON r.id = b.room_type_id
         WHERE c.id = :id'
    );
    $stmt->execute(['id' => $id]);
    $request = $stmt->fetch();
    if (!$request) {
        throw new RuntimeException('Pengajuan tidak ditemukan.');
    }
    if ($authUser['role'] !== 'admin' && (int) $request['branch_id'] !== (int) $authUser['branch_id']) {
        throw new RuntimeException('Pengajuan ini bukan milik cabang Anda.');
    }

    if ($form === 'review') {
        if ($request['status'] !== 'pending') {
            throw new RuntimeException('Pengajuan ini sudah diproses.');
        }
        $decision = (string) ($_POST['decision'] ?? '');
        if (!in_array($decision, ['approved', 'rejected'], true)) {
            throw new RuntimeException('Keputusan tidak valid.');
        }
        // Penolakan wajib disertai alasan.
        $notes = panel_text('staff_notes', 'Catatan staff', 1000, $decision === 'rejected');

        $call = $pdo->prepare('CALL sp_review_cancellation(:request, :actor, :approve, :notes)');
        $call->execute([
            'request' => $id,
            'actor'   => $authUser['id'],
            'approve' => $decision === 'approved' ? 1 : 0,
            'notes'   => $notes,
        ]);
        $call->closeCursor();
        return $decision === 'approved' ? 'Pembatalan disetujui.' : 'Pembatalan ditolak.';
    }

    if ($request['status'] !== 'approved' || $request['refund_status'] !== 'pending') {
        throw new RuntimeException('Tidak ada refund yang menunggu untuk pengajuan ini.');
    }
    $notes = panel_text('refund_notes', 'Catatan refund', 1000);
    $call = $pdo->prepare('CALL sp_complete_dummy_refund(:request, :actor, :notes)');
    $call->execute(['request' => $id, 'actor' => $authUser['id'], 'notes' => $notes]);
    $call->closeCursor();
    return 'Refund ditandai selesai.';
}