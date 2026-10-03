/**
 * ============================================================================
 * EXPORT ENGINE (PDF & EXCEL) - YAYASAN BINA UMAT SAWUNGGALING
 * ============================================================================
 * Mendukung ekspor data tabel ke format PDF (via jsPDF & AutoTable) dan
 * Excel (.xlsx via SheetJS / HTML XML fallback) secara client-side & server-side.
 */

// Helper: Format Rupiah
function formatRupiah(num) {
  return "Rp " + Number(num || 0).toLocaleString("id-ID");
}

// Helper: Parse Angka dari String Rupiah
function parseRupiahNumber(str) {
  if (typeof str === "number") return str;
  if (!str) return 0;
  const clean = str.replace(/[^0-9]/g, "");
  return parseFloat(clean) || 0;
}

// Helper: Terbilang Rupiah
function angkaTerbilang(angka) {
  angka = Math.floor(Math.abs(Number(angka) || 0));
  const bilangan = [
    "",
    "Satu",
    "Dua",
    "Tiga",
    "Empat",
    "Lima",
    "Enam",
    "Tujuh",
    "Delapan",
    "Sembilan",
    "Sepuluh",
    "Sebelas",
  ];
  if (angka < 12) {
    return " " + bilangan[angka];
  } else if (angka < 20) {
    return angkaTerbilang(angka - 10) + " Belas";
  } else if (angka < 100) {
    return (
      angkaTerbilang(Math.floor(angka / 10)) +
      " Puluh" +
      angkaTerbilang(angka % 10)
    );
  } else if (angka < 200) {
    return " Seratus" + angkaTerbilang(angka - 100);
  } else if (angka < 1000) {
    return (
      angkaTerbilang(Math.floor(angka / 100)) +
      " Ratus" +
      angkaTerbilang(angka % 100)
    );
  } else if (angka < 2000) {
    return " Seribu" + angkaTerbilang(angka - 1000);
  } else if (angka < 1000000) {
    return (
      angkaTerbilang(Math.floor(angka / 1000)) +
      " Ribu" +
      angkaTerbilang(angka % 1000)
    );
  } else if (angka < 1000000000) {
    return (
      angkaTerbilang(Math.floor(angka / 1000000)) +
      " Juta" +
      angkaTerbilang(angka % 1000000)
    );
  } else if (angka < 1000000000000) {
    return (
      angkaTerbilang(Math.floor(angka / 1000000000)) +
      " Miliar" +
      angkaTerbilang(angka % 1000000000)
    );
  }
  return "Angka Terlalu Besar";
}

// Helper: Format Tanggal Hari Ini (Indonesia)
function getFormattedToday() {
  const months = [
    "Januari",
    "Februari",
    "Maret",
    "April",
    "Mei",
    "Juni",
    "Juli",
    "Agustus",
    "September",
    "Oktober",
    "November",
    "Desember",
  ];
  const now = new Date();
  return `${now.getDate()} ${months[now.getMonth()]} ${now.getFullYear()}`;
}

