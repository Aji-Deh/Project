<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chatbot Pelanggan &amp; Layanan — Integrasi Telegram</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <div class="brand">
                <div class="brand-icon" aria-hidden="true">🤖</div>
                <div>
                    <h1>Chatbot Data Pelanggan &amp; Layanan</h1>
                    <p>Database Relasional MySQL &amp; Integrasi Telegram Bot</p>
                </div>
            </div>
            <div class="topbar-status">
                <span class="pill" id="totalNotelPill">0 NOTEL</span>
                <span class="pill pill-muted" id="telegramStatusPill">Telegram: Belum dicek</span>
            </div>
        </div>
    </header>

    <nav class="tabs-bar">
        <div class="tabs-inner">
            <button class="tab-btn active" data-tab="dashboard">📋 Data Layanan &amp; Simulator Chatbot</button>
            <button class="tab-btn" data-tab="telegram">✈️ Pengaturan Bot Telegram</button>
            <button class="tab-btn" data-tab="logs">🕒 Riwayat Pencarian</button>
        </div>
    </nav>

    <main class="container">
        <!-- TAB 1: DASHBOARD & SIMULATOR -->
        <section id="tab-dashboard" class="tab-panel active">
            <div class="grid-layout">
                <!-- Kiri: Manajemen Database Pelanggan & Subscriptions -->
                <div class="card">
                    <div class="card-header">
                        <div>
                            <h2>Daftar Pelanggan &amp; Layanan (NOTEL)</h2>
                            <p class="subtitle">Customers, Segments, Account Managers, Locations, Subscriptions, Add-ons &amp; Billing</p>
                        </div>
                        <button class="btn btn-primary" id="btnTambahData">+ Tambah Layanan</button>
                    </div>

                    <div class="toolbar">
                        <div class="search-box">
                            <input
                                type="text"
                                id="tableSearchInput"
                                placeholder="Cari NOTEL, KW_ID, nama pelanggan, alamat, AM, segment, STO/Telda, CITEM, atau status bayar..."
                                autocomplete="off"
                            >
                            <button class="btn btn-light" id="btnResetSearch" title="Reset pencarian">Reset</button>
                        </div>
                    </div>

                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>NOTEL / KW_ID</th>
                                    <th>Pelanggan &amp; Alamat</th>
                                    <th>Segment &amp; AM</th>
                                    <th>Lokasi</th>
                                    <th>Layanan &amp; Add-on</th>
                                    <th>Billing</th>
                                    <th class="text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="pelangganTableBody">
                                <tr>
                                    <td colspan="7" class="empty-cell">Memuat data layanan...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Kanan: Simulator Chatbot -->
                <div class="card chat-card">
                    <div class="card-header">
                        <div>
                            <h2>Simulator Chatbot</h2>
                            <p class="subtitle">Uji pencarian sebelum digunakan di Telegram</p>
                        </div>
                        <button class="btn btn-light btn-sm" id="btnClearChat">Bersihkan</button>
                    </div>

                    <div class="quick-chips">
                        <span class="chip-label">Contoh uji:</span>
                        <button class="chip" data-query="Maju Jaya">Maju Jaya</button>
                        <button class="chip" data-query="alamat: Sudirman">alamat: Sudirman</button>
                        <button class="chip" data-query="131155001001">131155001001</button>
                        <button class="chip" data-query="/am SETO">/am SETO</button>
                        <button class="chip" data-query="/tagihan BAYAR NOK">/tagihan BAYAR NOK</button>
                        <button class="chip" data-query="/semua">/semua</button>
                    </div>

                    <div class="chat-messages" id="chatMessages">
                        <div class="msg msg-bot">
                            <div class="msg-bubble">
                                🤖 <b>Selamat datang di Simulator Chatbot!</b><br><br>
                                Ketik <b>Nama Pelanggan</b>, <b>Alamat</b>, <b>NOTEL</b>, <b>KW_ID</b>, <b>AM</b>, <b>Segment</b>, <b>STO/Telda</b>, <b>CITEM</b>, atau <b>Status Billing</b>.<br>
                                Contoh: <code>SETO</code>, <code>alamat: Bandung</code>, <code>/notel 131155001001</code>, atau <code>/help</code>.
                            </div>
                        </div>
                    </div>

                    <form class="chat-input-form" id="chatForm">
                        <input
                            type="text"
                            id="chatInput"
                            placeholder="Ketik pesan seperti di Telegram..."
                            autocomplete="off"
                            required
                        >
                        <button type="submit" class="btn btn-primary">Kirim</button>
                    </form>
                </div>
            </div>
        </section>

        <!-- TAB 2: PENGATURAN TELEGRAM -->
        <section id="tab-telegram" class="tab-panel">
            <div class="two-col">
                <div class="card">
                    <div class="card-header">
                        <div>
                            <h2>Konfigurasi Token Bot Telegram</h2>
                            <p class="subtitle">Hubungkan chatbot ini ke akun Bot Telegram Anda</p>
                        </div>
                    </div>

                    <form id="telegramSettingsForm" class="stack-form">
                        <div class="form-group">
                            <label for="botTokenInput">Telegram Bot Token</label>
                            <input
                                type="password"
                                id="botTokenInput"
                                placeholder="Kosongkan jika tidak ingin mengubah token saat ini"
                                autocomplete="off"
                            >
                            <small class="hint" id="currentTokenHint">Token saat ini: belum diatur</small>
                        </div>

                        <div class="form-group">
                            <label for="webhookSecretInput">Webhook Secret Token (Opsional)</label>
                            <input
                                type="text"
                                id="webhookSecretInput"
                                placeholder="Kosongkan jika menggunakan mode Polling (localhost)"
                                autocomplete="off"
                            >
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Simpan &amp; Uji Koneksi</button>
                            <button type="button" class="btn btn-light" id="btnCheckTelegram">Cek Status Bot</button>
                            <button type="button" class="btn btn-danger-outline" id="btnDeleteWebhook">Reset ke Mode Polling</button>
                        </div>
                    </form>

                    <div id="telegramTestResult" class="status-box hidden"></div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <div>
                            <h2>Pengaturan Gemini AI</h2>
                            <p class="subtitle">Gunakan Gemini untuk percakapan interaktif melalui Telegram</p>
                        </div>
                    </div>

                    <form id="geminiSettingsForm" class="stack-form">
                        <div class="form-group">
                            <label for="geminiApiKeyInput">Gemini API Key</label>
                            <input
                                type="password"
                                id="geminiApiKeyInput"
                                placeholder="Tempel API key Gemini baru di sini"
                                autocomplete="new-password"
                                required
                            >
                            <small class="hint" id="geminiKeyHint">Status: belum dikonfigurasi</small>
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Simpan &amp; Uji Gemini</button>
                        </div>
                    </form>

                    <div id="geminiTestResult" class="status-box hidden"></div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <div>
                            <h2>Panduan Menjalankan di Telegram</h2>
                            <p class="subtitle">2 cara mudah menghubungkan bot ke Telegram</p>
                        </div>
                    </div>

                    <div class="guide-content">
                        <div class="guide-step">
                            <h3>1. Buat Bot di @BotFather</h3>
                            <p>Buka Telegram, cari <b>@BotFather</b>, kirim <code>/newbot</code>, ikuti instruksi hingga mendapatkan <b>HTTP API Token</b>, lalu tempelkan di form sebelah kiri.</p>
                        </div>

                        <div class="guide-step">
                            <h3>2. Jalankan Mode Lokal (XAMPP / Polling)</h3>
                            <p>Cocok untuk komputer lokal tanpa domain/HTTPS. Klik dua kali file <code>start_bot.bat</code> di folder <code>c:\xampp\htdocs\chatbot</code> atau jalankan perintah terminal:</p>
                            <pre><code>C:\xampp\php\php.exe C:\xampp\htdocs\chatbot\bot_polling.php</code></pre>
                        </div>

                        <div class="guide-step">
                            <h3>3. Mode Server Online (Webhook HTTPS)</h3>
                            <p>Jika aplikasi di-hosting di domain HTTPS, pasang webhook ke file <code>webhook.php</code>:</p>
                            <div class="inline-webhook">
                                <input type="url" id="webhookUrlInput" placeholder="https://domain-anda.com/chatbot/webhook.php">
                                <button type="button" class="btn btn-light" id="btnSetWebhook">Set Webhook</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- TAB 3: RIWAYAT CHAT -->
        <section id="tab-logs" class="tab-panel">
            <div class="card">
                <div class="card-header">
                    <div>
                        <h2>Riwayat Pencarian Chatbot</h2>
                        <p class="subtitle">30 aktivitas pencarian terakhir dari Telegram dan Web Simulator</p>
                    </div>
                    <button class="btn btn-light" id="btnRefreshLogs">Muat Ulang</button>
                </div>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Platform</th>
                                <th>Pengirim</th>
                                <th>Kata Kunci / Pesan</th>
                                <th>Hasil</th>
                            </tr>
                        </thead>
                        <tbody id="logsTableBody">
                            <tr>
                                <td colspan="5" class="empty-cell">Memuat riwayat...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>

    <!-- MODAL TAMBAH / EDIT LAYANAN PELANGGAN -->
    <div class="modal-backdrop hidden" id="pelangganModal">
        <div class="modal modal-lg">
            <div class="modal-header">
                <h3 id="modalTitle">Tambah Data Layanan Pelanggan</h3>
                <button class="modal-close" id="btnCloseModal" aria-label="Tutup">&times;</button>
            </div>
            <form id="pelangganForm" class="stack-form modal-scroll">
                <input type="hidden" id="originalNotel">

                <div class="section-heading">1. Data Pelanggan (customers, segments, account_managers)</div>
                <div class="form-grid">
                    <div class="form-group span-2">
                        <label for="fCustomerName">Nama Pelanggan (customer_name) *</label>
                        <input type="text" id="fCustomerName" required maxlength="200" placeholder="Contoh: PT Maju Jaya Sejahtera">
                    </div>
                    <div class="form-group">
                        <label for="fSegment">Segment</label>
                        <input type="text" id="fSegment" list="segmentList" maxlength="100" placeholder="Contoh: Business / Government / Enterprise">
                        <datalist id="segmentList"></datalist>
                    </div>
                    <div class="form-group">
                        <label for="fAm">Account Manager (AM)</label>
                        <input type="text" id="fAm" list="amList" maxlength="150" placeholder="Contoh: SETO">
                        <datalist id="amList"></datalist>
                    </div>
                    <div class="form-group span-2">
                        <label for="fAddress">Alamat (address)</label>
                        <textarea id="fAddress" rows="2" placeholder="Contoh: Jl. Asia Afrika No. 45, Bandung"></textarea>
                    </div>
                </div>

                <div class="section-heading">2. Data Layanan &amp; Lokasi (subscriptions, locations)</div>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="fNotel">NOTEL (Nomor Layanan Utama) *</label>
                        <input type="text" id="fNotel" required maxlength="30" placeholder="Contoh: 131155001001">
                    </div>
                    <div class="form-group">
                        <label for="fKwId">KW_ID</label>
                        <input type="text" id="fKwId" maxlength="30" placeholder="Contoh: KW-1001">
                    </div>
                    <div class="form-group">
                        <label for="fNdRef">ND_REFERENCE</label>
                        <input type="text" id="fNdRef" maxlength="50" placeholder="Contoh: 022-4201001">
                    </div>
                    <div class="form-group">
                        <label for="fAssetStatus">ASSET_STATUS</label>
                        <select id="fAssetStatus">
                            <option value="Active">Active</option>
                            <option value="Suspended">Suspended</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="fStoCode">STO Code</label>
                        <input type="text" id="fStoCode" list="stoList" maxlength="50" placeholder="Contoh: BDG">
                        <datalist id="stoList"></datalist>
                    </div>
                    <div class="form-group">
                        <label for="fTeldaName">Telda Name</label>
                        <input type="text" id="fTeldaName" list="teldaList" maxlength="100" placeholder="Contoh: Telda Bandung">
                        <datalist id="teldaList"></datalist>
                    </div>
                    <div class="form-group">
                        <label for="fPeriodePs">PERIODE_PS (YYYYMM)</label>
                        <input type="text" id="fPeriodePs" maxlength="10" placeholder="Contoh: 202601">
                    </div>
                    <div class="form-group">
                        <label for="fCitem">CITEM</label>
                        <input type="text" id="fCitem" maxlength="100" placeholder="Contoh: HSIE50M">
                    </div>
                    <div class="form-group">
                        <label for="fIsIndihome">IS_INDIHOME</label>
                        <input type="text" id="fIsIndihome" maxlength="20" placeholder="Contoh: 2P: atau 3P:">
                    </div>
                    <div class="form-group">
                        <label for="fArpu">ARPU (Rp)</label>
                        <input type="number" step="0.01" id="fArpu" placeholder="Contoh: 450000">
                    </div>
                    <div class="form-group span-2">
                        <label for="fLoyalty">LOYALTY_PROGRAM</label>
                        <input type="text" id="fLoyalty" maxlength="100" placeholder="Contoh: GOLD / PLATINUM">
                    </div>
                </div>

                <div class="section-heading section-heading-row">
                    <span>3. Add-on Layanan (subscription_addons)</span>
                    <button type="button" class="btn btn-light btn-sm" id="btnAddAddon">+ Tambah Add-on</button>
                </div>
                <div id="addonsContainer" class="addons-list"></div>

                <div class="section-heading">4. Status Billing Terbaru (billing_status)</div>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="fPeriodeTagih">PERIODE_TAGIH</label>
                        <input type="text" id="fPeriodeTagih" maxlength="10" placeholder="Contoh: 202602">
                    </div>
                    <div class="form-group">
                        <label for="fBlnTgk">BLN_TGK</label>
                        <input type="text" id="fBlnTgk" maxlength="20" placeholder="Contoh: 0, 2, atau 1/10">
                    </div>
                    <div class="form-group">
                        <label for="fCekBayar">CEK_BAYAR</label>
                        <input type="text" id="fCekBayar" maxlength="50" placeholder="Contoh: BAYAR_OK atau BAYAR NOK">
                    </div>
                    <div class="form-group">
                        <label for="fCekHssp">CEK_HSSP</label>
                        <input type="text" id="fCekHssp" maxlength="50" placeholder="Contoh: HSSP atau NOTHSSP">
                    </div>
                    <div class="form-group">
                        <label for="fTotTgk">TOT_TGK (Rp)</label>
                        <input type="number" step="0.01" id="fTotTgk" placeholder="0">
                    </div>
                    <div class="form-group">
                        <label for="fTrems1">TREMS_RE_1</label>
                        <input type="number" step="0.01" id="fTrems1" placeholder="0">
                    </div>
                    <div class="form-group span-2">
                        <label for="fTrems2">TREMS_RE_2</label>
                        <input type="number" step="0.01" id="fTrems2" placeholder="0">
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" id="btnCancelModal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btnSaveData">Simpan Data</button>
                </div>
            </form>
        </div>
    </div>

    <div class="toast hidden" id="toast"></div>

    <script src="assets/app.js"></script>
</body>
</html>
