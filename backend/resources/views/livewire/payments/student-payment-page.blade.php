<section>
    <p class="payment-kicker">KEUANGAN MAHASISWA</p>
    <h1 class="payment-title">Pembayaran kuliah</h1>
    <p class="payment-subtitle">Ajukan pembayaran dan pantau proses verifikasi tagihan Anda.</p>

    @if (session()->has('success'))
        <div class="alert-box alert-success" role="status">{{ session('success') }}</div>
    @endif
    @if ($errors->has('verification'))
        <div class="alert-box alert-info" role="alert">{{ $errors->first('verification') }}</div>
    @endif
    @if ($errors->has('gateway'))
        <div class="alert-box alert-info" role="alert">{{ $errors->first('gateway') }}</div>
    @endif

    <div class="payment-grid">
        <section class="payment-card">
            <h2>Ajukan pembayaran</h2>
            <p class="payment-help">Pembayaran berstatus menunggu sampai bagian keuangan memeriksa bukti dan menyetujuinya.</p>

            @if ($invoice)
                <div class="payment-balance">
                    <span>Sisa yang belum terbayar atau diajukan</span>
                    <strong>Rp {{ number_format($balance, 0, ',', '.') }}</strong>
                    <small>{{ $invoice->no_invoice }} · batas {{ $invoice->batas_pembayaran }}</small>
                    <a class="invoice-download" href="{{ route('payments.invoice', $invoice->id_tagihan) }}">
                        <i aria-hidden="true">↓</i> Unduh nota invoice (PDF)
                    </a>
                </div>

                <form wire:submit="submit">
                    <label class="form-label" for="invoice">Tagihan</label>
                    <select id="invoice" class="form-select" wire:model.live="selectedInvoiceId">
                        @foreach ($invoices as $item)
                            <option value="{{ $item->id_tagihan }}">
                                {{ $item->no_invoice }} — Rp {{ number_format($item->nominal_tagihan, 0, ',', '.') }}
                            </option>
                        @endforeach
                    </select>
                    @error('selectedInvoiceId') <span class="form-error">{{ $message }}</span> @enderror

                    <label class="form-label" for="amount">Jumlah pembayaran (rupiah)</label>
                    <input id="amount" class="form-control" type="number" min="1" step="1" wire:model.live.debounce.300ms="amount" required>
                    @error('amount') <span class="form-error">{{ $message }}</span> @enderror

                    <label class="form-label" for="method">Metode pembayaran</label>
                    <select id="method" class="form-select" wire:model.live="method">
                        <option value="Transfer">Transfer bank</option>
                        <option value="VA">Virtual account</option>
                        <option value="Tunai">Tunai di bagian keuangan</option>
                        @if ($dokuEnabled)
                            <option value="DOKU">DOKU Checkout (sandbox)</option>
                        @endif
                    </select>

                    @if ($method === 'DOKU')
                        <section class="demo-payment-info" aria-label="Pembayaran DOKU sandbox">
                            <div class="demo-payment-heading">
                                <span class="demo-badge">SANDBOX</span>
                                <strong>Checkout aman oleh DOKU</strong>
                            </div>
                            <p class="payment-help">Anda akan diarahkan ke halaman checkout sandbox DOKU. Jangan gunakan untuk transaksi uang sungguhan.</p>
                        </section>
                    @endif

                    @if (in_array($method, ['Transfer', 'VA'], true) && $paymentInstructions)
                        <section class="demo-payment-info" aria-label="Informasi pembayaran simulasi">
                            <div class="demo-payment-heading">
                                <span class="demo-badge">SIMULASI</span>
                                <strong>{{ $method === 'VA' ? 'Virtual account contoh' : 'Rekening transfer contoh' }}</strong>
                            </div>
                            <div class="demo-payment-details">
                                @if ($method === 'Transfer')
                                    <div class="bank-row"><span>Bank</span><strong>{{ $paymentInstructions['bank_name'] }}</strong></div>
                                    <div class="bank-row"><span>Nama rekening</span><strong>{{ $paymentInstructions['account_name'] }}</strong></div>
                                    <div class="bank-row"><span>Nomor rekening</span><strong>{{ $paymentInstructions['account_number'] }}</strong></div>
                                @else
                                    <div class="bank-row"><span>Virtual account</span><strong>{{ $paymentInstructions['virtual_account'] }}</strong></div>
                                @endif
                                <div class="bank-row"><span>Nominal</span><strong>Rp {{ number_format((int) $amount, 0, ',', '.') }}</strong></div>
                                <div class="demo-qr-wrap">
                                    <img src="{{ $paymentInstructions['qr_data_uri'] }}" alt="QR data pembayaran simulasi">
                                    <span>QR ini berisi data demonstrasi, bukan QR pembayaran aktif.</span>
                                </div>
                            </div>
                            <p class="demo-payment-warning">Jangan transfer dana sungguhan. Sistem ini tidak terhubung ke bank atau penyedia pembayaran.</p>
                        </section>
                    @endif

                    @if (in_array($method, ['Transfer', 'VA'], true))
                        <label class="form-label" for="proof">Bukti pembayaran</label>
                        <input id="proof" class="form-control" type="file" accept=".jpg,.jpeg,.png,.pdf" wire:model="proof">
                        <p class="form-hint">Format JPG, PNG, atau PDF; ukuran maksimum 5 MB.</p>
                        @error('proof') <span class="form-error">{{ $message }}</span> @enderror
                        @if ($proof)
                            <p class="proof-preview">Berkas dipilih: {{ $proof->getClientOriginalName() }}</p>
                        @endif
                        <div wire:loading wire:target="proof" class="wire-loading">Mengunggah bukti…</div>
                    @endif

                    @if ($method === 'DOKU')
                        <div wire:loading wire:target="startDokuPayment" class="wire-loading">Membuat checkout DOKU…</div>
                        <button class="payment-button" type="button" wire:click="startDokuPayment" wire:loading.attr="disabled" wire:target="startDokuPayment" @disabled($balance < 1 && !$canResumeDoku)>
                            <span>Lanjut ke DOKU Sandbox</span>
                            <span aria-hidden="true">→</span>
                        </button>
                    @else
                        <div wire:loading wire:target="submit" class="wire-loading">Mengirim pengajuan…</div>
                        <button class="payment-button" type="submit" wire:loading.attr="disabled" wire:target="submit,proof" @disabled($balance < 1)>
                            <span>Ajukan pembayaran</span>
                            <span aria-hidden="true">→</span>
                        </button>
                    @endif
                </form>
            @else
                <div class="alert-box alert-info">Belum ada tagihan kuliah yang tercatat pada akun ini.</div>
            @endif
        </section>

        <aside class="payment-card">
            <h2>Informasi pembayaran</h2>
            <p class="payment-help">Transfer, QR, dan virtual account manual tetap simulasi. DOKU Checkout, jika dikonfigurasi, hanya terhubung ke lingkungan sandbox.</p>
            <div class="alert-box alert-info">Jangan transfer dana sungguhan. Checkout DOKU sandbox tidak memproses uang nyata.</div>
            <p class="payment-help">Pilih transfer bank atau virtual account pada formulir untuk melihat data simulasi khusus tagihan.</p>
            <div class="payment-history">
                <h2>Riwayat pengajuan</h2>
                @if ($payments->isNotEmpty())
                    <table class="payment-table">
                        <thead><tr><th>TANGGAL</th><th>JUMLAH</th><th>STATUS</th></tr></thead>
                        <tbody>
                            @foreach ($payments as $payment)
                                <tr>
                                    <td>{{ $payment->tgl_bayar }}</td>
                                    <td>Rp {{ number_format($payment->jumlah_bayar, 0, ',', '.') }}</td>
                                    <td>
                                        <span class="payment-status status-{{ $payment->status_verifikasi }}">{{ ucfirst($payment->status_verifikasi) }}</span>
                                        @if ($payment->status_verifikasi === 'ditolak' && $payment->catatan_verifikasi)
                                            <small class="payment-rejection-reason">{{ $payment->catatan_verifikasi }}</small>
                                        @endif
                                        @if ($payment->gateway_provider === 'doku' && $payment->status_verifikasi === 'pending_gateway' && $payment->gateway_url)
                                            <a class="payment-rejection-reason" href="{{ $payment->gateway_url }}" target="_blank" rel="noopener noreferrer">Lanjutkan checkout DOKU sandbox</a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <p class="payment-help">Belum ada pembayaran yang diajukan.</p>
                @endif
            </div>
        </aside>
    </div>
</section>