// ============================================================================
// 1. EXPORT KEUANGAN & ZIS TO PDF
// ============================================================================
function exportZisToPdf() {
  if (typeof window.jspdf === "undefined") {
    // Fallback direct backend print jika jsPDF belum siap
    window.open("api_export.php?format=pdf&report=zis", "_blank");
    return;
  }

  const { jsPDF } = window.jspdf;
  const doc = new jsPDF("p", "mm", "a4");
  const pageWidth = doc.internal.pageSize.getWidth();

  // 1. Header & Kop Surat Yayasan
  doc.setFillColor(6, 78, 59); // Emerald 950
  doc.rect(0, 0, pageWidth, 5, "F");

  doc.setFont("helvetica", "bold");
  doc.setFontSize(14);
  doc.setTextColor(6, 78, 59);
  doc.text("YAYASAN BINA UMAT SAWUNGGALING SURABAYA", pageWidth / 2, 16, {
    align: "center",
  });

  doc.setFont("helvetica", "bold");
  doc.setFontSize(9);
  doc.setTextColor(180, 83, 9); // Amber 700
  doc.text(
    "UNIT PENGUMPUL ZAKAT (UPZ) & PANITIA PEMULASARAN (P2K)",
    pageWidth / 2,
    21,
    { align: "center" },
  );

  doc.setFont("helvetica", "normal");
  doc.setFontSize(8);
  doc.setTextColor(71, 85, 105);
  doc.text(
    "Jl. Sawunggaling No. 45, Wonokromo, Kota Surabaya, Jawa Timur 60242",
    pageWidth / 2,
    25.5,
    { align: "center" },
  );
  doc.text(
    "SK Kemenkumham: AHU-0012345.AH.01.04.Tahun 2020 • Telp: (031) 567-8901 • Email: info@binaumat.or.id",
    pageWidth / 2,
    29.5,
    { align: "center" },
  );

  // Garis Double Kop Surat
  doc.setDrawColor(6, 78, 59);
  doc.setLineWidth(0.8);
  doc.line(14, 32.5, pageWidth - 14, 32.5);
  doc.setLineWidth(0.3);
  doc.line(14, 33.5, pageWidth - 14, 33.5);

  // 2. Judul Dokumen & Metadata
  doc.setFont("helvetica", "bold");
  doc.setFontSize(12);
  doc.setTextColor(15, 23, 42);
  doc.text(
    "LAPORAN REKAPITULASI DANA ZAKAT, INFAQ & SEDEKAH (ZIS)",
    pageWidth / 2,
    41,
    { align: "center" },
  );

  doc.setFont("helvetica", "normal");
  doc.setFontSize(8.5);
  doc.setTextColor(100, 116, 139);
  const nowStr = new Date().toLocaleDateString("id-ID", {
    day: "numeric",
    month: "long",
    year: "numeric",
    hour: "2-digit",
    minute: "2-digit",
  });
  doc.text(
    `Waktu Cetak: ${nowStr} WIB  •  Status Filter: Semua Transaksi`,
    pageWidth / 2,
    46,
    { align: "center" },
  );

  // 3. Mengambil Data dari Tabel #table-zis
  const table = document.getElementById("table-zis");
  const rows = table ? table.querySelectorAll("tbody tr") : [];

  const bodyData = [];
  let totalNominal = 0;
  let countSelesai = 0;
  let countMenunggu = 0;

  if (rows && rows.length > 0) {
    let no = 1;
    rows.forEach((row) => {
      if (row.style.display === "none") return; // Abaikan baris terfilter
      const cells = row.querySelectorAll("td");
      if (cells.length >= 7) {
        const idTrans = cells[0].innerText.trim();
        const tgl = cells[1].innerText.trim();
        const donatur = cells[2].innerText.trim();
        const jenis = cells[3].innerText.trim();
        const bank = cells[4].innerText.trim();
        const nomText = cells[5].innerText.trim();
        const statusText = cells[6].innerText.trim();

        const numVal = parseRupiahNumber(nomText);
        totalNominal += numVal;

        if (statusText.toLowerCase().includes("menunggu")) {
          countMenunggu++;
        } else {
          countSelesai++;
        }

        bodyData.push([
          no.toString(),
          idTrans,
          tgl,
          donatur,
          jenis,
          bank,
          formatRupiah(numVal),
          statusText,
        ]);
        no++;
      }
    });
  }

  // Fallback Data jika tabel kosong
  if (bodyData.length === 0) {
    bodyData.push(
      [
        "1",
        "#ZIS-9021",
        "25/09/2026",
        "H. Gunawan S.",
        "Zakat Penghasilan",
        "BSI",
        "Rp 2.500.000",
        "Menunggu",
      ],
      [
        "2",
        "#ZIS-9020",
        "24/09/2026",
        "Dr. H. Subagyo",
        "Zakat Maal",
        "BCA",
        "Rp 5.000.000",
        "Selesai",
      ],
      [
        "3",
        "#ZIS-9019",
        "24/09/2026",
        "Ibu Hj. Ratna",
        "Infaq Pembangunan TPQ",
        "BSI",
        "Rp 1.000.000",
        "Selesai",
      ],
      [
        "4",
        "#ZIS-9018",
        "23/09/2026",
        "Hamba Allah",
        "Sedekah Subuh",
        "QRIS",
        "Rp 250.000",
        "Selesai",
      ],
      [
        "5",
        "#ZIS-9017",
        "22/09/2026",
        "Bpk. Ahmad Fauzi",
        "Zakat Maal",
        "BSI",
        "Rp 3.500.000",
        "Selesai",
      ],
      [
        "6",
        "#ZIS-9016",
        "21/09/2026",
        "Ibu Siti Aminah",
        "Infaq Anak Yatim",
        "BCA",
        "Rp 750.000",
        "Selesai",
      ],
    );
    totalNominal = 13000000;
    countSelesai = 5;
    countMenunggu = 1;
  }

  // 4. Render Tabel Menggunakan jsPDF AutoTable
  doc.autoTable({
    startY: 51,
    head: [
      [
        "No",
        "ID Transaksi",
        "Tanggal",
        "Nama Donatur",
        "Jenis ZIS",
        "Bank",
        "Nominal",
        "Status",
      ],
    ],
    body: bodyData,
    foot: [
      [
        {
          content: "TOTAL PENERIMAAN ZIS:",
          colSpan: 6,
          styles: {
            halign: "right",
            fontStyle: "bold",
            textColor: [6, 78, 59],
          },
        },
        {
          content: formatRupiah(totalNominal),
          styles: {
            halign: "right",
            fontStyle: "bold",
            textColor: [6, 78, 59],
            fontSize: 9,
          },
        },
        {
          content: `${bodyData.length} Data`,
          styles: { halign: "center", fontStyle: "bold" },
        },
      ],
    ],
    theme: "grid",
    headStyles: {
      fillColor: [6, 95, 70], // Emerald 900
      textColor: [255, 255, 255],
      fontStyle: "bold",
      halign: "center",
      fontSize: 8.5,
    },
    bodyStyles: {
      fontSize: 8,
      textColor: [30, 41, 59],
      cellPadding: 2.2,
    },
    alternateRowStyles: {
      fillColor: [248, 250, 252], // Slate 50
    },
    footStyles: {
      fillColor: [236, 253, 245], // Emerald 50
      textColor: [6, 78, 59],
      fontSize: 8.5,
    },
    columnStyles: {
      0: { halign: "center", cellWidth: 10 },
      1: { halign: "center", cellWidth: 22, fontStyle: "bold" },
      2: { halign: "center", cellWidth: 20 },
      3: { cellWidth: 42, fontStyle: "bold" },
      4: { cellWidth: 36 },
      5: { halign: "center", cellWidth: 16 },
      6: { halign: "right", cellWidth: 26, fontStyle: "bold" },
      7: { halign: "center", cellWidth: 18 },
    },
    didDrawCell: function (data) {
      // Warna khusus teks status
      if (data.section === "body" && data.column.index === 7) {
        const val = data.cell.text[0] || "";
        if (
          val.toLowerCase().includes("selesai") ||
          val.toLowerCase().includes("verified")
        ) {
          doc.setTextColor(4, 120, 87); // Emerald 700
        } else if (val.toLowerCase().includes("menunggu")) {
          doc.setTextColor(180, 83, 9); // Amber 700
        }
      }
    },
  });

  // 5. Terbilang & Tanda Tangan
  let finalY = doc.lastAutoTable.finalY + 6;
  if (finalY > 230) {
    doc.addPage();
    finalY = 20;
  }

  doc.setFont("helvetica", "italic");
  doc.setFontSize(8);
  doc.setTextColor(71, 85, 105);
  doc.text(
    `Terbilang: "${angkaTerbilang(totalNominal).trim()} Rupiah"`,
    14,
    finalY,
  );

  finalY += 10;
  if (finalY > 240) {
    doc.addPage();
    finalY = 20;
  }

  // Bagian Tanda Tangan Dua Kolom
  const leftX = 35;
  const rightX = pageWidth - 65;

  doc.setFont("helvetica", "normal");
  doc.setFontSize(8.5);
  doc.setTextColor(51, 65, 85);

  doc.text("Mengetahui,", leftX, finalY, { align: "center" });
  doc.text("Ketua Yayasan Bina Umat", leftX, finalY + 4, { align: "center" });

  doc.text(`Surabaya, ${getFormattedToday()}`, rightX, finalY, {
    align: "center",
  });
  doc.text("Bendahara UPZ Yayasan", rightX, finalY + 4, { align: "center" });

  // Tanda Tangan / Cap
  doc.setFont("helvetica", "bold");
  doc.setFontSize(9);
  doc.setTextColor(6, 78, 59);
  doc.text("Dr. KH. Abdullah Shodiq", leftX, finalY + 26, { align: "center" });
  doc.setFont("helvetica", "normal");
  doc.setFontSize(7.5);
  doc.setTextColor(100, 116, 139);
  doc.text("Ketua Umum", leftX, finalY + 29.5, { align: "center" });

  doc.setFont("helvetica", "bold");
  doc.setFontSize(9);
  doc.setTextColor(6, 78, 59);
  doc.text("H. Rahmat Hidayat, M.Pd.I", rightX, finalY + 26, {
    align: "center",
  });
  doc.setFont("helvetica", "normal");
  doc.setFontSize(7.5);
  doc.setTextColor(100, 116, 139);
  doc.text("Bendahara UPZ", rightX, finalY + 29.5, { align: "center" });

  // Footer Nomor Halaman
  const pageCount = doc.internal.getNumberOfPages();
  for (let i = 1; i <= pageCount; i++) {
    doc.setPage(i);
    doc.setFont("helvetica", "normal");
    doc.setFontSize(7.5);
    doc.setTextColor(148, 163, 184);
    doc.text(
      `Dokumen Resmi Yayasan Bina Umat Sawunggaling • Halaman ${i} dari ${pageCount}`,
      pageWidth / 2,
      288,
      { align: "center" },
    );
  }

  // Simpan File
  const fileDate = new Date().toISOString().slice(0, 10).replace(/-/g, "");
  doc.save(`Laporan_ZIS_Yayasan_Bina_Umat_${fileDate}.pdf`);
  if (typeof showToast === "function") {
    showToast("Laporan PDF ZIS berhasil diunduh!");
  }
}

