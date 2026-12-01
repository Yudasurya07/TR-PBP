<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Nota {{ $invoice->no_invoice }} · SIAKAD</title>
    <style>
        @page { margin: 34px; }
        body { color: #26372e; font: 12px "DejaVu Sans", sans-serif; line-height: 1.5; }
        .header { border-bottom: 2px solid #2e7658; margin-bottom: 24px; padding-bottom: 14px; }
        .brand { color: #2e7658; font-size: 13px; font-weight: bold; letter-spacing: 1px; }
        h1 { font-size: 22px; margin: 12px 0 2px; }
        .muted { color: #718078; }
        .details { margin: 18px 0; width: 100%; }
        .details td { padding: 4px 12px 4px 0; vertical-align: top; width: 50%; }
        .summary { border-collapse: collapse; margin: 22px 0; width: 100%; }
        .summary td { border-bottom: 1px solid #e5ebe7; padding: 9px 5px; }
        .summary td:last-child { text-align: right; }
        .summary .total td { border-top: 2px solid #2e7658; color: #2e7658; font-size: 14px; font-weight: bold; }
        .section-title { font-size: 14px; margin: 26px 0 10px; }
        .history { border-collapse: collapse; width: 100%; }
        .history th, .history td { border-bottom: 1px solid #e5ebe7; padding: 8px 5px; text-align: left; }
        .history th { color: #718078; font-size: 9px; }
        .payment-box { background: #f3f8f4; border: 1px solid #dce9df; margin-top: 24px; padding: 14px; }
        .payment-box h2 { font-size: 13px; margin: 0 0 5px; }
        .payment-info { margin: 8px 0; }
        .qr { float: right; height: 118px; width: 118px; }
        .notice { background: #fff7e6; border: 1px solid #f0dfb8; color: #765a24; margin-top: 18px; padding: 10px; }
        .footer { border-top: 1px solid #e5ebe7; color: #718078; font-size: 9px; margin-top: 28px; padding-top: 10px; }
    </style>
</head>
<body>
    <header class="header">
        <div class="brand">SIAKAD · PORTAL AKADEMIK</div>
        <h1>Nota Tagihan Kuliah</h1>
        <div class="muted">Nomor invoice: <strong>{{ $invoice->no_invoice }}</strong></div>
    </header>

    <table class="details">
        <tr>
            <td><span class="muted">Nama mahasiswa</span><br><strong>{{ $student->nama_lengkap }}</strong></td>
            <td><span class="muted">NIM</span><br><strong>{{ $student->nim }}</strong></td>
        </tr>
        <tr>
            <td><span class="muted">Tanggal unduh</span><br>{{ now()->format('d/m/Y') }}</td>
            <td><span class="muted">Batas pembayaran</span><br>{{ $invoice->batas_pembayaran ?? '—' }}</td>
        </tr>
    </table>

    <table class="summary">
        <tr><td>Nominal tagihan</td><td>Rp {{ number_format($invoice->nominal_tagihan, 0, ',', '.') }}</td></tr>
        <tr><td>Pembayaran terverifikasi</td><td>Rp {{ number_format($paidAmount, 0, ',', '.') }}</td></tr>
        <tr><td>Pengajuan menunggu verifikasi</td><td>Rp {{ number_format($pendingAmount, 0, ',', '.') }}</td></tr>
        <tr class="total"><td>Sisa yang dapat diajukan</td><td>Rp {{ number_format($remainingAmount, 0, ',', '.') }}</td></tr>
    </table>

    <h2 class="section-title">Riwayat pembayaran</h2>
    @if ($payments->isNotEmpty())
        <table class="history">
            <thead>
                <tr><th>TANGGAL</th><th>METODE</th><th>JUMLAH</th><th>STATUS</th></tr>
            </thead>
            <tbody>
                @foreach ($payments as $payment)
                    <tr>
                        <td>{{ $payment->tgl_bayar }}</td>
                        <td>{{ $payment->metode_bayar }}</td>
                        <td>Rp {{ number_format($payment->jumlah_bayar, 0, ',', '.') }}</td>
                        <td>{{ ucfirst($payment->status_verifikasi) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p class="muted">Belum ada pembayaran yang diajukan.</p>
    @endif

    <div class="payment-box">
        <img class="qr" src="{{ $paymentInstructions['qr_data_uri'] }}" alt="QR pembayaran simulasi">
        <h2>Informasi pembayaran simulasi</h2>
        <div class="muted">Data contoh untuk demonstrasi. Tidak dapat digunakan untuk transfer sungguhan.</div>
        <div class="payment-info">
            Bank: <strong>{{ $paymentInstructions['bank_name'] }}</strong><br>
            Rekening: <strong>{{ $paymentInstructions['account_number'] }}</strong><br>
            Virtual account: <strong>{{ $paymentInstructions['virtual_account'] }}</strong><br>
            Nominal: <strong>Rp {{ number_format($remainingAmount, 0, ',', '.') }}</strong>
        </div>
        <div style="clear:both"></div>
    </div>

    <div class="notice">
        Nota ini merupakan dokumen informasi tagihan, bukan bukti pembayaran atau konfirmasi pelunasan.
        Pembayaran baru tercatat setelah diverifikasi oleh bagian keuangan.
    </div>

    <footer class="footer">Dokumen dibuat otomatis oleh SIAKAD. Simpan nota ini untuk referensi pembayaran.</footer>
</body>
</html>
