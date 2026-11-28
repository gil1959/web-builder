import { User, Plan, AiProvider, BankAccount, Transaction, ApiConfig, Project } from '../types';

export const initialUser: User = {
  id: 1,
  name: 'Ahmad Fauzi',
  email: 'ahmad.fauzi@vibecoder.id',
  role: 'admin', // default to admin so user can immediately access and test Admin API settings & User features
  plan: 'pro',
  pro_expires_at: '2026-12-31 23:59:59',
  ai_credits: 85400,
};

export const initialPlans: Plan[] = [
  {
    id: 1,
    slug: 'starter_lifetime',
    name: 'Paket Pemula',
    type: 'one_time',
    price: 0,
    ai_credits_bonus: 50000,
    duration_days: null,
    allow_custom_domain: false,
    allow_source_export: false,
    allow_android_build: false,
    is_active: true,
    features: [
      'Alokasi 50.000 Kredit Token Kecerdasan Buatan',
      'Wildcard Subdomain Resmi Aktif Seketika',
      'Lingkungan Kerja PHP 8.3 dan SQLite PDO',
      'Dukungan Multi Provider DeepSeek dan Gemini',
      'Dukungan Komunitas Pengembang',
    ],
  },
  {
    id: 2,
    slug: 'pro_monthly',
    name: 'Paket Profesional',
    type: 'subscription',
    price: 150000,
    ai_credits_bonus: 250000,
    duration_days: 30,
    allow_custom_domain: true,
    allow_source_export: true,
    allow_android_build: true,
    is_active: true,
    features: [
      'Alokasi 250.000 Kredit Token Prioritas Tinggi',
      'Kompilasi Berkas Android APK dan AAB Siap Rilis',
      'Pemasangan Domain Kustom dengan Sertifikat SSL Otomatis',
      'Unduh Berkas Lengkap cPanel ZIP dan SQLite Mandiri',
      'Failover Otomatis DeepSeek V3, Gemini 2.5 Flash, GPT 4o mini',
      'Dukungan Teknis Prioritas Jam Kerja Penuh',
    ],
  },
  {
    id: 3,
    slug: 'topup_credits_100k',
    name: 'Isi Ulang Kredit Token',
    type: 'credit_topup',
    price: 50000,
    ai_credits_bonus: 100000,
    duration_days: null,
    allow_custom_domain: false,
    allow_source_export: false,
    allow_android_build: false,
    is_active: true,
    features: [
      'Penambahan 100.000 Kredit Token Instan',
      'Masa Aktif Selamanya Mengikuti Akun Pengguna',
      'Dapat Digunakan untuk Semua Proyek Aktif',
      'Tanpa Batasan Frekuensi Pembelian',
    ],
  },
];

export const initialAiProviders: AiProvider[] = [
  {
    id: 1,
    name: 'deepseek',
    label: 'DeepSeek V3 (Prioritas 1)',
    model_id: 'deepseek-chat',
    base_url: 'https://api.deepseek.com',
    api_key: '',
    priority: 1,
    status: 'active',
    cooldown_until: null,
    total_tokens_used: 142580,
    last_error: null,
  },
  {
    id: 2,
    name: 'gemini',
    label: 'Google Gemini 2.5 Flash (Prioritas 2)',
    model_id: 'gemini-2.5-flash',
    base_url: 'https://generativelanguage.googleapis.com/v1beta/openai',
    api_key: '',
    priority: 2,
    status: 'active',
    cooldown_until: null,
    total_tokens_used: 68420,
    last_error: null,
  },
  {
    id: 3,
    name: 'openai',
    label: 'OpenAI GPT 4o mini (Prioritas 3)',
    model_id: 'gpt-4o-mini',
    base_url: 'https://api.openai.com/v1',
    api_key: '',
    priority: 3,
    status: 'active',
    cooldown_until: null,
    total_tokens_used: 12900,
    last_error: null,
  },
];

