<?php
require_once __DIR__ . '/../config/member_helper.php';
require_once __DIR__ . '/../config/laporan_helper.php';

$idUmum = siapkan_member($pdo);   // id "Pelanggan Umum" (dibuat otomatis bila belum ada)
siapkan_kolom_kasir($pdo);        // kolom id_kasir untuk mencatat kasir yang memproses transaksi

// Hanya pelanggan yang sudah menjadi member
$customers = $pdo->query("
    SELECT * FROM tbl_pelanggan
    WHERE is_member = 1
    ORDER BY nama_pelanggan
")->fetchAll(PDO::FETCH_ASSOC);

$products = $pdo->query("
    SELECT * FROM tbl_produk
    WHERE stok > 0
    ORDER BY nama_produk
")->fetchAll(PDO::FETCH_ASSOC);

$recent = $pdo->query("
    SELECT t.*, p.nama_pelanggan, a.nama AS nama_kasir
    FROM tbl_transaksi t
    LEFT JOIN tbl_pelanggan p ON p.id_pelanggan = t.id_pelanggan
    LEFT JOIN tbl_akun a ON a.id_akun = t.id_kasir
    ORDER BY t.id_transaksi DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

$jumlahTransaksi = (int) $pdo->query("
    SELECT COUNT(*) FROM tbl_transaksi
")->fetchColumn();

$formatRupiah = fn($angka) => 'Rp ' . number_format((float) $angka, 0, ',', '.');

// ======================================================
// PENGATURAN QRIS
// $qrisStatis : teks QRIS statis toko (lihat petunjuk pemasangan).
//               Dengan teks ini, QR otomatis memuat nominal transaksi.
// qris.jpeg    : gambar QRIS toko, simpan di folder utama tokoku (sejajar index.php).
//               Jika file ini ada, gambar inilah yang ditampilkan
//               (pelanggan mengetik nominal sendiri). Jika tidak ada,
//               dipakai QR otomatis dari $qrisStatis.
// ======================================================
$qrisNamaToko = 'TokoKu, Sembako';
$qrisNmid      = 'ID1026539238448';
$qrisKota      = 'Kab. Ponorogo';
$qrisStatis   = '00020101021126570011ID.DANA.WWW011893600915303285215002090328521500303UMI51440014ID.CO.QRIS.WWW0215ID10265392384480303UMI5204549953033605802ID5915TokoKu, Sembako6013Kab. Ponorogo610563463630444D8';
$qrisGambar   = is_file(__DIR__ . '/../qris.jpeg') ? 'qris.jpeg' : '';
?>

<style>
.metode-bayar { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 4px; }
.metode-bayar label { margin: 0; cursor: pointer; }
.metode-bayar input { position: absolute; opacity: 0; pointer-events: none; }
.metode-card {
    display: flex; align-items: center; gap: 12px;
    padding: 14px 16px;
    border: 1.5px solid #d9e2e0; border-radius: 14px; background: #fff;
    transition: border-color .15s, background .15s;
}
.metode-card i { font-size: 22px; color: #0f5f5a; }
.metode-card strong { display: block; font-size: 14px; }
.metode-card small { color: #5d6f6d; font-size: 12px; }
.metode-bayar input:checked + .metode-card { border-color: #0f5f5a; background: #eaf5f3; }
.metode-bayar input:focus-visible + .metode-card { outline: 3px solid #ffc83d; outline-offset: 2px; }

.qris-panel {
    display: grid; grid-template-columns: auto 1fr; gap: 20px; align-items: center;
    margin: 14px 0 4px; padding: 18px;
    border: 1.5px dashed #9dc4c0; border-radius: 16px; background: #fbfdfc;
}
.qris-panel[hidden] { display: none; }
.qris-kotak {
    width: 260px; height: 260px; padding: 20px;
    display: grid; place-items: center;
    background: #fff; border: 1px solid #d9e2e0; border-radius: 14px;
}
/* QR digambar besar lalu ditampilkan 220px agar tetap tajam di layar HP/retina */
.qris-kotak img, .qris-kotak canvas { width: 220px !important; height: 220px !important; display: block; }
.qris-kotak.qris-foto { width: 340px; height: auto; padding: 8px; }
.qris-kotak.qris-foto a { display: block; }
.qris-kotak.qris-foto img { width: 100% !important; height: auto !important; cursor: zoom-in; }
.qris-toko { margin: 0 0 12px; padding-bottom: 12px; border-bottom: 1px solid #e3ebe9; }
.qris-toko strong { display: block; font-size: 16px; color: #12201f; }
.qris-toko small { display: block; font-size: 12px; color: #5d6f6d; margin-top: 2px; line-height: 1.5; }
.qris-toko .qris-satu { display: inline-block; margin-top: 8px; padding: 3px 10px; font-size: 11px; font-weight: 700; letter-spacing: .3px; color: #0f5f5a; background: #eaf5f3; border-radius: 999px; }
.qris-info strong.qris-judul { display: block; font-size: 13px; color: #5d6f6d; font-weight: 600; }
.qris-info .qris-nominal { display: block; font-size: 28px; font-weight: 800; color: #0f5f5a; margin: 4px 0 10px; letter-spacing: -.5px; }
.qris-info p { font-size: 13px; color: #5d6f6d; margin: 0 0 12px; line-height: 1.5; }
.qris-konfirmasi { display: flex; align-items: flex-start; gap: 10px; font-size: 13px; font-weight: 600; cursor: pointer; }
.qris-konfirmasi input { width: 18px; height: 18px; margin-top: 1px; accent-color: #0f5f5a; flex-shrink: 0; }
@media (max-width: 600px) {
    .qris-panel { grid-template-columns: 1fr; justify-items: center; text-align: center; }
    .qris-konfirmasi { text-align: left; }
}
</style>

<div class="page-dashboard">

    <div class="page-intro">
        <div>
            <h2>Transaksi Penjualan</h2>
            <p>Buat transaksi baru dan pantau penjualan TokoKita.</p>
        </div>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <?php if ($recent): ?>
                <a href="struk.php?id=<?= (int) $recent[0]['id_transaksi'] ?>&auto=1"
                   target="_blank" rel="noopener"
                   class="dashboard-button dashboard-button-light">
                    <i class="bi bi-printer"></i>
                    Cetak Struk Terbaru
                </a>
            <?php endif; ?>
            <a href="barcode.php" target="_blank" rel="noopener"
               class="dashboard-button dashboard-button-light">
                <i class="bi bi-upc-scan"></i>
                Cetak Barcode Produk
            </a>
            <span class="dashboard-badge">
                <i class="bi bi-receipt"></i>
                <?= number_format($jumlahTransaksi) ?> Transaksi
            </span>
        </div>
    </div>

    <div class="page-grid">

        <section class="dashboard-panel">
            <div class="panel-heading">
                <div>
                    <h3>Buat Transaksi Baru</h3>
                    <p>Pilih pelanggan dan produk yang dibeli.</p>
                </div>
                <span class="panel-icon"><i class="bi bi-cart-plus-fill"></i></span>
            </div>

            <?php if (!$products): ?>
                <div class="dashboard-info">
                    <i class="bi bi-info-circle"></i>
                    <div>
                        <strong>Data Belum Lengkap</strong>
                        <p>Pastikan tersedia produk dengan stok lebih dari nol sebelum membuat transaksi.</p>
                        <div class="mt-2">
                            <a href="index.php?page=produk">Kelola Produk</a>
                            &nbsp;·&nbsp;
                            <a href="index.php?page=pelanggan">Kelola Pelanggan</a>
                        </div>
                    </div>
                </div>
            <?php else: ?>

                <form action="actions/transaksi_kasir.php" method="post" class="form-dashboard" id="transactionForm">

                    <label>Pelanggan</label>
                    <select class="form-select" name="id_pelanggan" id="customerSelect" required>
                        <option value="<?= (int) $idUmum ?>" selected>Pelanggan Umum (bukan member)</option>
                        <?php if ($customers): ?>
                            <optgroup label="Member TokoKita">
                                <?php foreach ($customers as $customer): ?>
                                    <option value="<?= (int) $customer['id_pelanggan'] ?>"
                                            data-rfid="<?= e($customer['rfid_uid'] ?? '') ?>"
                                            data-name="<?= e($customer['nama_pelanggan']) ?>">
                                        <?= e($customer['nama_pelanggan']) ?> — <?= e($customer['no_member'] ?? '') ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endif; ?>
                    </select>
                    <small class="text-muted d-block">Biarkan "Pelanggan Umum" jika pembeli bukan member.</small>

                    <label for="memberScan">Scan Kartu Member (RFID)</label>
                    <input class="form-control" type="text" id="memberScan" autocomplete="off"
                           placeholder="Tempelkan kartu member ke reader (opsional)">
                    <small id="memberInfo" class="d-block mb-2" aria-live="polite"></small>

                    <label for="scanInput">Scan Barcode</label>
                    <input class="form-control" type="text" id="scanInput" autocomplete="off"
                           placeholder="Arahkan scanner ke barcode, lalu tekan Enter">
                    <small id="scanInfo" class="d-block mb-2" aria-live="polite"></small>

                    <label>Produk</label>
                    <select class="form-select" name="id_produk" id="productSelect" required>
                        <option value="">Pilih produk</option>
                        <?php foreach ($products as $product): ?>
                            <option
                                value="<?= (int) $product['id_produk'] ?>"
                                data-price="<?= e($product['harga']) ?>"
                                data-stock="<?= (int) $product['stok'] ?>"
                                data-name="<?= e($product['nama_produk']) ?>"
                                data-barcode="<?= e($product['barcode'] ?? '') ?>"
                            >
                                <?= e($product['nama_produk']) ?>
                                — <?= $formatRupiah($product['harga']) ?>
                                — Stok <?= (int) $product['stok'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <div class="row">
                        <div class="col-md-6">
                            <label>Jumlah</label>
                            <input
                                class="form-control"
                                type="number"
                                name="jumlah"
                                id="quantityInput"
                                min="1"
                                value="1"
                                required
                            >
                            <small class="text-muted" id="stockInfo"></small>
                        </div>

                        <div class="col-md-6">
                            <label>Tanggal Transaksi</label>
                            <input
                                class="form-control"
                                type="date"
                                name="tanggal"
                                value="<?= date('Y-m-d') ?>"
                                required
                            >
                        </div>
                    </div>

                    <label>Metode Pembayaran</label>
                    <div class="metode-bayar">
                        <label>
                            <input type="radio" name="metode_bayar" value="tunai" checked>
                            <span class="metode-card">
                                <i class="bi bi-cash-coin"></i>
                                <span><strong>Tunai</strong><small>Bayar di kasir</small></span>
                            </span>
                        </label>
                        <label>
                            <input type="radio" name="metode_bayar" value="qris">
                            <span class="metode-card">
                                <i class="bi bi-qr-code"></i>
                                <span><strong>QRIS</strong><small>Scan dengan e-wallet atau mobile banking</small></span>
                            </span>
                        </label>
                    </div>

                    <div class="qris-panel" id="qrisPanel" hidden>
                        <div class="qris-kotak" id="qrisKotak"></div>
                        <div class="qris-info">
                            <div class="qris-toko">
                                <strong><?= htmlspecialchars($qrisNamaToko, ENT_QUOTES, 'UTF-8') ?></strong>
                                <small>NMID: <?= htmlspecialchars($qrisNmid, ENT_QUOTES, 'UTF-8') ?> &middot; <?= htmlspecialchars($qrisKota, ENT_QUOTES, 'UTF-8') ?></small>
                                <small>Buka e-wallet atau mobile banking, pilih Scan, lalu cek nama toko dan nominal sebelum membayar.</small>
                                <span class="qris-satu">SATU QRIS UNTUK SEMUA</span>
                            </div>
                            <strong class="qris-judul">Total yang harus dibayar</strong>
                            <span class="qris-nominal" id="qrisNominal">Rp 0</span>
                            <p id="qrisPesan"></p>
                            <label class="qris-konfirmasi">
                                <input type="checkbox" name="qris_lunas" value="1" id="qrisLunas">
                                <span>Pembayaran sudah masuk (cek notifikasi di aplikasi toko)</span>
                            </label>
                        </div>
                    </div>

                    <div class="dashboard-total">
                        <span>Estimasi Total Belanja</span>
                        <strong id="totalPreview">Rp 0</strong>
                    </div>

                    <button class="dashboard-button dashboard-button-primary w-100 mt-3" type="submit">
                        <i class="bi bi-check-circle"></i>
                        Simpan Transaksi
                    </button>

                </form>
            <?php endif; ?>
        </section>

        <section class="dashboard-panel">
            <div class="panel-heading">
                <div>
                    <h3>Alur Transaksi</h3>
                    <p>Langkah proses penjualan.</p>
                </div>
                <span class="panel-icon"><i class="bi bi-list-check"></i></span>
            </div>

            <div class="dashboard-steps">
                <div class="dashboard-step">
                    <span class="dashboard-step-number">1</span>
                    <div>
                        <strong>Pilih Pelanggan</strong>
                        <small>Hubungkan transaksi dengan pelanggan.</small>
                    </div>
                </div>

                <div class="dashboard-step">
                    <span class="dashboard-step-number">2</span>
                    <div>
                        <strong>Pilih Produk dan Jumlah</strong>
                        <small>Pilih produk sesuai stok yang tersedia.</small>
                    </div>
                </div>

                <div class="dashboard-step">
                    <span class="dashboard-step-number">3</span>
                    <div>
                        <strong>Simpan Transaksi</strong>
                        <small>Sistem menyimpan data penjualan.</small>
                    </div>
                </div>

                <div class="dashboard-step">
                    <span class="dashboard-step-number">4</span>
                    <div>
                        <strong>Stok Diperbarui</strong>
                        <small>Stok produk berkurang sesuai jumlah pembelian.</small>
                    </div>
                </div>
            </div>

            <div class="dashboard-info mt-4">
                <i class="bi bi-database-check"></i>
                <div>
                    <strong>Informasi Database</strong>
                    <p>Pastikan proses penyimpanan transaksi dan pengurangan stok ditangani oleh file actions/transaksi.php.</p>
                </div>
            </div>
        </section>

    </div>

    <section class="dashboard-panel">
        <div class="panel-heading">
            <div>
                <h3>Transaksi Terakhir</h3>
                <p>10 transaksi terbaru yang tersimpan.</p>
            </div>
            <span class="dashboard-badge">
                <i class="bi bi-clock-history"></i>
                Terbaru
            </span>
        </div>

        <div class="table-responsive-custom">
            <table class="dashboard-table">
                <thead>
                    <tr>
                        <th>ID Transaksi</th>
                        <th>Pelanggan</th>
                        <th>Kasir</th>
                        <th>Tanggal</th>
                        <th>Total Belanja</th>
                        <th>Pembayaran</th>
                        <th class="text-end">Struk</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent as $row): ?>
                        <tr>
                            <td><strong>#TRX-<?= (int) $row['id_transaksi'] ?></strong></td>
                            <td><?= e($row['nama_pelanggan'] ?? '-') ?></td>
                            <td><?= e($row['nama_kasir'] ?? '-') ?></td>
                            <td><?= e($row['tanggal']) ?></td>
                            <td><strong><?= $formatRupiah($row['total_belanja']) ?></strong></td>
                            <td>
                                <?php if (($row['metode_bayar'] ?? 'tunai') === 'qris'): ?>
                                    <span class="dashboard-badge"><i class="bi bi-qr-code"></i> QRIS</span>
                                <?php else: ?>
                                    <span class="dashboard-badge dashboard-badge-orange"><i class="bi bi-cash-coin"></i> Tunai</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <a href="struk.php?id=<?= (int) $row['id_transaksi'] ?>"
                                   target="_blank" rel="noopener"
                                   class="dashboard-button dashboard-button-light"
                                   title="Cetak struk">
                                    <i class="bi bi-printer"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (!$recent): ?>
                        <tr><td colspan="7" class="dashboard-empty">
                            <i class="bi bi-receipt"></i>Belum ada transaksi penjualan.
                        </td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const productSelect = document.getElementById('productSelect');
    const quantityInput = document.getElementById('quantityInput');
    const totalPreview = document.getElementById('totalPreview');
    const stockInfo = document.getElementById('stockInfo');

    if (!productSelect || !quantityInput || !totalPreview) return;

    function updateTotal() {
        const option = productSelect.options[productSelect.selectedIndex];
        const price = Number(option?.dataset.price || 0);
        const stock = Number(option?.dataset.stock || 0);

        let quantity = Math.max(1, Number(quantityInput.value || 1));

        if (stock > 0 && quantity > stock) {
            quantity = stock;
            quantityInput.value = stock;
        }

        const total = price * quantity;

        totalPreview.textContent = 'Rp ' + total.toLocaleString('id-ID');
        totalBerubah(total);
        quantityInput.max = stock > 0 ? stock : '';

        stockInfo.textContent = option?.value
            ? 'Stok tersedia: ' + stock + ' unit'
            : '';
    }

    // ----- Scan barcode: kode "TK000012" -> produk dengan ID 12 -----
    const scanInput = document.getElementById('scanInput');
    const scanInfo = document.getElementById('scanInfo');

    function scanMessage(text, ok) {
        scanInfo.textContent = text;
        scanInfo.style.color = ok ? '#8a6500' : '#dc2626';
    }

    if (scanInput) {
        scanInput.focus();

        scanInput.addEventListener('keydown', function (event) {
            if (event.key !== 'Enter') return;
            event.preventDefault(); // scanner mengirim Enter; jangan kirim formulir

            const kode = scanInput.value.trim();
            scanInput.value = '';

            if (kode === '') return;

            const options = Array.from(productSelect.options);

            // 1) cocokkan dengan barcode produk yang tersimpan (barcode kemasan)
            let option = options.find(function (o) {
                return o.dataset.barcode && o.dataset.barcode.toLowerCase() === kode.toLowerCase();
            });

            // 2) cadangan: label buatan sendiri, mis. TK000012
            if (!option) {
                const label = kode.match(/^TK(\d+)$/i);
                if (label) {
                    const idLabel = String(parseInt(label[1], 10));
                    option = options.find(function (o) { return o.value === idLabel; });
                }
            }

            if (!option) {
                scanMessage('Kode "' + kode + '" belum terdaftar atau stok habis. Daftarkan di menu Produk (kolom Barcode).', false);
                return;
            }

            const id = option.value;

            const stock = Number(option.dataset.stock || 0);

            if (productSelect.value === id) {
                // produk yang sama dipindai lagi: tambah jumlah
                const next = Number(quantityInput.value || 1) + 1;
                if (next > stock) {
                    scanMessage('Stok ' + option.dataset.name + ' hanya ' + stock + ' unit.', false);
                    return;
                }
                quantityInput.value = next;
            } else {
                productSelect.value = id;
                quantityInput.value = 1;
            }

            updateTotal();
            scanMessage(option.dataset.name + ' x ' + quantityInput.value, true);
        });
    }

    // Jika fokus hilang, ketikan scanner tetap masuk ke kolom scan
    if (scanInput) {
        document.addEventListener('keydown', function (event) {
            const tag = (document.activeElement && document.activeElement.tagName) || '';
            if (['INPUT', 'SELECT', 'TEXTAREA'].includes(tag)) return;
            if (event.ctrlKey || event.altKey || event.metaKey) return;
            if (event.key.length === 1) scanInput.focus();
        });
    }

    // ----- Scan kartu member (RFID) -> memilih member otomatis -----
    const memberScan = document.getElementById('memberScan');
    const memberInfo = document.getElementById('memberInfo');
    const customerSelect = document.getElementById('customerSelect');

    if (memberScan && customerSelect) {
        memberScan.addEventListener('keydown', function (event) {
            if (event.key !== 'Enter') return;
            event.preventDefault();

            const uid = memberScan.value.trim().toUpperCase();
            memberScan.value = '';
            if (uid === '') return;

            const option = Array.from(customerSelect.options).find(function (o) {
                return o.dataset.rfid && o.dataset.rfid.toUpperCase() === uid;
            });

            if (!option) {
                memberInfo.textContent = 'Kartu belum terdaftar sebagai member.';
                memberInfo.style.color = '#dc2626';
                return;
            }

            customerSelect.value = option.value;
            memberInfo.textContent = 'Member: ' + option.dataset.name;
            memberInfo.style.color = '#8a6500';
            if (scanInput) scanInput.focus();
        });
    }

    // ----- QRIS: ubah QRIS statis toko menjadi QRIS dinamis bernominal -----
    const qrisStatis = <?= json_encode($qrisStatis) ?>;
    const qrisGambar = <?= json_encode($qrisGambar) ?>;
    const qrisPanel = document.getElementById('qrisPanel');
    const qrisKotak = document.getElementById('qrisKotak');
    const qrisNominal = document.getElementById('qrisNominal');
    const qrisPesan = document.getElementById('qrisPesan');
    const qrisLunas = document.getElementById('qrisLunas');
    let totalSekarang = 0;

    // CRC16-CCITT (sesuai standar QRIS / EMVCo)
    function crc16(teks) {
        let crc = 0xFFFF;
        for (let i = 0; i < teks.length; i++) {
            crc ^= teks.charCodeAt(i) << 8;
            for (let j = 0; j < 8; j++) {
                crc = (crc & 0x8000) ? ((crc << 1) ^ 0x1021) : (crc << 1);
                crc &= 0xFFFF;
            }
        }
        return crc.toString(16).toUpperCase().padStart(4, '0');
    }

    function bacaTLV(teks) {
        const hasil = [];
        let i = 0;
        while (i < teks.length) {
            const len = parseInt(teks.substr(i + 2, 2), 10);
            if (isNaN(len)) return null;
            hasil.push({ tag: teks.substr(i, 2), val: teks.substr(i + 4, len) });
            i += 4 + len;
        }
        return hasil;
    }

    function buatQrisDinamis(statis, nominal) {
        const s = statis.trim();
        if (s.length < 30 || crc16(s.slice(0, -4)) !== s.slice(-4).toUpperCase()) return null;

        const tlv = bacaTLV(s.slice(0, -8));   // buang "6304" + CRC lama
        if (!tlv) return null;

        const data = tlv
            .filter(function (t) { return t.tag !== '54' && t.tag !== '63'; })
            .map(function (t) { return t.tag === '01' ? { tag: '01', val: '12' } : t; });

        const nominalTag = { tag: '54', val: String(Math.round(nominal)) };
        const posisi = data.findIndex(function (t) { return parseInt(t.tag, 10) > 54; });
        if (posisi === -1) data.push(nominalTag); else data.splice(posisi, 0, nominalTag);

        const badan = data.map(function (t) {
            return t.tag + String(t.val.length).padStart(2, '0') + t.val;
        }).join('') + '6304';

        return badan + crc16(badan);
    }

    // Gambar QR dengan ukuran kelipatan jumlah modul, jadi tiap kotak QR
    // berpiksel utuh (tidak buram). Tampilan akhirnya diperkecil lewat CSS.
    function gambarQrTajam(kode) {
        const opsi = { text: kode, width: 720, height: 720, correctLevel: QRCode.CorrectLevel.M };
        try {
            const uji = new QRCode(qrisKotak, opsi);
            const modul = uji._oQRCode.getModuleCount();
            const ukuran = modul * Math.ceil(720 / modul);
            qrisKotak.innerHTML = '';
            opsi.width = ukuran;
            opsi.height = ukuran;
        } catch (e) {
            qrisKotak.innerHTML = '';
        }
        new QRCode(qrisKotak, opsi);
    }

    function metodeDipilih() {
        const r = document.querySelector('input[name="metode_bayar"]:checked');
        return r ? r.value : 'tunai';
    }

    function tampilkanQris() {
        if (!qrisPanel) return;

        const pakaiQris = metodeDipilih() === 'qris';
        qrisPanel.hidden = !pakaiQris;
        qrisLunas.required = pakaiQris;

        if (!pakaiQris) {
            qrisLunas.checked = false;
            return;
        }

        qrisNominal.textContent = 'Rp ' + totalSekarang.toLocaleString('id-ID');
        qrisKotak.innerHTML = '';
        qrisKotak.classList.remove('qris-foto');

        if (qrisGambar) {
            // Gambar QRIS toko (qris.jpeg) ditampilkan langsung
            qrisKotak.classList.add('qris-foto');
            const tautan = document.createElement('a');
            tautan.href = qrisGambar;
            tautan.target = '_blank';
            tautan.rel = 'noopener';
            const img = document.createElement('img');
            img.src = qrisGambar;
            img.alt = 'QRIS toko';
            tautan.appendChild(img);
            qrisKotak.appendChild(tautan);
            qrisPesan.textContent = totalSekarang > 0
                ? 'Minta pelanggan memindai QRIS ini, lalu mengetik nominal sesuai total di atas. Klik gambar untuk memperbesar.'
                : 'Pilih produk lebih dulu agar total pembayaran muncul.';
        } else if (totalSekarang <= 0) {
            qrisPesan.textContent = 'Pilih produk lebih dulu agar kode QRIS dengan nominal muncul.';
        } else if (qrisStatis) {
            const kode = buatQrisDinamis(qrisStatis, totalSekarang);

            if (!kode) {
                qrisPesan.textContent = 'Teks QRIS statis tidak valid. Periksa pengaturan $qrisStatis di pages/transaksi.php.';
            } else if (typeof QRCode === 'undefined') {
                qrisPesan.textContent = 'Pustaka QR gagal dimuat. Periksa koneksi internet komputer kasir.';
            } else {
                gambarQrTajam(kode);
                qrisPesan.textContent = 'Nominal sudah tertanam di kode ini. Minta pelanggan memindai dengan e-wallet atau mobile banking.';
            }
        } else {
            qrisPesan.textContent = 'QRIS belum diatur. Simpan gambar QRIS dengan nama qris.jpeg di folder tokoku (sejajar index.php).';
        }
    }

    function totalBerubah(total) {
        totalSekarang = total;
        tampilkanQris();
    }

    document.querySelectorAll('input[name="metode_bayar"]').forEach(function (r) {
        r.addEventListener('change', tampilkanQris);
    });

    productSelect.addEventListener('change', updateTotal);
    quantityInput.addEventListener('input', updateTotal);

    updateTotal();
});
</script>

<script>
// ======================================================
// CETAK STRUK OTOMATIS SETELAH TRANSAKSI DISIMPAN
// Saat form dikirim, id transaksi terakhir dicatat. Setelah halaman dimuat
// ulang, jika ada transaksi baru, struknya langsung dibuka dan dicetak.
// ======================================================
(function () {
    const KUNCI = 'tokokita_struk_menunggu';
    const idTerakhir = <?= (int) ($recent[0]['id_transaksi'] ?? 0) ?>;
    const form = document.getElementById('transactionForm');

    if (form) {
        form.addEventListener('submit', function () {
            try {
                sessionStorage.setItem(KUNCI, JSON.stringify({ sebelum: idTerakhir, waktu: Date.now() }));
            } catch (e) {}
        });
    }

    let menunggu = null;
    try {
        menunggu = JSON.parse(sessionStorage.getItem(KUNCI) || 'null');
        sessionStorage.removeItem(KUNCI);
    } catch (e) {}

    if (!menunggu || (Date.now() - menunggu.waktu) > 60000 || idTerakhir <= menunggu.sebelum) {
        return;
    }

    const url = 'struk.php?id=' + idTerakhir + '&auto=1';

    // Pemberitahuan + tautan cetak ulang
    const halaman = document.querySelector('.page-dashboard');
    if (halaman) {
        const info = document.createElement('div');
        info.className = 'alert alert-success d-flex flex-wrap justify-content-between align-items-center gap-2';
        info.innerHTML =
            '<span><strong>Transaksi #TRX-' + idTerakhir + ' berhasil disimpan.</strong> Struk sedang dicetak.</span>' +
            '<a class="dashboard-button dashboard-button-light" target="_blank" rel="noopener" href="' + url + '">' +
            '<i class="bi bi-printer"></i> Cetak Ulang Struk</a>';
        halaman.insertBefore(info, halaman.firstChild);
    }

    // Struk dibuka di bingkai tersembunyi agar tidak diblokir pop-up browser
    const bingkai = document.createElement('iframe');
    bingkai.src = url;
    bingkai.setAttribute('aria-hidden', 'true');
    bingkai.style.cssText = 'position:fixed;right:0;bottom:0;width:1px;height:1px;border:0;opacity:0;pointer-events:none;';
    document.body.appendChild(bingkai);
})();
</script>