<section>
    <p class="payment-kicker">ADMINISTRASI KEUANGAN</p>
    <h1 class="payment-title">Verifikasi pembayaran</h1>
    <p class="payment-subtitle">Periksa bukti, setujui pembayaran, atau tolak pengajuan yang tidak sesuai.</p>

    @if (session()->has('success'))
        <div class="alert-box alert-success" role="status">{{ session('success') }}</div>
    @endif
    @if ($errors->has('verification'))
        <div class="alert-box alert-info" role="alert">{{ $errors->first('verification') }}</div>
    @endif

    <section class="payment-card">
        <h2>Menunggu verifikasi <span class="payment-status status-pending">{{ $pendingPayments->count() }}</span></h2>
        <p class="payment-help">Pembayaran manual menunggu verifikasi; status DOKU diperbarui otomatis setelah notifikasi gateway terverifikasi.</p>
        @forelse ($pendingPayments as $row)
            @php($payment = $row['payment'])
            @php($invoice = $row['invoice'])
            @php($student = $row['student'])
            <article class="review-card">
                <div class="review-details">
                    <div><span>MAHASISWA</span><strong>{{ $student?->nama_lengkap ?? 'Data mahasiswa tidak ditemukan' }}</strong><small>{{ $student?->nim ?? '—' }}</small></div>
                    <div><span>INVOICE</span><strong>{{ $invoice?->no_invoice ?? '—' }}</strong><small>{{ $payment->metode_bayar }} · {{ $payment->tgl_bayar }}</small></div>
                    <div><span>JUMLAH</span><strong>Rp {{ number_format($payment->jumlah_bayar, 0, ',', '.') }}</strong><small>Status tagihan: {{ $invoice?->status_bayar ?? '—' }}</small></div>
                </div>
                <div class="review-actions">
                    @if ($payment->gateway_provider === 'doku')
                        <span class="review-no-proof">DOKU · {{ $payment->gateway_status ?? 'PENDING' }}</span>
                        <button class="review-button review-approve" type="button" wire:click="reconcile({{ $payment->id_pembayaran }})" wire:loading.attr="disabled">Periksa status DOKU</button>
                    @else
                    @if ($payment->bukti_bayar)
                        <a class="review-link" href="{{ route('payments.admin.proof', $payment->id_pembayaran) }}">Lihat bukti</a>
                    @else
                        <span class="review-no-proof">Tidak ada berkas bukti</span>
                    @endif
                    <button class="review-button review-reject" type="button" wire:click="reject({{ $payment->id_pembayaran }})" wire:loading.attr="disabled">Tolak</button>
                    <button class="review-button review-approve" type="button" wire:click="verify({{ $payment->id_pembayaran }})" wire:loading.attr="disabled">Verifikasi</button>
                    @endif
                </div>
                @if ($payment->gateway_provider !== 'doku')
                    <label class="form-label" for="rejection-reason-{{ $payment->id_pembayaran }}">Alasan penolakan</label>
                    <textarea
                        id="rejection-reason-{{ $payment->id_pembayaran }}"
                        class="form-control"
                        rows="2"
                        maxlength="500"
                        wire:model="rejectionReasons.{{ $payment->id_pembayaran }}"
                        aria-describedby="rejection-error-{{ $payment->id_pembayaran }}"
                    ></textarea>
                    @error('rejectionReasons.'.$payment->id_pembayaran)
                        <span id="rejection-error-{{ $payment->id_pembayaran }}" class="form-error" role="alert">{{ $message }}</span>
                    @enderror
                @endif
            </article>
        @empty
            <div class="payment-empty">Semua pengajuan pembayaran sudah ditinjau.</div>
        @endforelse
    </section>

    <section class="payment-card review-history">
        <h2>Riwayat verifikasi</h2>
        @if ($paymentHistory->isNotEmpty())
            <div class="review-table-wrap">
                <table class="payment-table review-table">
                    <thead><tr><th>MAHASISWA</th><th>INVOICE</th><th>TANGGAL</th><th>JUMLAH</th><th>STATUS</th><th>CATATAN</th></tr></thead>
                    <tbody>
                        @foreach ($paymentHistory as $row)
                            @php($payment = $row['payment'])
                            <tr>
                                <td>{{ $row['student']?->nama_lengkap ?? '—' }}</td>
                                <td>{{ $row['invoice']?->no_invoice ?? '—' }}</td>
                                <td>{{ $payment->tgl_bayar }}</td>
                                <td>Rp {{ number_format($payment->jumlah_bayar, 0, ',', '.') }}</td>
                                <td><span class="payment-status status-{{ $payment->status_verifikasi }}">{{ ucfirst($payment->status_verifikasi) }}</span></td>
                                <td>{{ $payment->catatan_verifikasi ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="payment-empty">Belum ada pembayaran yang selesai diverifikasi.</div>
        @endif
    </section>
</section>