export const initialBankAccounts: BankAccount[] = [
  {
    id: 1,
    bank_name: 'BCA (Bank Central Asia)',
    account_number: '8720194821',
    account_holder: 'PT VIBE CODER INDONESIA',
    is_active: true,
  },
  {
    id: 2,
    bank_name: 'Bank Mandiri',
    account_number: '1370019283719',
    account_holder: 'PT VIBE CODER INDONESIA',
    is_active: true,
  },
  {
    id: 3,
    bank_name: 'BRI (Bank Rakyat Indonesia)',
    account_number: '034101002938531',
    account_holder: 'PT VIBE CODER INDONESIA',
    is_active: true,
  },
  {
    id: 4,
    bank_name: 'BNI (Bank Negara Indonesia)',
    account_number: '1829304918',
    account_holder: 'PT VIBE CODER INDONESIA',
    is_active: true,
  },
];

export const initialTransactions: Transaction[] = [
  {
    id: 1,
    invoice_number: 'INV202611090001',
    user_id: 1,
    plan_id: 2,
    payment_type: 'tripay',
    payment_channel: 'QRIS Otomatis',
    tripay_reference: 'TRIPAY89123891',
    bank_account_id: null,
    base_amount: 150000,
    unique_code: 0,
    fee_amount: 1500,
    total_amount: 151500,
    payment_proof_path: null,
    status: 'paid',
    admin_notes: 'Pembayaran otomatis terverifikasi sistem',
    paid_at: '2026-11-09 14:22:10',
    expired_at: '2026-11-10 14:22:10',
    created_at: '2026-11-09 14:20:00',
  },
  {
    id: 2,
    invoice_number: 'INV202611110002',
    user_id: 1,
    plan_id: 2,
    payment_type: 'manual_transfer',
    payment_channel: 'Transfer BCA Manual',
    tripay_reference: null,
    bank_account_id: 1,
    base_amount: 150000,
    unique_code: 428,
    fee_amount: 0,
    total_amount: 150428,
    payment_proof_path: 'https://images.unsplash.com/photo-1554224155-8d04cb21cd6c?auto=format&fit=crop&w=600&q=80',
    status: 'waiting_verification',
    admin_notes: null,
    paid_at: null,
    expired_at: '2026-11-12 18:00:00',
    created_at: '2026-11-11 15:30:00',
  },
];

export const initialApiConfig: ApiConfig = {
  deepseek_api_key: '',
  deepseek_base_url: 'https://api.deepseek.com',
  deepseek_model: 'deepseek-chat',
  gemini_api_key: '',
  gemini_base_url: 'https://generativelanguage.googleapis.com/v1beta/openai',
  gemini_model: 'gemini-2.5-flash',
  openai_api_key: '',
  openai_base_url: 'https://api.openai.com/v1',
  openai_model: 'gpt-4o-mini',
  tripay_merchant_code: 'TP18928',
  tripay_api_key: '',
  tripay_private_key: '',
  tripay_mode: 'sandbox',
  base_domain: 'vibecoder.my.id',
  caddy_verify_url: 'https://vibecoder.my.id/api/internal/tls-check',
};