// ============================================================================
// 2. EXPORT KEUANGAN & ZIS TO EXCEL (.XLSX)
// ============================================================================
function exportZisToExcel() {
  const table = document.getElementById("table-zis");
  const rows = table ? table.querySelectorAll("tbody tr") : [];

  const dataRows = [];
  let totalNominal = 0;

  if (rows && rows.length > 0) {
    let no = 1;
    rows.forEach((row) => {
      if (row.style.display === "none") return;
      const cells = row.querySelectorAll("td");
      if (cells.length >= 7) {
        const idTrans = cells[0].innerText.trim();
        const tgl = cells[1].innerText.trim();
        const donatur = cells[2].innerText.trim();
        const jenis = cells[3].innerText.trim();
        const bank = cells[4].innerText.trim();
        const nomText = cells[5].innerText.trim();
        const statusText = cells[6].innerText.trim();

        const numVal = parseRupiahNumber(nomText);
        totalNominal += numVal;

        dataRows.push({
          No: no++,
          "ID Transaksi": idTrans,
          Tanggal: tgl,
          "Nama Donatur": donatur,
          "Jenis ZIS": jenis,
          "Bank / Metode": bank,
          "Nominal (Rp)": numVal,
          Status: statusText,
        });
      }
    });
  }

  // Fallback data jika kosong
  if (dataRows.length === 0) {
    dataRows.push(
      {
        No: 1,
        "ID Transaksi": "#ZIS-9021",
        Tanggal: "25/09/2026",
        "Nama Donatur": "H. Gunawan S.",
        "Jenis ZIS": "Zakat Penghasilan",
        "Bank / Metode": "BSI",
        "Nominal (Rp)": 2500000,
        Status: "Menunggu",
      },
      {
        No: 2,
        "ID Transaksi": "#ZIS-9020",
        Tanggal: "24/09/2026",
        "Nama Donatur": "Dr. H. Subagyo",
        "Jenis ZIS": "Zakat Maal",
        "Bank / Metode": "BCA",
        "Nominal (Rp)": 5000000,
        Status: "Selesai",
      },
      {
        No: 3,
        "ID Transaksi": "#ZIS-9019",
        Tanggal: "24/09/2026",
        "Nama Donatur": "Ibu Hj. Ratna",
        "Jenis ZIS": "Infaq Pembangunan TPQ",
        "Bank / Metode": "BSI",
        "Nominal (Rp)": 1000000,
        Status: "Selesai",
      },
      {
        No: 4,
        "ID Transaksi": "#ZIS-9018",
        Tanggal: "23/09/2026",
        "Nama Donatur": "Hamba Allah",
        "Jenis ZIS": "Sedekah Subuh",
        "Bank / Metode": "QRIS",
        "Nominal (Rp)": 250000,
        Status: "Selesai",
      },
      {
        No: 5,
        "ID Transaksi": "#ZIS-9017",
        Tanggal: "22/09/2026",
        "Nama Donatur": "Bpk. Ahmad Fauzi",
        "Jenis ZIS": "Zakat Maal",
        "Bank / Metode": "BSI",
        "Nominal (Rp)": 3500000,
        Status: "Selesai",
      },
      {
        No: 6,
        "ID Transaksi": "#ZIS-9016",
        Tanggal: "21/09/2026",
        "Nama Donatur": "Ibu Siti Aminah",
        "Jenis ZIS": "Infaq Anak Yatim",
        "Bank / Metode": "BCA",
        "Nominal (Rp)": 750000,
        Status: "Selesai",
      },
    );
    totalNominal = 13000000;
  }

  // Jika SheetJS (XLSX) tersedia
  if (typeof window.XLSX !== "undefined") {
    const wsData = [
      ["YAYASAN BINA UMAT SAWUNGGALING SURABAYA"],
      ["UNIT PENGUMPUL ZAKAT (UPZ) & LAYANAN UMAT"],
      ["Jl. Sawunggaling No. 45, Wonokromo, Surabaya • Telp: (031) 567-8901"],
      [""],
      ["REKAPITULASI LAPORAN KEUANGAN ZAKAT, INFAQ, DAN SEDEKAH (ZIS)"],
      [`Waktu Cetak: ${new Date().toLocaleDateString("id-ID")} WIB`],
      [""],
      [
        "No",
        "ID Transaksi",
        "Tanggal",
        "Nama Donatur",
        "Jenis ZIS",
        "Bank / Metode",
        "Nominal (Rp)",
        "Status",
      ],
    ];

    dataRows.forEach((d) => {
      wsData.push([
        d.No,
        d["ID Transaksi"],
        d.Tanggal,
        d["Nama Donatur"],
        d["Jenis ZIS"],
        d["Bank / Metode"],
        d["Nominal (Rp)"],
        d.Status,
      ]);
    });

    // Baris Total
    wsData.push([
      "TOTAL",
      "",
      "",
      "",
      "",
      "",
      totalNominal,
      `${dataRows.length} Transaksi`,
    ]);

    const ws = XLSX.utils.aoa_to_sheet(wsData);

    // Atur Lebar Kolom
    ws["!cols"] = [
      { wch: 6 },
      { wch: 15 },
      { wch: 14 },
      { wch: 28 },
      { wch: 24 },
      { wch: 15 },
      { wch: 18 },
      { wch: 14 },
    ];

    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, "Rekap ZIS");

    const fileDate = new Date().toISOString().slice(0, 10).replace(/-/g, "");
    XLSX.writeFile(wb, `Laporan_ZIS_Yayasan_Bina_Umat_${fileDate}.xlsx`);

    if (typeof showToast === "function") {
      showToast("Laporan Excel (.xlsx) ZIS berhasil diunduh!");
    }
  } else {
    // Fallback direct backend Excel download
    window.location.href = "api_export.php?format=excel&report=zis";
  }
}

