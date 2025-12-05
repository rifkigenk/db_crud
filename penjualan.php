<?php
// file: penjualan.php

require_once 'db.php';
$action = $_GET['action'] ?? 'index';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$errors = [];

// Helper to fetch produk & pelanggan
function get_form_data($pdo) {
    return [
        'produks' => $pdo->query('SELECT id_produk, nama_produk, harga, stok FROM produk ORDER BY nama_produk')->fetchAll(),
        'pelanggans' => $pdo->query('SELECT id_pelanggan, nama_pelanggan FROM pelanggan ORDER BY nama_pelanggan')->fetchAll()
    ];
}

// --- LOGIC CREATE / EDIT / DELETE ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id_produk = filter_input(INPUT_POST, 'id_produk', FILTER_VALIDATE_INT);
    $id_pelanggan = filter_input(INPUT_POST, 'id_pelanggan', FILTER_VALIDATE_INT);
    $tanggal = trim($_POST['tanggal']);
    $jumlah = filter_input(INPUT_POST, 'jumlah', FILTER_VALIDATE_INT);
    $current_id = filter_input(INPUT_POST, 'id_penjualan', FILTER_VALIDATE_INT);

    if (!$id_produk) $errors['id_produk'] = 'Produk wajib dipilih.';
    if (!$id_pelanggan) $errors['id_pelanggan'] = 'Pelanggan wajib dipilih.';
    if (empty($tanggal)) $errors['tanggal'] = 'Tanggal wajib diisi.';
    if (!$jumlah || $jumlah <= 0) $errors['jumlah'] = 'Jumlah harus lebih dari 0.';

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $stmt_harga = $pdo->prepare("SELECT harga, stok FROM produk WHERE id_produk = ?");
            $stmt_harga->execute([$id_produk]);
            $produkData = $stmt_harga->fetch();

            if (!$produkData) {
                throw new Exception('Produk tidak ditemukan.');
            }

            $harga = $produkData['harga'];
            $stok = $produkData['stok'];
            $total_harga = $harga * $jumlah;

            // Jika edit: restore stok lama dulu
            if ($action === 'edit_submit' && $current_id) {
                $restore = $pdo->prepare("SELECT jumlah FROM penjualan WHERE id_penjualan = ?");
                $restore->execute([$current_id]);
                $old = $restore->fetchColumn();
                $pdo->prepare("UPDATE produk SET stok = stok + ? WHERE id_produk = ?")->execute([$old, $id_produk]);
            }

            // Validasi stok
            if ($jumlah > $stok) {
                throw new Exception("Jumlah melebihi stok tersedia ($stok).");
            }

            // Kurangi stok
            $pdo->prepare("UPDATE produk SET stok = stok - ? WHERE id_produk = ?")->execute([$jumlah, $id_produk]);

            if ($action === 'create_submit') {
                $sql = "INSERT INTO penjualan (id_produk, id_pelanggan, tanggal, jumlah, total_harga) VALUES (?, ?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$id_produk, $id_pelanggan, $tanggal, $jumlah, $total_harga]);
            } elseif ($action === 'edit_submit') {
                $sql = "UPDATE penjualan SET id_produk=?, id_pelanggan=?, tanggal=?, jumlah=?, total_harga=? WHERE id_penjualan=?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$id_produk, $id_pelanggan, $tanggal, $jumlah, $total_harga, $current_id]);
            }

            $pdo->commit();
            header('Location: penjualan.php');
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            $errors['db'] = 'Error: ' . $e->getMessage();
            $action = $action === 'create_submit' ? 'create' : 'edit';
        }
    } else {
        $action = $action === 'create_submit' ? 'create' : 'edit';
    }

} elseif ($action === 'delete' && $id) {

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT id_produk, jumlah FROM penjualan WHERE id_penjualan=?");
        $stmt->execute([$id]);
        $data = $stmt->fetch();

        if ($data) {
            $pdo->prepare("UPDATE produk SET stok = stok + ? WHERE id_produk=?")->execute([$data['jumlah'], $data['id_produk']]);
            $pdo->prepare("DELETE FROM penjualan WHERE id_penjualan=?")->execute([$id]);
        }

        $pdo->commit();
        header('Location: penjualan.php');
        exit;

    } catch (Exception $e) {
        $errors['db'] = 'Gagal menghapus transaksi: ' . $e->getMessage();
    }
}

