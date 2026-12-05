<?php

namespace Tests\Feature;

use App\Livewire\Payments\AdminPaymentReviewPage;
use App\Livewire\Payments\StudentPaymentPage;
use App\Models\AcademicRecord;
use App\Models\User;
use Livewire\Livewire;
use Tests\TestCase;

class PaymentRejectionReasonTest extends TestCase
{
    public function test_admin_must_save_a_reason_when_rejecting_a_payment(): void
    {
        $admin = (new User)->where('role', 'admin')->where('is_active', true)->first();
        $this->assertNotNull($admin);

        $payments = (new AcademicRecord)->setTable('pembayaran');
        $paymentId = ((int) $payments->max('id_pembayaran')) + 1;
        $payments->create([
            'id_pembayaran' => $paymentId,
            'id_tagihan' => 999999999,
            'tgl_bayar' => now()->toDateTimeString(),
            'jumlah_bayar' => 1000,
            'metode_bayar' => 'Transfer',
            'status_verifikasi' => 'pending',
        ]);

        try {
            Livewire::actingAs($admin)
                ->test(AdminPaymentReviewPage::class)
                ->call('reject', $paymentId)
                ->assertHasErrors(["rejectionReasons.{$paymentId}" => 'required'])
                ->set("rejectionReasons.{$paymentId}", 'Bukti pembayaran tidak terbaca.')
                ->call('reject', $paymentId)
                ->assertHasNoErrors()
                ->assertSee('Bukti pembayaran tidak terbaca.');

            $payment = $payments->where('id_pembayaran', $paymentId)->first();
            $this->assertSame('ditolak', $payment->status_verifikasi);
            $this->assertSame('Bukti pembayaran tidak terbaca.', $payment->catatan_verifikasi);
        } finally {
            $payments->where('id_pembayaran', $paymentId)->delete();
        }
    }

    public function test_student_payment_history_shows_the_rejection_reason(): void
    {
        $student = (new AcademicRecord)->setTable('mahasiswa')->first();
        $this->assertNotNull($student);
        $studentUser = (new User)->where('id_user', $student->id_user)->first();
        $this->assertNotNull($studentUser);

        $invoice = (new AcademicRecord)
            ->setTable('tagihan_kuliah')
            ->where('id_mahasiswa', $student->id_mahasiswa)
            ->first();
        $this->assertNotNull($invoice);

        $payments = (new AcademicRecord)->setTable('pembayaran');
        $paymentId = ((int) $payments->max('id_pembayaran')) + 1;
        $reason = 'Bukti pembayaran tidak memuat nomor invoice.';
        $payments->create([
            'id_pembayaran' => $paymentId,
            'id_tagihan' => $invoice->id_tagihan,
            'tgl_bayar' => now()->toDateTimeString(),
            'jumlah_bayar' => 1000,
            'metode_bayar' => 'Transfer',
            'status_verifikasi' => 'ditolak',
            'catatan_verifikasi' => $reason,
        ]);

        try {
            Livewire::actingAs($studentUser)
                ->test(StudentPaymentPage::class)
                ->assertSee($reason);
        } finally {
            $payments->where('id_pembayaran', $paymentId)->delete();
        }
    }
}