// ============================================================================
// 3. CETAK KWITANSI / BUKTI SETORAN ZIS (PDF RECEIPT)
// ============================================================================
function exportSingleReceiptPdf(transId, nama, jenis, bank, nominalStr, tgl) {
  if (typeof window.jspdf === "undefined") {
    const params = new URLSearchParams({
      format: "receipt",
      id: transId || "9021",
      nama: nama || "H. Gunawan S.",
      jenis: jenis || "Zakat Penghasilan",
      bank: bank || "BSI",
      nominal: parseRupiahNumber(nominalStr) || 2500000,
      tgl: tgl || getFormattedToday(),
    });
    window.open(`api_export.php?${params.toString()}`, "_blank");
    return;
  }

  const { jsPDF } = window.jspdf;
  const doc = new jsPDF("p", "mm", "a4");
  const pageWidth = doc.internal.pageSize.getWidth();

  const nominalNum = parseRupiahNumber(nominalStr);

  // Border Bingkai Kwitansi Elegan
  doc.setDrawColor(6, 78, 59);
  doc.setLineWidth(1);
  doc.rect(12, 12, pageWidth - 24, 180);

  doc.setDrawColor(202, 138, 4); // Gold border inner
  doc.setLineWidth(0.4);
  doc.rect(14, 14, pageWidth - 28, 176);

  // Header Kop Yayasan
  doc.setFont("helvetica", "bold");
  doc.setFontSize(14);
  doc.setTextColor(6, 78, 59);
  doc.text("YAYASAN BINA UMAT SAWUNGGALING", pageWidth / 2, 24, {
    align: "center",
  });

  doc.setFont("helvetica", "bold");
  doc.setFontSize(8.5);
  doc.setTextColor(180, 83, 9);
  doc.text(
    "UNIT PENGUMPUL ZAKAT (UPZ) • REKENING RESMI BSI & BCA",
    pageWidth / 2,
    29,
    { align: "center" },
  );

  doc.setFont("helvetica", "normal");
  doc.setFontSize(7.5);
  doc.setTextColor(71, 85, 105);
  doc.text(
    "Jl. Sawunggaling No. 45, Wonokromo, Surabaya • Telp: (031) 567-8901 • www.binaumat.or.id",
    pageWidth / 2,
    33,
    { align: "center" },
  );

  doc.setDrawColor(6, 78, 59);
  doc.setLineWidth(0.6);
  doc.line(20, 36, pageWidth - 20, 36);

  // Judul Kwitansi
  doc.setFont("helvetica", "bold");
  doc.setFontSize(12);
  doc.setTextColor(15, 23, 42);
  doc.text("KWITANSI BUKTI PENERIMAAN ZIS", pageWidth / 2, 45, {
    align: "center",
  });

  doc.setFont("helvetica", "normal");
  doc.setFontSize(8);
  doc.setTextColor(100, 116, 139);
  const curYm = new Date().toISOString().slice(0, 7).replace("-", "/");
  doc.text(
    `Nomor Registrasi: KWT/ZIS/${curYm}/${transId || "9021"}`,
    pageWidth / 2,
    50,
    { align: "center" },
  );

  // Rincian Data Transaksi Box
  doc.setFillColor(240, 253, 244); // Emerald 50
  doc.roundedRect(20, 56, pageWidth - 40, 60, 3, 3, "F");
  doc.setDrawColor(167, 243, 208);
  doc.roundedRect(20, 56, pageWidth - 40, 60, 3, 3, "D");

  const startX = 26;
  let curY = 66;

  doc.setFont("helvetica", "bold");
  doc.setFontSize(9);
  doc.setTextColor(51, 65, 85);

  const fields = [
    ["Telah Diterima Dari", `: ${nama || "Hamba Allah"}`],
    ["Jenis Penyaluran / ZIS", `: ${jenis || "Infaq"}`],
    ["Metode / Bank Tujuan", `: ${bank || "BSI Syariah"}`],
    ["Tanggal Transaksi", `: ${tgl || getFormattedToday()}`],
    ["Nominal Pembayaran", `: ${formatRupiah(nominalNum)}`],
  ];

  fields.forEach(([label, val], idx) => {
    doc.setFont("helvetica", "normal");
    doc.setTextColor(71, 85, 105);
    doc.text(label, startX, curY);

    doc.setFont("helvetica", idx === 4 ? "bold" : "bold");
    doc.setTextColor(
      idx === 4 ? 6 : 15,
      idx === 4 ? 78 : 23,
      idx === 4 ? 59 : 42,
    );
    if (idx === 4) doc.setFontSize(11);
    doc.text(val, startX + 46, curY);
    if (idx === 4) doc.setFontSize(9);

    curY += 8.5;
  });

  // Terbilang
  curY = 122;
  doc.setFont("helvetica", "italic");
  doc.setFontSize(8.5);
  doc.setTextColor(51, 65, 85);
  doc.text(
    `Terbilang: "${angkaTerbilang(nominalNum).trim()} Rupiah"`,
    22,
    curY,
  );

  // Doa Penerima Zakat
  doc.setFillColor(254, 252, 232); // Amber 50
  doc.roundedRect(20, 127, pageWidth - 40, 18, 2, 2, "F");
  doc.setDrawColor(253, 230, 138);
  doc.roundedRect(20, 127, pageWidth - 40, 18, 2, 2, "D");

  doc.setFont("helvetica", "bold");
  doc.setFontSize(8);
  doc.setTextColor(146, 64, 14); // Amber 800
  doc.text("Doa untuk Muzakki / Donatur:", pageWidth / 2, 132.5, {
    align: "center",
  });

  doc.setFont("helvetica", "italic");
  doc.setFontSize(7.5);
  doc.setTextColor(180, 83, 9);
  doc.text(
    "\"Ajarakallahu fiima a'thaita wa baaraka fiima abqaita wa ja'alahu laka thahuura.\"",
    pageWidth / 2,
    137.5,
    { align: "center" },
  );
  doc.text(
    "(Semoga Allah melimpahkan pahala dan keberkahan serta menjadikannya pembersih harta)",
    pageWidth / 2,
    141.5,
    { align: "center" },
  );

  // Tanda Tangan & QR Validasi
  const signY = 153;
  doc.setFont("helvetica", "normal");
  doc.setFontSize(7.5);
  doc.setTextColor(100, 116, 139);
  doc.text("QR Verifikasi Digital:", 32, signY);
  doc.rect(26, signY + 3, 22, 22);
  doc.setFontSize(6.5);
  doc.text("TERVERIFIKASI", 37, signY + 14, { align: "center" });
  doc.text("UPZ BINA UMAT", 37, signY + 18, { align: "center" });

  const rightSignX = pageWidth - 55;
  doc.setFont("helvetica", "normal");
  doc.setFontSize(8);
  doc.setTextColor(51, 65, 85);
  doc.text(`Surabaya, ${getFormattedToday()}`, rightSignX, signY, {
    align: "center",
  });
  doc.text("Petugas UPZ Penerima,", rightSignX, signY + 4, { align: "center" });

  doc.setFont("helvetica", "bold");
  doc.setFontSize(8.5);
  doc.setTextColor(6, 78, 59);
  doc.text("H. Rahmat Hidayat, M.Pd.I", rightSignX, signY + 24, {
    align: "center",
  });
  doc.setFont("helvetica", "normal");
  doc.setFontSize(7);
  doc.setTextColor(100, 116, 139);
  doc.text("NIP: 2020.UPZ.001", rightSignX, signY + 27.5, { align: "center" });

  // Simpan Kwitansi
  const cleanName = (nama || "Donatur").replace(/[^a-zA-Z0-9]/g, "_");
  doc.save(`Kwitansi_ZIS_${transId || "9021"}_${cleanName}.pdf`);

  if (typeof showToast === "function") {
    showToast(`Kwitansi resmi untuk ${nama || "Donatur"} berhasil diunduh!`);
  }
}