// --- UI VIEW ---

require_once 'header.php';

// INDEX VIEW
if ($action === 'index' || !empty($errors['db'])) {

    $penjualans = $pdo->query("
        SELECT p.id_penjualan, pr.nama_produk, pl.nama_pelanggan, p.tanggal, p.jumlah, p.total_harga
        FROM penjualan p
        JOIN produk pr ON p.id_produk = pr.id_produk
        JOIN pelanggan pl ON p.id_pelanggan = pl.id_pelanggan
        ORDER BY p.tanggal DESC, p.id_penjualan DESC
    ")->fetchAll();

    $totalPendapatan = $pdo->query("SELECT SUM(total_harga) FROM penjualan")->fetchColumn() ?? 0;
?>

<div class="flex justify-between items-center mb-6">
    <h1 class="text-3xl font-bold text-gray-800">Daftar Penjualan</h1>
    <a href="penjualan.php?action=create" class="bg-yellow-600 hover:bg-yellow-700 text-white py-2 px-4 rounded-lg">Tambah</a>
</div>

<div class="bg-yellow-100 border-l-4 border-yellow-600 text-yellow-800 p-4 mb-4 font-bold text-lg">
    Total Pendapatan: Rp<?= number_format($totalPendapatan, 0, ',', '.') ?>
</div>

<?php if (!empty($errors['db'])): ?>
<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
    <?= htmlspecialchars($errors['db']) ?>
</div>
<?php endif; ?>

<div class="bg-white shadow-xl rounded-xl overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left">ID</th>
                    <th class="px-6 py-3">Tanggal</th>
                    <th class="px-6 py-3">Produk</th>
                    <th class="px-6 py-3">Pelanggan</th>
                    <th class="px-6 py-3">Jumlah</th>
                    <th class="px-6 py-3">Total Harga</th>
                    <th class="px-6 py-3 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>

<?php foreach ($penjualans as $p): ?>
<tr class="hover:bg-gray-50">
    <td class="px-6 py-4"><?= $p['id_penjualan'] ?></td>
    <td><?= date('d-m-Y', strtotime($p['tanggal'])) ?></td>
    <td><?= htmlspecialchars($p['nama_produk']) ?></td>
    <td><?= htmlspecialchars($p['nama_pelanggan']) ?></td>
    <td><?= htmlspecialchars($p['jumlah']) ?></td>
    <td class="font-bold">Rp<?= number_format($p['total_harga'], 0, ',', '.') ?></td>
    <td class="text-center">
        <a href="penjualan.php?action=edit&id=<?= $p['id_penjualan'] ?>" class="text-indigo-600">Edit</a> |
        <a href="penjualan.php?action=delete&id=<?= $p['id_penjualan'] ?>" onclick="return confirm('Yakin hapus?')" class="text-red-600">Hapus</a>
    </td>
</tr>
<?php endforeach; ?>

            </tbody>
        </table>
    </div>
</div>

<?php
// FORM VIEW
} elseif ($action === 'create' || $action === 'edit') {

    $is_edit = $action === 'edit';
    $title = $is_edit ? 'Edit Transaksi' : 'Transaksi Baru';
    $form = get_form_data($pdo);

    if ($is_edit && $_SERVER['REQUEST_METHOD'] !== 'POST') {
        $stmt = $pdo->prepare("SELECT * FROM penjualan WHERE id_penjualan=?");
        $stmt->execute([$id]);
        $data = $stmt->fetch();

        if ($data) {
            $id_produk = $data['id_produk'];
            $id_pelanggan = $data['id_pelanggan'];
            $tanggal = $data['tanggal'];
            $jumlah = $data['jumlah'];
        } else {
            header('Location: penjualan.php');
            exit;
        }
    }

    if (!$is_edit && empty($tanggal)) {
        $tanggal = date('Y-m-d');
    }
?>

<div class="max-w-3xl mx-auto bg-white p-8 rounded-xl shadow-xl">
    <h1 class="text-2xl font-bold text-gray-800 mb-6"><?= $title ?> <?= $is_edit ? "#$id" : '' ?></h1>

<?php if (!empty($errors['db'])): ?>
<div class="bg-red-100 text-red-700 border border-red-400 px-4 py-3 rounded mb-4">
    <?= $errors['db'] ?>
</div>
<?php endif; ?>

<form action="penjualan.php?action=<?= $is_edit ? 'edit_submit' : 'create_submit' ?>" method="POST">
    <?php if ($is_edit): ?>
        <input type="hidden" name="id_penjualan" value="<?= $id ?>">
    <?php endif; ?>

    <div class="grid grid-cols-2 gap-4">

        <div>
            <label>Produk</label>
            <select name="id_produk" id="id_produk" class="w-full p-2 border rounded">
                <option value="">-- Pilih --</option>
                <?php foreach ($form['produks'] as $p): ?>
                <option value="<?= $p['id_produk'] ?>" data-harga="<?= $p['harga'] ?>"
                    <?= ($id_produk ?? '') == $p['id_produk'] ? 'selected' : '' ?>>
                    <?= $p['nama_produk'] ?> (Rp<?= number_format($p['harga'],0,',','.') ?> | Stok: <?= $p['stok'] ?>)
                </option>
                <?php endforeach; ?>
            </select>

            <?php if (!empty($errors['id_produk'])): ?>
                <p class="text-red-500 text-xs"><?= $errors['id_produk'] ?></p>
            <?php endif; ?>
        </div>

        <div>
            <label>Pelanggan</label>
            <select name="id_pelanggan" class="w-full p-2 border rounded">
                <option value="">-- Pilih --</option>
                <?php foreach ($form['pelanggans'] as $pl): ?>
                <option value="<?= $pl['id_pelanggan'] ?>" <?= ($id_pelanggan ?? '') == $pl['id_pelanggan'] ? 'selected' : '' ?>>
                    <?= $pl['nama_pelanggan'] ?>
                </option>
                <?php endforeach; ?>
            </select>

            <?php if (!empty($errors['id_pelanggan'])): ?>
                <p class="text-red-500 text-xs"><?= $errors['id_pelanggan'] ?></p>
            <?php endif; ?>
        </div>

        <div>
            <label>Tanggal</label>
            <input type="date" name="tanggal" value="<?= htmlspecialchars($tanggal) ?>" class="w-full p-2 border rounded">
        </div>

        <div>
            <label>Jumlah</label>
            <input type="number" id="jumlah" name="jumlah" value="<?= htmlspecialchars($jumlah ?? 1) ?>" min="1" class="w-full p-2 border rounded">
        </div>
    </div>

    <div class="mt-4 bg-gray-50 p-4 rounded">
        <p>Estimasi:</p>
        <p>Harga: <span id="harga_satuan_display">Rp0</span></p>
        <p>Total: <span id="total_harga_display" class="font-bold">Rp0</span></p>
    </div>

    <div class="flex justify-end mt-6">
        <a href="penjualan.php" class="px-4 py-2 bg-gray-500 text-white rounded">Batal</a>
        <button class="ml-2 px-4 py-2 bg-yellow-600 text-white rounded">Simpan</button>
    </div>
</form>
</div>

<script>
const selectProduk = document.getElementById('id_produk');
const inputJumlah = document.getElementById('jumlah');
const hargaDisplay = document.getElementById('harga_satuan_display');
const totalDisplay = document.getElementById('total_harga_display');

function format(angka) {
    return 'Rp' + angka.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

function updateTotal() {
    const harga = parseFloat(selectProduk.options[selectProduk.selectedIndex]?.dataset?.harga || 0);
    const jumlah = parseInt(inputJumlah.value || 0);
    hargaDisplay.textContent = format(harga);
    totalDisplay.textContent = format(harga * jumlah);
}

selectProduk.addEventListener('change', updateTotal);
inputJumlah.addEventListener('input', updateTotal);
document.addEventListener('DOMContentLoaded', updateTotal);
</script>

<?php } require_once 'footer.php'; ?>