export const samplePhpIndex = `<?php
require_once __DIR__ . '/../includes/db.php';

// Ambil data produk dari database SQLite
$stmt = $pdo->query("SELECT * FROM products ORDER BY id DESC");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kasir Budi : Sistem Kasir Toko Retail</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-slate-50 text-slate-900 font-sans" x-data="kasirApp()">
    <header class="bg-blue-600 text-white shadow-sm">
        <div class="max-w-7xl mx-auto px-4 py-4 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 bg-white text-blue-600 rounded flex items-center justify-center font-bold text-xl">KB</div>
                <div>
                    <h1 class="text-xl font-bold tracking-tight">Kasir Budi Digital</h1>
                    <p class="text-xs text-blue-100">Sistem Penjualan Toko Retail Terintegrasi</p>
                </div>
            </div>
            <div class="flex items-center space-x-4">
                <span class="text-xs bg-blue-700 px-3 py-1.5 rounded text-white font-medium">PHP 8.3 & SQLite Aktif</span>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 py-6 grid grid-cols-1 lg:grid-cols-3 gap-6">
        <section class="lg:col-span-2 space-y-4">
            <div class="bg-white p-4 rounded shadow-sm flex items-center justify-between">
                <input type="text" x-model="searchQuery" placeholder="Cari nama barang atau kode produk..." class="w-full max-w-md px-3 py-2 border border-slate-200 rounded text-sm focus:outline-none focus:ring-1 focus:ring-blue-600">
                <button @click="showAddModal = true" class="ml-4 px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded hover:bg-blue-700">Tambah Barang</button>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                <template x-for="p in filteredProducts" :key="p.id">
                    <div class="bg-white p-4 rounded shadow-sm hover:shadow transition cursor-pointer flex flex-col justify-between" @click="addToCart(p)">
                        <div>
                            <span class="text-xs text-blue-600 font-medium" x-text="p.category"></span>
                            <h3 class="font-bold text-slate-800 text-sm mt-1" x-text="p.name"></h3>
                            <p class="text-xs text-slate-500 mt-0.5">Stok : <span x-text="p.stock"></span></p>
                        </div>
                        <div class="mt-4 flex items-center justify-between">
                            <span class="font-bold text-blue-600 text-sm" x-text="formatRupiah(p.price)"></span>
                            <span class="text-xs bg-slate-100 text-slate-700 px-2 py-1 rounded">Pilih</span>
                        </div>
                    </div>
                </template>
            </div>
        </section>

        <section class="bg-white p-5 rounded shadow-sm h-fit">
            <h2 class="font-bold text-slate-800 text-base border-b pb-3">Ringkasan Transaksi</h2>
            <div class="divide-y divide-slate-100 my-3 max-h-72 overflow-y-auto">
                <template x-for="item in cart" :key="item.id">
                    <div class="py-2.5 flex items-center justify-between text-sm">
                        <div>
                            <p class="font-medium text-slate-800" x-text="item.name"></p>
                            <p class="text-xs text-slate-400" x-text="item.qty + ' x ' + formatRupiah(item.price)"></p>
                        </div>
                        <div class="flex items-center space-x-2">
                            <button @click="reduceQty(item)" class="w-6 h-6 bg-slate-100 rounded text-slate-700 text-xs font-bold">-</button>
                            <span class="font-medium text-xs" x-text="item.qty"></span>
                            <button @click="addToCart(item)" class="w-6 h-6 bg-slate-100 rounded text-slate-700 text-xs font-bold">+</button>
                        </div>
                    </div>
                </template>
                <div x-show="cart.length === 0" class="py-8 text-center text-xs text-slate-400">Keranjang transaksi masih kosong</div>
            </div>

            <div class="pt-3 border-t space-y-2 text-sm">
                <div class="flex justify-between text-slate-600">
                    <span>Subtotal</span>
                    <span class="font-medium" x-text="formatRupiah(totalAmount)"></span>
                </div>
                <div class="flex justify-between text-slate-800 font-bold text-base">
                    <span>Total Pembayaran</span>
                    <span class="text-blue-600" x-text="formatRupiah(totalAmount)"></span>
                </div>
                <button @click="checkout()" :disabled="cart.length === 0" class="w-full py-2.5 mt-3 bg-blue-600 disabled:bg-slate-300 text-white font-medium rounded text-sm hover:bg-blue-700 transition">
                    Selesaikan Transaksi
                </button>
            </div>
        </section>
    </main>

    <script>
        function kasirApp() {
            return {
                searchQuery: '',
                products: <?php echo json_encode($products); ?>,
                cart: [],
                showAddModal: false,
                get filteredProducts() {
                    if (!this.searchQuery) return this.products;
                    return this.products.filter(p => p.name.toLowerCase().includes(this.searchQuery.toLowerCase()));
                },
                get totalAmount() {
                    return this.cart.reduce((sum, item) => sum + (item.price * item.qty), 0);
                },
                addToCart(product) {
                    const existing = this.cart.find(c => c.id === product.id);
                    if (existing) {
                        existing.qty++;
                    } else {
                        this.cart.push({ ...product, qty: 1 });
                    }
                },
                reduceQty(item) {
                    const idx = this.cart.findIndex(c => c.id === item.id);
                    if (idx > -1) {
                        if (this.cart[idx].qty > 1) {
                            this.cart[idx].qty--;
                        } else {
                            this.cart.splice(idx, 1);
                        }
                    }
                },
                formatRupiah(num) {
                    return 'Rp ' + Number(num).toLocaleString('id-ID');
                },
                checkout() {
                    alert('Transaksi berhasil diproses dengan nominal ' + this.formatRupiah(this.totalAmount));
                    this.cart = [];
                }
            }
        }
    </script>
</body>
</html>`;