// ============================================================================
// 4. EXPORT DATA PENGGUNA (JAMAAH & PENGURUS) TO PDF & EXCEL
// ============================================================================
function exportUsersToPdf() {
  if (typeof window.jspdf === "undefined") {
    window.open("api_export.php?format=pdf&report=users", "_blank");
    return;
  }

  const { jsPDF } = window.jspdf;
  const doc = new jsPDF("p", "mm", "a4");
  const pageWidth = doc.internal.pageSize.getWidth();

  // Kop Yayasan
  doc.setFillColor(6, 78, 59);
  doc.rect(0, 0, pageWidth, 5, "F");

  doc.setFont("helvetica", "bold");
  doc.setFontSize(13);
  doc.setTextColor(6, 78, 59);
  doc.text("YAYASAN BINA UMAT SAWUNGGALING SURABAYA", pageWidth / 2, 16, {
    align: "center",
  });

  doc.setFontSize(8.5);
  doc.setTextColor(100, 116, 139);
  doc.text(
    "DAFTAR DATA PENGGUNA TERDAFTAR (JAMAAH & PENGURUS)",
    pageWidth / 2,
    21,
    { align: "center" },
  );
  doc.text(
    `Waktu Cetak: ${new Date().toLocaleDateString("id-ID")} WIB`,
    pageWidth / 2,
    25.5,
    { align: "center" },
  );

  doc.setDrawColor(6, 78, 59);
  doc.setLineWidth(0.6);
  doc.line(14, 28, pageWidth - 14, 28);

  // Ambil Data dari Tabel #table-users
  const table = document.getElementById("table-users");
  const rows = table ? table.querySelectorAll("tbody tr") : [];

  const bodyData = [];
  let no = 1;
  rows.forEach((row) => {
    if (row.style.display === "none") return;
    const cells = row.querySelectorAll("td");
    if (cells.length >= 4) {
      bodyData.push([
        no.toString(),
        cells[0].innerText.trim(),
        cells[1].innerText.trim(),
        cells[2].innerText.trim(),
        cells[3].innerText.trim(),
      ]);
      no++;
    }
  });

  if (bodyData.length === 0) {
    bodyData.push(
      [
        "1",
        "H. Rahmat Hidayat",
        "pengurus@binaumat.or.id",
        "PENGURUS",
        "Online",
      ],
      ["2", "Ahmad Fauzi", "fauzi@gmail.com", "JAMAAH", "Offline"],
      ["3", "Ibu Hj. Siti Aminah", "aminah@yahoo.com", "JAMAAH", "Offline"],
      [
        "4",
        "Ustadz Mansyur Al-Hafidz",
        "mansyur@binaumat.or.id",
        "PENGURUS",
        "Offline",
      ],
    );
  }

  doc.autoTable({
    startY: 33,
    head: [
      ["No", "Nama Lengkap", "Alamat Email", "Role / Hak Akses", "Status Akun"],
    ],
    body: bodyData,
    theme: "grid",
    headStyles: {
      fillColor: [6, 95, 70],
      textColor: [255, 255, 255],
      fontStyle: "bold",
      halign: "center",
    },
    columnStyles: {
      0: { halign: "center", cellWidth: 12 },
      1: { cellWidth: 55, fontStyle: "bold" },
      2: { cellWidth: 60 },
      3: { halign: "center", cellWidth: 32 },
      4: { halign: "center", cellWidth: 25 },
    },
  });

  doc.save(
    `Data_Pengguna_Yayasan_Bina_Umat_${new Date().toISOString().slice(0, 10)}.pdf`,
  );
  if (typeof showToast === "function") {
    showToast("Data Pengguna PDF berhasil diunduh!");
  }
}

