<?php

declare(strict_types=1);

$postAction = (string) ($_POST['action'] ?? '');

if (!in_array($postAction, ['create_category', 'update_category', 'toggle_category', 'delete_category'], true)) {
    return;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    $errors[] = 'Sesi formulir tidak valid atau telah kedaluwarsa. Silakan muat ulang halaman dan coba lagi.';
    return;
}

if (in_array($postAction, ['create_category', 'update_category'], true)) {
    $oldName = trim((string) ($_POST['name'] ?? ''));
    $oldDescription = trim((string) ($_POST['description'] ?? ''));
    $oldIsActive = isset($_POST['is_active']) && (string) $_POST['is_active'] === '1' ? 1 : 0;

    if ($oldName === '' || mb_strlen($oldName) < 2) {
        $errors[] = 'Nama kategori wajib diisi minimal 2 karakter.';
        return;
    }

    if (mb_strlen($oldName) > 100) {
        $errors[] = 'Nama kategori maksimal 100 karakter.';
        return;
    }

    if (mb_strlen($oldDescription) > 1000) {
        $errors[] = 'Deskripsi kategori maksimal 1000 karakter.';
        return;
    }

    if ($postAction === 'create_category') {
        try {
            $result = create_category_by_admin($oldName, $oldDescription, $oldIsActive);

            if (isset($result['error'])) {
                $errors[] = $result['error'];
                return;
            }
        } catch (Throwable $e) {
            error_log('Create category failed: ' . $e->getMessage());
            $errors[] = 'Terjadi kesalahan saat menambahkan kategori baru.';
            return;
        }

        set_flash('success', 'Kategori baru berhasil ditambahkan.');
        redirect('admin/categories.php');
    }

    // update_category
    $categoryId = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);
    if ($categoryId === false || $categoryId === null || $categoryId < 1) {
        $errors[] = 'ID kategori tidak valid.';
        return;
    }

    try {
        $result = update_category_by_admin($categoryId, $oldName, $oldDescription, $oldIsActive);

        if (isset($result['error'])) {
            $errors[] = $result['error'];
            return;
        }
    } catch (Throwable $e) {
        error_log('Update category failed: ' . $e->getMessage());
        $errors[] = 'Terjadi kesalahan saat memperbarui data kategori.';
        return;
    }

    set_flash('success', 'Kategori berhasil diperbarui.');
    redirect('admin/categories.php');
}

$categoryId = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);
if ($categoryId === false || $categoryId === null || $categoryId < 1) {
    $errors[] = 'ID kategori tidak valid.';
    return;
}

if ($postAction === 'toggle_category') {
    $targetActive = (string) ($_POST['target_active'] ?? '') === '1' ? 1 : 0;

    try {
        $result = toggle_category_status_by_admin($categoryId, $targetActive);

        if (isset($result['error'])) {
            $errors[] = $result['error'];
            return;
        }
    } catch (Throwable $e) {
        error_log('Toggle category failed: ' . $e->getMessage());
        $errors[] = 'Terjadi kesalahan saat mengubah status kategori.';
        return;
    }

    set_flash('success', $targetActive === 1 ? 'Kategori berhasil diaktifkan.' : 'Kategori berhasil dinonaktifkan.');
    redirect('admin/categories.php');
}

// delete_category
try {
    $result = delete_category_by_admin($categoryId);

    if (isset($result['error'])) {
        $errors[] = $result['error'];
        return;
    }
} catch (Throwable $e) {
    error_log('Delete category failed: ' . $e->getMessage());
    $errors[] = 'Terjadi kesalahan saat menghapus kategori.';
    return;
}

set_flash('success', 'Kategori berhasil dihapus.');
redirect('admin/categories.php');