export const samplePhpApi = `<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    if ($method === 'GET' && $action === 'products') {
        $stmt = $pdo->query("SELECT * FROM products ORDER BY id DESC");
        echo json_encode([
            'status' => 'success',
            'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)
        ]);
        exit;
    }

    if ($method === 'POST' && $action === 'add_product') {
        $data = json_decode(file_get_contents('php://input'), true);
        $stmt = $pdo->prepare("INSERT INTO products (name, category, price, stock) VALUES (:name, :category, :price, :stock)");
        $stmt->execute([
            ':name' => $data['name'],
            ':category' => $data['category'],
            ':price' => $data['price'],
            ':stock' => $data['stock']
        ]);
        echo json_encode([
            'status' => 'success',
            'id' => $pdo->lastInsertId(),
            'message' => 'Produk berhasil ditambahkan'
        ]);
        exit;
    }

    echo json_encode(['status' => 'error', 'message' => 'Aksi API tidak valid']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}`;

export const samplePhpDb = `<?php
// includes/db.php
// Inisialisasi Otomatis Database SQLite Menggunakan PDO Prepared Statements

$dbPath = __DIR__ . '/../db/database.sqlite';
$dbDir = dirname($dbPath);

if (!file_exists($dbDir)) {
    mkdir($dbDir, 0755, true);
}

try {
    $pdo = new PDO("sqlite:" . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Buat tabel jika belum ada
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS products (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            category TEXT NOT NULL,
            price REAL NOT NULL,
            stock INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS transactions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            invoice_code TEXT NOT NULL,
            total_price REAL NOT NULL,
            status TEXT DEFAULT 'completed',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
    ");

    // Inisialisasi data awal jika tabel produk masih kosong
    $check = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
    if ($check == 0) {
        $stmt = $pdo->prepare("INSERT INTO products (name, category, price, stock) VALUES (?, ?, ?, ?)");
        $samples = [
            ['Beras Premium Pandan Wangi 5kg', 'Sembako', 78000, 35],
            ['Minyak Goreng Sawit 2 Liter', 'Sembako', 34500, 50],
            ['Gula Pasir Kristal 1kg', 'Sembako', 17500, 60],
            ['Kopi Bubuk Arabika 200g', 'Minuman', 42000, 20],
            ['Teh Celup Melati Kotak', 'Minuman', 9500, 45],
            ['Susu UHT Cokelat 1 Liter', 'Minuman', 21000, 28],
            ['Sabun Cuci Piring Jeruk Nipis 750ml', 'Pembersih', 14000, 40]
        ];
        foreach ($samples as $s) {
            $stmt->execute($s);
        }
    }
} catch (PDOException $e) {
    die("Koneksi Database SQLite Gagal: " . $e->getMessage());
}`;

