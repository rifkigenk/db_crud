<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/header.php';

// ---------- CREATE ----------
if (isset($_POST['add'])) {
    $nama = $_POST['nama'];
    $harga = $_POST['harga'];
    $stok = $_POST['stok'];

    $stmt = $pdo->prepare("INSERT INTO produk (nama_produk, harga, stok) VALUES (?, ?, ?)");
    $stmt->execute([$nama, $harga, $stok]);

    header("Location: produk.php");
    exit;
}

// ---------- DELETE ----------
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM produk WHERE id_produk = ?");
    $stmt->execute([$id]);
    header("Location: produk.php");
    exit;
}

// ---------- UPDATE ----------
if (isset($_POST['update'])) {
    $id = $_POST['id'];
    $nama = $_POST['nama'];
    $harga = $_POST['harga'];
    $stok = $_POST['stok'];

    $stmt = $pdo->prepare("UPDATE produk SET nama_produk=?, harga=?, stok=? WHERE id_produk=?");
    $stmt->execute([$nama, $harga, $stok, $id]);

    header("Location: produk.php");
    exit;
}

// ---------- FETCH DATA ----------
$stmt = $pdo->query("SELECT * FROM produk ORDER BY id_produk DESC");
$produk = $stmt->fetchAll();
?>

<div class="flex justify-between items-center mb-6">
    <h2 class="text-2xl font-semibold">Kelola Produk</h2>
    <button onclick="openModal()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded">+ Tambah Produk</button>
</div>

<table class="w-full border-collapse bg-white shadow-md">
    <thead class="bg-gray-900 text-white">
        <tr>
            <th class="py-2 px-3">ID</th>
            <th class="py-2 px-3">Nama Produk</th>
            <th class="py-2 px-3">Harga</th>
            <th class="py-2 px-3">Stok</th>
            <th class="py-2 px-3">Aksi</th>
        </tr>
    </thead>

    <tbody>
        <?php foreach ($produk as $p): ?>
            <tr class="border-b hover:bg-gray-100">
                <td class="py-2 px-3"><?= $p['id_produk']; ?></td>
                <td class="py-2 px-3"><?= $p['nama_produk']; ?></td>
                <td class="py-2 px-3">Rp <?= number_format($p['harga']); ?></td>
                <td class="py-2 px-3"><?= $p['stok']; ?></td>
                <td class="py-2 px-3">
                    <button 
                        onclick="editModal('<?= $p['id_produk']; ?>','<?= $p['nama_produk']; ?>','<?= $p['harga']; ?>','<?= $p['stok']; ?>')" 
                        class="bg-yellow-500 hover:bg-yellow-600 text-white px-3 py-1 rounded">
                        Edit
                    </button>
                    <a href="produk.php?delete=<?= $p['id_produk']; ?>" 
                       onclick="return confirm('Yakin mau hapus?')" 
                       class="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded">
                       Hapus
                    </a>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<!-- Modal Form -->
<div id="modal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex justify-center items-center">
    <div class="bg-white p-6 rounded shadow-lg w-96">
        <h3 class="text-xl font-bold mb-4" id="modalTitle">Tambah Produk</h3>

        <form method="POST">
            <input type="hidden" name="id" id="id">

            <label class="block mb-2">Nama Produk</label>
            <input type="text" name="nama" id="nama" class="border w-full p-2 mb-3" required>

            <label class="block mb-2">Harga</label>
            <input type="number" name="harga" id="harga" class="border w-full p-2 mb-3" required>

            <label class="block mb-2">Stok</label>
            <input type="number" name="stok" id="stok" class="border w-full p-2 mb-4" required>

            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeModal()" class="px-3 py-2 bg-gray-400 text-white rounded">Batal</button>
                <button type="submit" name="add" id="btnSubmit" class="px-3 py-2 bg-blue-600 text-white rounded">Simpan</button>
                <button type="submit" name="update" id="btnUpdate" class="hidden px-3 py-2 bg-green-600 text-white rounded">Update</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(){
    document.getElementById("modal").classList.remove("hidden");
    document.getElementById("modalTitle").innerText = "Tambah Produk";
    document.getElementById("btnSubmit").classList.remove("hidden");
    document.getElementById("btnUpdate").classList.add("hidden");
    document.getElementById("nama").value = "";
    document.getElementById("harga").value = "";
    document.getElementById("stok").value = "";
}

function editModal(id, nama, harga, stok){
    document.getElementById("modal").classList.remove("hidden");
    document.getElementById("modalTitle").innerText = "Edit Produk";
    document.getElementById("btnSubmit").classList.add("hidden");
    document.getElementById("btnUpdate").classList.remove("hidden");
    
    document.getElementById("id").value = id;
    document.getElementById("nama").value = nama;
    document.getElementById("harga").value = harga;
    document.getElementById("stok").value = stok;
}

function closeModal(){
    document.getElementById("modal").classList.add("hidden");
}
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
