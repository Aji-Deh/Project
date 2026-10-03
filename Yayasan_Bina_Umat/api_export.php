<?php
require_once 'koneksi.php';

$format = $_GET['format'] ?? 'excel'; // 'excel' | 'pdf' | 'receipt'
$report = $_GET['report'] ?? 'zis';   // 'zis' | 'users' | 'p2k'
$id     = $_GET['id'] ?? null;

// Fungsi Terbilang Rupiah untuk Kwitansi / Laporan
function terbilangRupiah($angka) {
    $angka = (float)$angka;
    $bilangan = ["", "Satu", "Dua", "Tiga", "Empat", "Lima", "Enam", "Tujuh", "Delapan", "Sembilan", "Sepuluh", "Sebelas"];
    if ($angka < 12) {
        return " " . $bilangan[$angka];
    } elseif ($angka < 20) {
        return terbilangRupiah($angka - 10) . " Belas";
    } elseif ($angka < 100) {
        return terbilangRupiah($angka / 10) . " Puluh" . terbilangRupiah($angka % 10);
    } elseif ($angka < 200) {
        return " Seratus" . terbilangRupiah($angka - 100);
    } elseif ($angka < 1000) {
        return terbilangRupiah($angka / 100) . " Ratus" . terbilangRupiah($angka % 100);
    } elseif ($angka < 2000) {
        return " Seribu" . terbilangRupiah($angka - 1000);
    } elseif ($angka < 1000000) {
        return terbilangRupiah($angka / 1000) . " Ribu" . terbilangRupiah($angka % 1000);
    } elseif ($angka < 1000000000) {
        return terbilangRupiah($angka / 1000000) . " Juta" . terbilangRupiah($angka % 1000000);
    } elseif ($angka < 1000000000000) {
        return terbilangRupiah($angka / 1000000000) . " Miliar" . terbilangRupiah(fmod($angka, 1000000000));
    } else {
        return "Angka Terlalu Besar";
    }
}