function exportUsersToExcel() {
  const table = document.getElementById("table-users");
  const rows = table ? table.querySelectorAll("tbody tr") : [];

  const dataRows = [];
  let no = 1;
  rows.forEach((row) => {
    if (row.style.display === "none") return;
    const cells = row.querySelectorAll("td");
    if (cells.length >= 4) {
      dataRows.push({
        No: no++,
        "Nama Lengkap": cells[0].innerText.trim(),
        "Alamat Email": cells[1].innerText.trim(),
        "Role / Peran": cells[2].innerText.trim(),
        Status: cells[3].innerText.trim(),
      });
    }
  });

  if (dataRows.length === 0) {
    dataRows.push(
      {
        No: 1,
        "Nama Lengkap": "H. Rahmat Hidayat",
        "Alamat Email": "pengurus@binaumat.or.id",
        "Role / Peran": "PENGURUS",
        Status: "Online",
      },
      {
        No: 2,
        "Nama Lengkap": "Ahmad Fauzi",
        "Alamat Email": "fauzi@gmail.com",
        "Role / Peran": "JAMAAH",
        Status: "Offline",
      },
      {
        No: 3,
        "Nama Lengkap": "Ibu Hj. Siti Aminah",
        "Alamat Email": "aminah@yahoo.com",
        "Role / Peran": "JAMAAH",
        Status: "Offline",
      },
      {
        No: 4,
        "Nama Lengkap": "Ustadz Mansyur Al-Hafidz",
        "Alamat Email": "mansyur@binaumat.or.id",
        "Role / Peran": "PENGURUS",
        Status: "Offline",
      },
    );
  }

  if (typeof window.XLSX !== "undefined") {
    const ws = XLSX.utils.json_to_sheet(dataRows);
    ws["!cols"] = [
      { wch: 6 },
      { wch: 28 },
      { wch: 28 },
      { wch: 16 },
      { wch: 14 },
    ];

    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, "Data Pengguna");
    XLSX.writeFile(
      wb,
      `Data_Pengguna_Yayasan_Bina_Umat_${new Date().toISOString().slice(0, 10)}.xlsx`,
    );

    if (typeof showToast === "function") {
      showToast("Data Pengguna Excel (.xlsx) berhasil diunduh!");
    }
  } else {
    window.location.href = "api_export.php?format=excel&report=users";
  }
}

