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
        $text = $e->getCode() === '23000'
            ? 'Data tidak dapat diproses: nama sudah dipakai atau data masih digunakan.'
            : 'Terjadi kesalahan pada database.';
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