// --------------------------------------------------------------------------
// 1. EXPORT EXCEL (Spreadsheet / CSV dengan UTF-8 BOM)
// --------------------------------------------------------------------------
if ($format === 'excel') {
    $filename = "Laporan_" . strtoupper($report) . "_" . date("Ymd_His") . ".xls";
    
    header("Content-Type: application/vnd.ms-excel; charset=utf-8");
    header("Content-Disposition: attachment; filename=\"$filename\"");
    header("Pragma: no-cache");
    header("Expires: 0");

    echo "<html xmlns:o=\"urn:schemas-microsoft-com:office:office\" xmlns:x=\"urn:schemas-microsoft-com:office:excel\" xmlns=\"http://www.w3.org/TR/REC-html40\">";
    echo "<head><meta http-equiv=\"Content-Type\" content=\"text/html; charset=utf-8\"><style>";
    echo "table { border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; font-size: 11pt; }";
    echo "th { background-color: #065f46; color: #ffffff; font-weight: bold; padding: 10px; border: 1px solid #044e39; text-align: center; }";
    echo "td { padding: 8px; border: 1px solid #cbd5e1; vertical-align: middle; }";
    echo ".num { text-align: right; }";
    echo ".center { text-align: center; }";
    echo ".total { font-weight: bold; background-color: #f0fdf4; }";
    echo ".kop-title { font-size: 16pt; font-weight: bold; color: #064e3b; text-align: center; }";
    echo ".kop-sub { font-size: 10pt; color: #475569; text-align: center; }";
    echo "</style></head><body>";

    // Header Kop Yayasan
    echo "<table style='border:none; margin-bottom: 20px;'>";
    echo "<tr><td colspan='7' class='kop-title' style='border:none;'>YAYASAN BINA UMAT SAWUNGGALING SURABAYA</td></tr>";
    echo "<tr><td colspan='7' class='kop-sub' style='border:none;'>Jl. Sawunggaling No. 45, Wonokromo, Kota Surabaya, Jawa Timur 60242</td></tr>";
    echo "<tr><td colspan='7' class='kop-sub' style='border:none;'>SK Kemenkumham: AHU-0012345.AH.01.04.Tahun 2020 • Telp: (031) 567-8901 • Email: info@binaumat.or.id</td></tr>";
    echo "<tr><td colspan='7' style='border-bottom: 3px double #064e3b; padding-bottom: 10px;'></td></tr>";
    echo "</table>";

    if ($report === 'zis') {
        echo "<h3 style='color:#064e3b; text-align:center;'>REKAPITULASI LAPORAN KEUANGAN ZAKAT, INFAQ, DAN SEDEKAH (ZIS)</h3>";
        echo "<p style='font-size:10pt; color:#64748b;'>Tanggal Cetak: " . date("d/m/Y H:i:s") . " WIB</p>";

        // Ambil Data Donasi dari Database
        $donasiList = [];
        try {
            $stmt = $pdo->query("SELECT * FROM donasi ORDER BY id DESC");
            $donasiList = $stmt->fetchAll();
        } catch (Exception $e) {}

        // Data Fallback jika database masih baru/kosong
        if (empty($donasiList)) {
            $donasiList = [
                ["id" => "9021", "tanggal_donasi" => "2026-09-25", "nama_donatur" => "H. Gunawan S.", "jenis_zis" => "Zakat Penghasilan", "bank" => "BSI", "jumlah" => 2500000, "status" => "Menunggu"],
                ["id" => "9020", "tanggal_donasi" => "2026-09-24", "nama_donatur" => "Dr. H. Subagyo", "jenis_zis" => "Zakat Maal", "bank" => "BCA", "jumlah" => 5000000, "status" => "Selesai"],
                ["id" => "9019", "tanggal_donasi" => "2026-09-24", "nama_donatur" => "Ibu Hj. Ratna", "jenis_zis" => "Infaq Pembangunan TPQ", "bank" => "BSI", "jumlah" => 1000000, "status" => "Selesai"],
                ["id" => "9018", "tanggal_donasi" => "2026-09-23", "nama_donatur" => "Hamba Allah", "jenis_zis" => "Sedekah Subuh", "bank" => "QRIS", "jumlah" => 250000, "status" => "Selesai"],
                ["id" => "9017", "tanggal_donasi" => "2026-09-22", "nama_donatur" => "Bpk. Ahmad Fauzi", "jenis_zis" => "Zakat Maal", "bank" => "BSI", "jumlah" => 3500000, "status" => "Selesai"],
                ["id" => "9016", "tanggal_donasi" => "2026-09-21", "nama_donatur" => "Ibu Siti Aminah", "jenis_zis" => "Infaq Anak Yatim", "bank" => "BCA", "jumlah" => 750000, "status" => "Selesai"],
            ];
        }

        echo "<table>";
        echo "<thead><tr>";
        echo "<th>No</th>";
        echo "<th>ID Transaksi</th>";
        echo "<th>Tanggal</th>";
        echo "<th>Nama Donatur</th>";
        echo "<th>Jenis ZIS</th>";
        echo "<th>Bank / Metode</th>";
        echo "<th>Nominal (Rp)</th>";
        echo "<th>Status</th>";
        echo "</tr></thead><tbody>";

        $no = 1;
        $totalNominal = 0;
        foreach ($donasiList as $d) {
            $nominal = (float)($d['jumlah'] ?? 0);
            $totalNominal += $nominal;
            $status = $d['status'] ?? 'Selesai';
            $tgl = date("d/m/Y", strtotime($d['tanggal_donasi'] ?? date('Y-m-d')));

            echo "<tr>";
            echo "<td class='center'>$no</td>";
            echo "<td class='center'>#ZIS-" . ($d['id'] ?? $no) . "</td>";
            echo "<td class='center'>$tgl</td>";
            echo "<td><b>" . htmlspecialchars($d['nama_donatur'] ?? 'Hamba Allah') . "</b></td>";
            echo "<td>" . htmlspecialchars($d['jenis_zis'] ?? 'Infaq') . "</td>";
            echo "<td class='center'>" . htmlspecialchars($d['bank'] ?? 'BSI') . "</td>";
            echo "<td class='num' style='font-weight:bold; color:#065f46;'>" . number_format($nominal, 0, ',', '.') . "</td>";
            echo "<td class='center'>" . htmlspecialchars($status) . "</td>";
            echo "</tr>";
            $no++;
        }

        echo "<tr class='total'>";
        echo "<td colspan='6' style='text-align:right; font-weight:bold;'>TOTAL REKAPITULASI DANA ZIS:</td>";
        echo "<td class='num' style='font-size:12pt; font-weight:bold; color:#064e3b;'>Rp " . number_format($totalNominal, 0, ',', '.') . "</td>";
        echo "<td class='center'>$no Transaksi</td>";
        echo "</tr>";
        echo "</tbody></table>";

        echo "<br><p style='font-size:10pt; font-style:italic;'>Terbilang: <b>" . trim(terbilangRupiah($totalNominal)) . " Rupiah</b></p>";
    } 
    elseif ($report === 'users') {
        echo "<h3 style='color:#064e3b; text-align:center;'>DAFTAR DATA PENGGUNA (JAMAAH & PENGURUS)</h3>";
        echo "<p style='font-size:10pt; color:#64748b;'>Tanggal Cetak: " . date("d/m/Y H:i:s") . " WIB</p>";

        $userList = [];
        try {
            $stmt = $pdo->query("SELECT * FROM users ORDER BY id DESC");
            $userList = $stmt->fetchAll();
        } catch (Exception $e) {}

        if (empty($userList)) {
            $userList = [
                ["nama" => "H. Rahmat Hidayat", "email" => "pengurus@binaumat.or.id", "role" => "pengurus", "no_hp" => "081234567890"],
                ["nama" => "Ahmad Fauzi", "email" => "fauzi@gmail.com", "role" => "jamaah", "no_hp" => "085678901234"],
                ["nama" => "Ibu Hj. Siti Aminah", "email" => "aminah@yahoo.com", "role" => "jamaah", "no_hp" => "087812345678"],
                ["nama" => "Ustadz Mansyur Al-Hafidz", "email" => "mansyur@binaumat.or.id", "role" => "pengurus", "no_hp" => "081399887766"],
            ];
        }

        echo "<table>";
        echo "<thead><tr>";
        echo "<th>No</th>";
        echo "<th>Nama Lengkap</th>";
        echo "<th>Alamat Email</th>";
        echo "<th>Nomor Telepon / WA</th>";
        echo "<th>Role / Peran</th>";
        echo "</tr></thead><tbody>";

        $no = 1;
        foreach ($userList as $u) {
            echo "<tr>";
            echo "<td class='center'>$no</td>";
            echo "<td><b>" . htmlspecialchars($u['nama'] ?? '') . "</b></td>";
            echo "<td>" . htmlspecialchars($u['email'] ?? '') . "</td>";
            echo "<td class='center'>" . htmlspecialchars($u['no_hp'] ?? '-') . "</td>";
            echo "<td class='center'><b>" . strtoupper($u['role'] ?? 'jamaah') . "</b></td>";
            echo "</tr>";
            $no++;
        }
        echo "</tbody></table>";
    }

    echo "<br><br>";
    echo "<table style='border:none;'>";
    echo "<tr>";
    echo "<td style='border:none; width:60%;'></td>";
    echo "<td style='border:none; width:40%; text-align:center;'>";
    echo "Surabaya, " . date("d F Y") . "<br>";
    echo "<b>Yayasan Bina Umat Sawunggaling</b><br>";
    echo "Ketua Pengurus & UPZ<br><br><br><br>";
    echo "<u><b>H. Rahmat Hidayat, M.Pd.I</b></u><br>";
    echo "NIP/NIDY: 2020.08.001";
    echo "</td>";
    echo "</tr>";
    echo "</table>";

    echo "</body></html>";
    exit();
}