// ============================================================================
// 5. EXPORT TRANSPARANSI LAPORAN ZIS (UNTUK WEBSITE UTAMA / INDEX.HTML)
// ============================================================================
function exportTransparencyReport(format) {
  if (format === "PDF") {
    if (typeof window.jspdf !== "undefined") {
      const { jsPDF } = window.jspdf;
      const doc = new jsPDF("p", "mm", "a4");
      const pageWidth = doc.internal.pageSize.getWidth();

      doc.setFillColor(6, 78, 59);
      doc.rect(0, 0, pageWidth, 5, "F");

      doc.setFont("helvetica", "bold");
      doc.setFontSize(13);
      doc.setTextColor(6, 78, 59);
      doc.text("YAYASAN BINA UMAT SAWUNGGALING SURABAYA", pageWidth / 2, 16, {
        align: "center",
      });

      doc.setFontSize(9);
      doc.setTextColor(180, 83, 9);
      doc.text(
        "TRANSPARANSI PUBLIKASI LAPORAN KEUANGAN ZIS",
        pageWidth / 2,
        21,
        { align: "center" },
      );

      doc.setFont("helvetica", "normal");
      doc.setFontSize(8);
      doc.setTextColor(100, 116, 139);
      doc.text(
        "Periode: Bulan Agustus 2026 • Status: Audit Internal Lulus",
        pageWidth / 2,
        25.5,
        { align: "center" },
      );

      doc.setDrawColor(6, 78, 59);
      doc.setLineWidth(0.6);
      doc.line(14, 28, pageWidth - 14, 28);

      const tableData = [
        [
          "1",
          "Zakat Maal & Penghasilan",
          "Rp 45.200.000",
          "Rp 42.000.000",
          "120 Fakir / Dhuafa",
          "Rp 3.200.000",
        ],
        [
          "2",
          "Infaq & Sedekah Terikat",
          "Rp 28.500.000",
          "Rp 25.100.000",
          "45 Santri Tahfidz",
          "Rp 3.400.000",
        ],
        [
          "3",
          "Kotak Infaq Subuh Masjid",
          "Rp 12.800.000",
          "Rp 10.500.000",
          "Operasional Kajian",
          "Rp 2.300.000",
        ],
      ];

      doc.autoTable({
        startY: 33,
        head: [
          [
            "No",
            "Kategori",
            "Penerimaan",
            "Penyaluran",
            "Penerima Manfaat",
            "Saldo Akhir",
          ],
        ],
        body: tableData,
        foot: [
          [
            {
              content: "TOTAL DANA:",
              colSpan: 2,
              styles: { halign: "right", fontStyle: "bold" },
            },
            {
              content: "Rp 86.500.000",
              styles: {
                halign: "right",
                fontStyle: "bold",
                textColor: [6, 78, 59],
              },
            },
            {
              content: "Rp 77.600.000",
              styles: {
                halign: "right",
                fontStyle: "bold",
                textColor: [185, 28, 28],
              },
            },
            {
              content: "165+ Mustahik",
              styles: { halign: "center", fontStyle: "bold" },
            },
            {
              content: "Rp 8.900.000",
              styles: {
                halign: "right",
                fontStyle: "bold",
                textColor: [6, 78, 59],
              },
            },
          ],
        ],
        theme: "grid",
        headStyles: {
          fillColor: [6, 95, 70],
          textColor: [255, 255, 255],
          fontStyle: "bold",
          halign: "center",
        },
      });

      doc.save("Laporan_Transparansi_ZIS_Bina_Umat.pdf");
      if (typeof showToast === "function") {
        showToast("Laporan Transparansi PDF berhasil diunduh!");
      }
    } else {
      window.open("api_export.php?format=pdf&report=zis", "_blank");
    }
  } else if (format === "Excel") {
    if (typeof window.XLSX !== "undefined") {
      const wsData = [
        ["YAYASAN BINA UMAT SAWUNGGALING SURABAYA"],
        ["LAPORAN TRANSPARANSI PENYALURAN ZIS"],
        [""],
        [
          "Kategori",
          "Penerimaan (Rp)",
          "Penyaluran (Rp)",
          "Penerima Manfaat",
          "Saldo Akhir (Rp)",
        ],
        [
          "Zakat Maal & Penghasilan",
          45200000,
          42000000,
          "120 Fakir / Dhuafa",
          3200000,
        ],
        [
          "Infaq & Sedekah Terikat",
          28500000,
          25100000,
          "45 Santri Tahfidz",
          3400000,
        ],
        [
          "Kotak Infaq Subuh Masjid",
          12800000,
          10500000,
          "Operasional Kajian",
          2300000,
        ],
        ["TOTAL", 86500000, 77600000, "165+ Mustahik", 8900000],
      ];

      const ws = XLSX.utils.aoa_to_sheet(wsData);
      ws["!cols"] = [
        { wch: 30 },
        { wch: 20 },
        { wch: 20 },
        { wch: 24 },
        { wch: 18 },
      ];

      const wb = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(wb, ws, "Transparansi ZIS");
      XLSX.writeFile(wb, "Laporan_Transparansi_ZIS_Bina_Umat.xlsx");

      if (typeof showToast === "function") {
        showToast("Laporan Transparansi Excel (.xlsx) berhasil diunduh!");
      }
    } else {
      window.location.href = "api_export.php?format=excel&report=zis";
    }
  }
}

// Global Export Router Function
function exportReport(type) {
  if (type === "PDF" || type === "pdf") {
    exportZisToPdf();
  } else if (
    type === "Excel" ||
    type === "excel" ||
    type === "XLSX" ||
    type === "xlsx"
  ) {
    exportZisToExcel();
  }
}
