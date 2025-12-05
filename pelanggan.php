<?php
// file: pelanggan.php

require_once 'db.php';
$action = $_GET['action'] ?? 'index';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$errors = [];

// Default value (supaya tidak undefined saat create)
$nama_pelanggan = '';
$no_hp = '';

// --- LOGIKA UTAMA (CREATE, UPDATE, DELETE) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_pelanggan = trim($_POST['nama_pelanggan']);
    $no_hp = trim($_POST['no_hp']);
    $current_id = filter_input(INPUT_POST, 'id_pelanggan', FILTER_VALIDATE_INT);

    // Validasi
    if (empty($nama_pelanggan)) $errors['nama_pelanggan'] = 'Nama Pelanggan wajib diisi.';
    if (empty($no_hp)) $errors['no_hp'] = 'Nomor HP wajib diisi.';

    if (empty($errors)) {
        try {
            if ($action === 'create_submit') {
                $sql = "INSERT INTO pelanggan (nama_pelanggan, no_hp) VALUES (?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$nama_pelanggan, $no_hp]);
            } elseif ($action === 'edit_submit' && $current_id) {
                $sql = "UPDATE pelanggan SET nama_pelanggan = ?, no_hp = ? WHERE id_pelanggan = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$nama_pelanggan, $no_hp, $current_id]);
            }
            header('Location: pelanggan.php');
            exit;
        } catch (PDOException $e) {
            $errors['db'] = 'Gagal menyimpan data ke database. Error: ' . htmlspecialchars($e->getMessage());
            $action = ($action === 'create_submit') ? 'create' : 'edit';
        }
    } else {
        $action = ($action === 'create_submit') ? 'create' : 'edit';
    }
} elseif ($action === 'delete' && $id) {
    try {
        $sql = "DELETE FROM pelanggan WHERE id_pelanggan = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id]);
    } catch (PDOException $e) {
        $errors['db'] = 'Gagal menghapus: Pelanggan mungkin terikat pada data Penjualan.';
        $action = 'index';
    }

    if (empty($errors)) {
        header('Location: pelanggan.php');
        exit;
    }
}

// --- LOGIKA TAMPILAN (READ, FORM) ---
require_once 'header.php';

if ($action === 'index' || !empty($errors['db'])) {
    $stmt = $pdo->query('SELECT * FROM pelanggan ORDER BY id_pelanggan DESC');
    $pelanggans = $stmt->fetchAll();
    $title = 'Daftar Pelanggan';
    ?>

    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold text-gray-800"><?= $title ?></h1>
        <a href="pelanggan.php?action=create" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded-lg shadow-md transition duration-300 flex items-center">
            Tambah Pelanggan
        </a>
    </div>

    <?php if (!empty($errors['db'])): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4">
            <?= htmlspecialchars($errors['db']) ?>
        </div>
    <?php endif; ?>

    <div class="bg-white shadow-xl rounded-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ID</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama Pelanggan</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">No HP</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Aksi</th>
                </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                <?php foreach ($pelanggans as $pelanggan): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 text-sm font-medium"><?= htmlspecialchars($pelanggan['id_pelanggan']) ?></td>
                    <td class="px-6 py-4 text-sm"><?= htmlspecialchars($pelanggan['nama_pelanggan']) ?></td>
                    <td class="px-6 py-4 text-sm"><?= htmlspecialchars($pelanggan['no_hp']) ?></td>
                    <td class="px-6 py-4 text-center text-sm font-medium">
                        <a href="pelanggan.php?action=edit&id=<?= $pelanggan['id_pelanggan'] ?>" class="text-indigo-600 hover:text-indigo-900 mr-3">Edit</a>
                        <a href="pelanggan.php?action=delete&id=<?= $pelanggan['id_pelanggan'] ?>" onclick="return confirm('Yakin ingin menghapus pelanggan ini?')" class="text-red-600 hover:text-red-900">Hapus</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php 
} elseif ($action === 'create' || $action === 'edit') {

    $is_edit = $action === 'edit';
    $title = $is_edit ? 'Edit Pelanggan' : 'Tambah Pelanggan Baru';

    if ($is_edit && $_SERVER['REQUEST_METHOD'] !== 'POST') {
        $stmt = $pdo->prepare("SELECT * FROM pelanggan WHERE id_pelanggan = ?");
        $stmt->execute([$id]);
        $data = $stmt->fetch();

        if ($data) {
            $nama_pelanggan = $data['nama_pelanggan'];
            $no_hp = $data['no_hp'];
        } else {
            header('Location: pelanggan.php'); exit;
        }
    }
?>

    <div class="max-w-xl mx-auto">
        <div class="bg-white p-8 rounded-xl shadow-2xl">
            <h1 class="text-2xl font-bold text-gray-800 mb-6"><?= $title . ($is_edit ? ': #' . $id : '') ?></h1>

            <form action="pelanggan.php?action=<?= $is_edit ? 'edit_submit' : 'create_submit' ?>" method="POST">
                <?php if ($is_edit): ?>
                    <input type="hidden" name="id_pelanggan" value="<?= htmlspecialchars($id) ?>">
                <?php endif; ?>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium">Nama Pelanggan</label>
                    <input type="text" name="nama_pelanggan" value="<?= htmlspecialchars($nama_pelanggan) ?>" class="w-full border rounded p-3">
                    <?php if (!empty($errors['nama_pelanggan'])): ?>
                        <p class="text-red-500 text-xs"><?= $errors['nama_pelanggan'] ?></p>
                    <?php endif; ?>
                </div>

                <div class="mb-6">
                    <label class="block text-sm font-medium">Nomor HP</label>
                    <input type="text" name="no_hp" value="<?= htmlspecialchars($no_hp) ?>" class="w-full border rounded p-3">
                    <?php if (!empty($errors['no_hp'])): ?>
                        <p class="text-red-500 text-xs"><?= $errors['no_hp'] ?></p>
                    <?php endif; ?>
                </div>

                <div class="flex justify-end">
                    <a href="pelanggan.php" class="bg-gray-500 hover:bg-gray-600 text-white py-3 px-6 rounded-lg mr-3">Batal</a>
                    <button type="submit" class="bg-green-600 hover:bg-green-700 text-white py-3 px-6 rounded-lg">Simpan</button>
                </div>
            </form>
        </div>
    </div>

<?php 
} 

require_once 'footer.php'; 
