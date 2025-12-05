<?php 
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/header.php'; 
?>

<div class="container mx-auto p-6">
    <h1 class="text-4xl font-extrabold text-gray-900 mb-8 border-b pb-2">
        <i class="fas fa-chart-line text-blue-600 mr-2"></i> Dashboard POS
    </h1>
    
    <p class="text-lg text-gray-600 mb-8">
        Selamat datang kembali! Berikut adalah ringkasan performa sistem Point of Sale Anda.
    </p>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-10">
        
        <div class="bg-white rounded-xl shadow-2xl p-6 border-l-4 border-blue-500 hover:shadow-3xl transition duration-300 transform hover:scale-105">
            <div class="flex items-center">
                <div class="p-3 bg-blue-100 rounded-full mr-4">
                    <i class="fas fa-shopping-cart text-blue-600 text-xl"></i>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 uppercase">Penjualan Hari Ini</p>
                    <p class="text-2xl font-bold text-gray-900">Rp 1.500.000</p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-2xl p-6 border-l-4 border-green-500 hover:shadow-3xl transition duration-300 transform hover:scale-105">
            <div class="flex items-center">
                <div class="p-3 bg-green-100 rounded-full mr-4">
                    <i class="fas fa-cubes text-green-600 text-xl"></i>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 uppercase">Total Produk</p>
                    <p class="text-2xl font-bold text-gray-900">250</p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-2xl p-6 border-l-4 border-yellow-500 hover:shadow-3xl transition duration-300 transform hover:scale-105">
            <div class="flex items-center">
                <div class="p-3 bg-yellow-100 rounded-full mr-4">
                    <i class="fas fa-user-plus text-yellow-600 text-xl"></i>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 uppercase">Pelanggan Baru (7 Hari)</p>
                    <p class="text-2xl font-bold text-gray-900">12</p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-2xl p-6 border-l-4 border-red-500 hover:shadow-3xl transition duration-300 transform hover:scale-105">
            <div class="flex items-center">
                <div class="p-3 bg-red-100 rounded-full mr-4">
                    <i class="fas fa-money-bill-wave text-red-600 text-xl"></i>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 uppercase">Pendapatan Total</p>
                    <p class="text-2xl font-bold text-gray-900">Rp 125.4 Juta</p>
                </div>
            </div>
        </div>
    </div>
    <hr class="my-8">

    <p class="text-md text-gray-500 text-center">
        Silakan gunakan menu navigasi utama untuk mengelola fitur-fitur seperti Produk, Pelanggan, dan Laporan.
    </p>

</div>
<?php require_once __DIR__ . '/footer.php'; ?>