export const initialProjects: Project[] = [
  {
    id: 1,
    user_id: 1,
    name: 'Kasir Budi Retail POS',
    subdomain: 'kasirbudi',
    custom_domain: 'kasirbudi.com',
    custom_domain_verified: true,
    storage_path: '/var/www/workspaces/kasirbudi',
    status: 'active',
    android_package_name: 'com.vibecoder.kasirbudi',
    android_app_name: 'Kasir Budi Digital',
    apk_file_path: 'builds/1/app-release.apk',
    aab_file_path: 'builds/1/app-release.aab',
    build_status: 'success',
    build_logs: [
      '[Capacitor] Inisialisasi direktori android_build selesai',
      '[Capacitor] Target URL terhubung https://kasirbudi.vibecoder.my.id',
      '[Gradle] Mengompilasi berkas APK mode Debug selesai',
      '[Gradle] Mengompilasi bundel AAB mode Release selesai',
      '[Selesai] Paket Android siap diunduh'
    ],
    created_at: '2026-11-10 09:15:00',
    updated_at: '2026-11-11 14:20:00',
    app_type: 'Point of Sale Retail',
    files: [
      {
        path: 'public/index.php',
        name: 'index.php',
        content: samplePhpIndex,
        language: 'php',
      },
      {
        path: 'public/api.php',
        name: 'api.php',
        content: samplePhpApi,
        language: 'php',
      },
      {
        path: 'includes/db.php',
        name: 'db.php',
        content: samplePhpDb,
        language: 'php',
      },
      {
        path: 'db/database.sqlite',
        name: 'database.sqlite',
        content: '[SQLite Binary File Structure: Tables products, transactions]',
        language: 'sql',
      },
      {
        path: 'README.md',
        name: 'README.md',
        content: '# Kasir Budi : Dokumentasi Aplikasi\n\nAplikasi dibangun otomatis menggunakan VibeCoder PaaS.\nStack: PHP 8.3 Native, SQLite PDO, Tailwind CSS, Alpine.js.\nSiap diekspor langsung ke cPanel atau dikompilasi menjadi APK Android.',
        language: 'markdown',
      },
    ],
    database: [
      {
        name: 'products',
        columns: ['id', 'name', 'category', 'price', 'stock', 'created_at'],
        records: [
          { id: 1, name: 'Beras Premium Pandan Wangi 5kg', category: 'Sembako', price: 78000, stock: 35, created_at: '2026-11-10 10:00:00' },
          { id: 2, name: 'Minyak Goreng Sawit 2 Liter', category: 'Sembako', price: 34500, stock: 50, created_at: '2026-11-10 10:00:00' },
          { id: 3, name: 'Gula Pasir Kristal 1kg', category: 'Sembako', price: 17500, stock: 60, created_at: '2026-11-10 10:00:00' },
          { id: 4, name: 'Kopi Bubuk Arabika 200g', category: 'Minuman', price: 42000, stock: 20, created_at: '2026-11-10 10:00:00' },
          { id: 5, name: 'Teh Celup Melati Kotak', category: 'Minuman', price: 9500, stock: 45, created_at: '2026-11-10 10:00:00' },
          { id: 6, name: 'Susu UHT Cokelat 1 Liter', category: 'Minuman', price: 21000, stock: 28, created_at: '2026-11-10 10:00:00' },
          { id: 7, name: 'Sabun Cuci Piring 750ml', category: 'Pembersih', price: 14000, stock: 40, created_at: '2026-11-10 10:00:00' },
        ],
      },
      {
        name: 'transactions',
        columns: ['id', 'invoice_code', 'total_price', 'status', 'created_at'],
        records: [
          { id: 1, invoice_code: 'TRX2026111101', total_price: 112500, status: 'completed', created_at: '2026-11-11 11:20:00' },
          { id: 2, invoice_code: 'TRX2026111102', total_price: 63000, status: 'completed', created_at: '2026-11-11 13:45:00' },
        ],
      },
    ],
  },
  {
    id: 2,
    user_id: 1,
    name: 'Sistem Inventaris Gudang',
    subdomain: 'inventarisgudang',
    custom_domain: null,
    custom_domain_verified: false,
    storage_path: '/var/www/workspaces/inventarisgudang',
    status: 'active',
    android_package_name: 'com.vibecoder.inventarisgudang',
    android_app_name: 'Inventaris Gudang Pintar',
    apk_file_path: null,
    aab_file_path: null,
    build_status: 'idle',
    build_logs: [],
    created_at: '2026-11-11 08:30:00',
    updated_at: '2026-11-11 09:00:00',
    app_type: 'Manajemen Inventaris Stok',
    files: [
      {
        path: 'public/index.php',
        name: 'index.php',
        content: '<?php echo "Sistem Manajemen Stok Gudang Aktif"; ?>',
        language: 'php',
      },
    ],
    database: [
      {
        name: 'inventory',
        columns: ['id', 'sku', 'item_name', 'qty_in_stock', 'rack_location'],
        records: [
          { id: 1, sku: 'SKU001', item_name: 'Karton Pembungkus Tebal', qty_in_stock: 450, rack_location: 'Gudang A1' },
          { id: 2, sku: 'SKU002', item_name: 'Plastik Bubble Wrap 50m', qty_in_stock: 80, rack_location: 'Gudang B3' },
        ],
      },
    ],
  },
];