// --------------------------------------------------------------------------
// 2. PRINT / PDF FRIENDLY VIEW
// --------------------------------------------------------------------------
elseif ($format === 'pdf' || $format === 'receipt') {
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= $format === 'receipt' ? 'Kwitansi_Resmi_ZIS' : 'Laporan_' . strtoupper($report) ?> - Yayasan Bina Umat Sawunggaling</title>
        <script src="https://cdn.tailwindcss.com"></script>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <style>
            @media print {
                .no-print { display: none !important; }
                body { background: white !important; padding: 0 !important; }
                .print-container { box-shadow: none !important; border: none !important; width: 100% !important; margin: 0 !important; }
            }
            @page {
                size: A4;
                margin: 15mm;
            }
        </style>
    </head>
    <body class="bg-slate-100 text-slate-900 font-sans p-4 sm:p-8 flex flex-col items-center">
        <!-- Print Controls Toolbar -->
        <div class="no-print w-full max-w-4xl mb-6 flex items-center justify-between bg-white p-4 rounded-2xl shadow-md border border-slate-200">
            <div class="flex items-center gap-3">
                <a href="dashboard.html" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition flex items-center gap-2">
                    <i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard
                </a>
                <span class="text-xs text-slate-500 font-semibold">Mode Cetak Dokumen Resmi</span>
            </div>
            <div class="flex items-center gap-2">
                <button onclick="window.print()" class="px-5 py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold rounded-xl shadow-md transition flex items-center gap-2">
                    <i class="fa-solid fa-print"></i> Cetak / Simpan PDF
                </button>
            </div>
        </div>

        <!-- Document Sheet -->
        <div class="print-container bg-white w-full max-w-4xl p-8 sm:p-12 rounded-3xl shadow-xl border border-slate-200 space-y-6">
            
            <!-- Kop Surat Resmi -->
            <div class="border-b-4 border-double border-emerald-900 pb-4 flex items-center gap-6">
                <div class="w-20 h-20 flex-shrink-0 flex items-center justify-center">
                    <img src="Logo Yayasan.png" alt="Logo Yayasan" class="w-20 h-20 object-contain" onerror="this.src='https://placehold.co/80x80/065f46/ffffff?text=YBU';">
                </div>
                <div class="flex-1 text-center">
                    <h1 class="text-2xl font-black text-emerald-950 tracking-wide uppercase leading-tight">YAYASAN BINA UMAT SAWUNGGALING</h1>
                    <p class="text-xs font-bold text-amber-700 tracking-wider uppercase">UNIT PENGUMPUL ZAKAT (UPZ) & PANITIA PEMULASARAN (P2K)</p>
                    <p class="text-xs text-slate-600 mt-1">Jl. Sawunggaling No. 45, Wonokromo, Kota Surabaya, Jawa Timur 60242</p>
                    <p class="text-[11px] text-slate-500">SK Kemenkumham: AHU-0012345.AH.01.04.Tahun 2020 • Telp: (031) 567-8901 • Email: info@binaumat.or.id</p>
                </div>
            </div>

            <?php if ($format === 'receipt'): 
                $transId = $_GET['id'] ?? '9021';
                $nama = $_GET['nama'] ?? 'H. Gunawan S.';
                $jenis = $_GET['jenis'] ?? 'Zakat Penghasilan';
                $bank = $_GET['bank'] ?? 'BSI (Bank Syariah Indonesia)';
                $nominal = (float)($_GET['nominal'] ?? 2500000);
                $tanggal = $_GET['tgl'] ?? date('d/m/Y');
            ?>
            <!-- BUKTI / KWITANSI RESMI ZIS -->
            <div class="space-y-6">
                <div class="text-center space-y-1">
                    <span class="bg-emerald-100 text-emerald-900 text-xs font-extrabold px-3 py-1 rounded-full uppercase">Kwitansi Penerimaan ZIS</span>
                    <h2 class="text-xl font-black text-slate-900 mt-2">BUKTI SETORAN ZAKAT, INFAQ & SEDEKAH</h2>
                    <p class="text-xs text-slate-500">Nomor Registrasi: <b>KWT/ZIS/<?= date('Y/m') ?>/<?= $transId ?></b></p>
                </div>

                <div class="bg-emerald-50/60 border border-emerald-200 p-6 rounded-2xl space-y-4 text-xs sm:text-sm">
                    <div class="grid grid-cols-3 gap-2 border-b border-emerald-200/60 pb-2">
                        <span class="text-slate-500 font-semibold">Telah Diterima Dari</span>
                        <span class="col-span-2 font-bold text-slate-900">: <?= htmlspecialchars($nama) ?></span>
                    </div>
                    <div class="grid grid-cols-3 gap-2 border-b border-emerald-200/60 pb-2">
                        <span class="text-slate-500 font-semibold">Jenis Penyaluran / ZIS</span>
                        <span class="col-span-2 font-bold text-slate-900">: <?= htmlspecialchars($jenis) ?></span>
                    </div>
                    <div class="grid grid-cols-3 gap-2 border-b border-emerald-200/60 pb-2">
                        <span class="text-slate-500 font-semibold">Metode / Rekening Tujuan</span>
                        <span class="col-span-2 font-bold text-slate-900">: <?= htmlspecialchars($bank) ?></span>
                    </div>
                    <div class="grid grid-cols-3 gap-2 border-b border-emerald-200/60 pb-2">
                        <span class="text-slate-500 font-semibold">Tanggal Transaksi</span>
                        <span class="col-span-2 font-bold text-slate-900">: <?= htmlspecialchars($tanggal) ?></span>
                    </div>
                    <div class="grid grid-cols-3 gap-2 border-b border-emerald-200/60 pb-2">
                        <span class="text-slate-500 font-semibold">Jumlah Nominal</span>
                        <span class="col-span-2 font-black text-emerald-800 text-lg sm:text-xl">: Rp <?= number_format($nominal, 0, ',', '.') ?></span>
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <span class="text-slate-500 font-semibold">Terbilang</span>
                        <span class="col-span-2 font-bold italic text-slate-800">: "<?= trim(terbilangRupiah($nominal)) ?> Rupiah"</span>
                    </div>
                </div>

                <!-- Doa Penerima Zakat -->
                <div class="p-4 bg-amber-50 border border-amber-200 rounded-xl text-center space-y-1">
                    <p class="font-arabic text-base sm:text-lg text-amber-950">آجَرَكَ اللهُ فِيْمَا أَعْطَيْتَ وَبَارَكَ فِيْمَا أَبْقَيْتَ وَجَعَلَهُ لَكَ طَهُوْرًا</p>
                    <p class="text-[11px] text-amber-900 italic">"Semoga Allah memberikan pahala atas apa yang engkau berikan, memberkahi apa yang engkau sisakan, dan menjadikannya pembersih bagimu."</p>
                </div>

                <!-- Tanda Tangan & QR Validasi -->
                <div class="pt-6 grid grid-cols-2 gap-8 items-end text-xs">
                    <div class="space-y-2 text-center sm:text-left">
                        <div class="w-24 h-24 border-2 border-emerald-800 p-1.5 rounded-xl bg-white inline-block shadow-sm">
                            <img src="https://placehold.co/100x100/065f46/ffffff?text=VERIFIED+YBU" class="w-full h-full object-contain" alt="QR Validasi">
                        </div>
                        <p class="text-[10px] text-slate-400 font-mono">Kode Keaslian: YBU-<?= strtoupper(substr(md5($transId . $nominal), 0, 10)) ?></p>
                    </div>
                    <div class="text-center space-y-1">
                        <p class="text-slate-600">Surabaya, <?= date('d F Y') ?></p>
                        <p class="font-bold text-slate-900">Petugas UPZ Penerima,</p>
                        <div class="h-16 flex items-center justify-center">
                            <span class="text-emerald-800 font-arabic text-xl font-bold opacity-80">[ Tanda Tangan Digital ]</span>
                        </div>
                        <p class="font-bold text-slate-900 underline">H. Rahmat Hidayat, M.Pd.I</p>
                        <p class="text-[10px] text-slate-500">Unit Pengumpul Zakat (UPZ)</p>
                    </div>
                </div>
            </div>

            <?php else: ?>
            <!-- LAPORAN REKAPITULASI RESMI (ZIS) -->
            <div class="space-y-6">
                <div class="text-center space-y-1">
                    <h2 class="text-xl font-black text-slate-900 uppercase">REKAPITULASI KEUANGAN ZIS BULANAN</h2>
                    <p class="text-xs text-slate-500">Periode: <b>Bulan <?= date('F Y') ?></b> • Dicetak: <?= date('d/m/Y H:i') ?> WIB</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left border-collapse border border-slate-300">
                        <thead class="bg-emerald-900 text-white uppercase text-[10px]">
                            <tr>
                                <th class="p-2.5 border border-emerald-800 text-center">No</th>
                                <th class="p-2.5 border border-emerald-800">ID Transaksi</th>
                                <th class="p-2.5 border border-emerald-800">Tanggal</th>
                                <th class="p-2.5 border border-emerald-800">Nama Donatur</th>
                                <th class="p-2.5 border border-emerald-800">Jenis ZIS</th>
                                <th class="p-2.5 border border-emerald-800 text-center">Metode</th>
                                <th class="p-2.5 border border-emerald-800 text-right">Nominal</th>
                                <th class="p-2.5 border border-emerald-800 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            <?php
                            $donasiList = [];
                            try {
                                $stmt = $pdo->query("SELECT * FROM donasi ORDER BY id DESC");
                                $donasiList = $stmt->fetchAll();
                            } catch (Exception $e) {}

                            if (empty($donasiList)) {
                                $donasiList = [
                                    ["id" => "9021", "tanggal_donasi" => "2026-09-25", "nama_donatur" => "H. Gunawan S.", "jenis_zis" => "Zakat Penghasilan", "bank" => "BSI", "jumlah" => 2500000, "status" => "Menunggu"],
                                    ["id" => "9020", "tanggal_donasi" => "2026-09-24", "nama_donatur" => "Dr. H. Subagyo", "jenis_zis" => "Zakat Maal", "bank" => "BCA", "jumlah" => 5000000, "status" => "Selesai"],
                                    ["id" => "9019", "tanggal_donasi" => "2026-09-24", "nama_donatur" => "Ibu Hj. Ratna", "jenis_zis" => "Infaq Pembangunan TPQ", "bank" => "BSI", "jumlah" => 1000000, "status" => "Selesai"],
                                    ["id" => "9018", "tanggal_donasi" => "2026-09-23", "nama_donatur" => "Hamba Allah", "jenis_zis" => "Sedekah Subuh", "bank" => "QRIS", "jumlah" => 250000, "status" => "Selesai"],
                                    ["id" => "9017", "tanggal_donasi" => "2026-09-22", "nama_donatur" => "Bpk. Ahmad Fauzi", "jenis_zis" => "Zakat Maal", "bank" => "BSI", "jumlah" => 3500000, "status" => "Selesai"],
                                    ["id" => "9016", "tanggal_donasi" => "2026-09-21", "nama_donatur" => "Ibu Siti Aminah", "jenis_zis" => "Infaq Anak Yatim", "bank" => "BCA", "jumlah" => 750000, "status" => "Selesai"],
                                ];
                            }

                            $no = 1;
                            $grandTotal = 0;
                            foreach ($donasiList as $d):
                                $nom = (float)($d['jumlah'] ?? 0);
                                $grandTotal += $nom;
                            ?>
                            <tr class="hover:bg-slate-50">
                                <td class="p-2 border border-slate-300 text-center font-bold"><?= $no++ ?></td>
                                <td class="p-2 border border-slate-300 font-mono text-slate-500 font-semibold">#ZIS-<?= $d['id'] ?? $no ?></td>
                                <td class="p-2 border border-slate-300"><?= date('d/m/Y', strtotime($d['tanggal_donasi'] ?? date('Y-m-d'))) ?></td>
                                <td class="p-2 border border-slate-300 font-bold text-slate-900"><?= htmlspecialchars($d['nama_donatur'] ?? 'Hamba Allah') ?></td>
                                <td class="p-2 border border-slate-300"><?= htmlspecialchars($d['jenis_zis'] ?? 'Infaq') ?></td>
                                <td class="p-2 border border-slate-300 text-center font-semibold"><?= htmlspecialchars($d['bank'] ?? 'BSI') ?></td>
                                <td class="p-2 border border-slate-300 text-right font-extrabold text-emerald-800">Rp <?= number_format($nom, 0, ',', '.') ?></td>
                                <td class="p-2 border border-slate-300 text-center">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold <?= ($d['status'] ?? 'Selesai') === 'Selesai' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' ?>">
                                        <?= htmlspecialchars($d['status'] ?? 'Selesai') ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <tr class="bg-emerald-50 font-black text-slate-900 border-t-2 border-emerald-900">
                                <td colspan="6" class="p-3 text-right uppercase border border-slate-300">TOTAL PENERIMAAN ZIS:</td>
                                <td class="p-3 text-right text-emerald-900 text-sm border border-slate-300">Rp <?= number_format($grandTotal, 0, ',', '.') ?></td>
                                <td class="p-3 text-center border border-slate-300"><?= count($donasiList) ?> Data</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <p class="text-xs italic text-slate-600">Terbilang: <b>"<?= trim(terbilangRupiah($grandTotal)) ?> Rupiah"</b></p>

                <!-- Signature Footer -->
                <div class="pt-8 grid grid-cols-2 gap-8 text-xs text-center">
                    <div>
                        <p class="text-slate-600">Mengetahui,</p>
                        <p class="font-bold text-slate-900">Ketua Yayasan Bina Umat</p>
                        <div class="h-20 flex items-center justify-center">
                            <span class="text-emerald-800 font-arabic text-lg font-bold opacity-70">[ TTD & Cap Yayasan ]</span>
                        </div>
                        <p class="font-bold text-slate-900 underline">Dr. KH. Abdullah Shodiq</p>
                        <p class="text-[10px] text-slate-500">Ketua Umum Yayasan</p>
                    </div>
                    <div>
                        <p class="text-slate-600">Surabaya, <?= date('d F Y') ?></p>
                        <p class="font-bold text-slate-900">Bendahara UPZ Yayasan</p>
                        <div class="h-20 flex items-center justify-center">
                            <span class="text-emerald-800 font-arabic text-lg font-bold opacity-70">[ TTD & Cap UPZ ]</span>
                        </div>
                        <p class="font-bold text-slate-900 underline">H. Rahmat Hidayat, M.Pd.I</p>
                        <p class="text-[10px] text-slate-500">Bendahara UPZ</p>
                    </div>
                </div>
            </div>
            <?php endif; ?>

        </div>
    </body>
    </html>
    <?php
    exit();
}
?>
