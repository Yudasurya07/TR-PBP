<?php

namespace Tests\Feature;

use App\Livewire\Payments\AdminPaymentReviewPage;
use App\Livewire\Payments\StudentPaymentPage;
use App\Models\AcademicRecord;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class ThreeRoleWorkflowTest extends TestCase
{
    public function test_admin_student_and_adviser_complete_krs_and_payment_workflow(): void
    {
        $admin = (new User)->where('role', 'admin')->where('is_active', true)->first();
        $lecturerUser = (new User)->where('role', 'dosen')->where('is_active', true)->first();
        $lecturer = $lecturerUser
            ? (new AcademicRecord)->setTable('dosen')->where('id_user', $lecturerUser->id_user)->first()
            : null;
        $program = (new AcademicRecord)->setTable('prodi')->first();
        $this->assertNotNull($admin);
        $this->assertNotNull($lecturerUser);
        $this->assertNotNull($lecturer);
        $this->assertNotNull($program);

        $users = new User;
        $years = (new AcademicRecord)->setTable('tahun_akademik');
        $courses = (new AcademicRecord)->setTable('mata_kuliah');
        $classes = (new AcademicRecord)->setTable('kelas_perkuliahan');
        $registrations = (new AcademicRecord)->setTable('krs');
        $details = (new AcademicRecord)->setTable('krs_detail');
        $invoices = (new AcademicRecord)->setTable('tagihan_kuliah');
        $payments = (new AcademicRecord)->setTable('pembayaran');
        $audit = (new AcademicRecord)->setTable('audit_log');
        $previousActiveYearIds = $years->where('is_aktif', true)->pluck('id_tahun_akademik')->all();
        $yearId = ((int) $years->max('id_tahun_akademik')) + 1;
        $courseId = ((int) $courses->max('id_matkul')) + 1;
        $classId = ((int) $classes->max('id_kelas')) + 1;
        $invoiceId = ((int) $invoices->max('id_tagihan')) + 1;
        $paymentId = ((int) $payments->max('id_pembayaran')) + 1;
        $username = 'workflow-'.Str::lower(Str::random(8));
        $password = 'WorkflowPassword123!';
        $userId = null;

        try {
            $years->where('is_aktif', true)->update(['is_aktif' => false]);
            $years->create([
                'id_tahun_akademik' => $yearId,
                'kode_tahun' => 'TEST-'.$yearId,
                'nama_tahun' => '2026/2027',
                'semester' => 'Ganjil',
                'tgl_mulai_krs' => now()->subDay()->toDateString(),
                'tgl_selesai_krs' => now()->addMonth()->toDateString(),
                'is_aktif' => true,
            ]);
            $courses->create([
                'id_matkul' => $courseId,
                'kode_matkul' => 'WF-'.Str::upper(Str::random(5)),
                'nama_matkul' => 'Mata Kuliah Alur Uji',
                'sks' => 3,
                'semester_paket' => 1,
                'jenis' => 'Wajib',
            ]);
            $classes->create([
                'id_kelas' => $classId,
                'id_matkul' => $courseId,
                'id_dosen' => $lecturer->id_dosen,
                'id_tahun_akademik' => $yearId,
                'id_ruangan' => 1,
                'nama_kelas' => 'WF',
                'hari' => 'Senin',
                'jam_mulai' => '08:00',
                'jam_selesai' => '10:00',
                'kuota' => 20,
            ]);

            $adminToken = $this->tokenFor((int) $admin->id_user);
            $this->withToken($adminToken)
                ->postJson('/api/admin/accounts', [
                    'role' => 'mahasiswa',
                    'username' => $username,
                    'email' => $username.'@example.invalid',
                    'password' => $password,
                    'nama_lengkap' => 'Mahasiswa Alur Tiga Role',
                    'id_prodi' => $program->id_prodi,
                    'id_dosen_wali' => $lecturer->id_dosen,
                    'angkatan' => 2026,
                ])
                ->assertCreated();

            $studentUser = (new User)->where('username', $username)->first();
            $this->assertNotNull($studentUser);
            $userId = (int) $studentUser->id_user;
            $studentLogin = $this->postJson('/api/login', [
                'identifier' => $username,
                'password' => $password,
            ])->assertOk();
            $studentToken = $studentLogin->json('token');

            $krsSubmission = $this->withToken($studentToken)
                ->postJson('/api/krs', ['class_ids' => [$classId]]);
            $krsSubmission->assertCreated();
            $this->withToken($adminToken)
                ->postJson('/api/krs', ['class_ids' => [$classId]])
                ->assertForbidden();
            $krs = $registrations->where('id_mahasiswa', (new AcademicRecord)->setTable('mahasiswa')->where('id_user', $userId)->first()->id_mahasiswa)
                ->where('id_tahun_akademik', $yearId)
                ->first();
            $this->assertNotNull($krs);
            $lecturerToken = $this->tokenFor((int) $lecturerUser->id_user);
            $this->withToken($lecturerToken)
                ->postJson("/api/krs/{$krs->id_krs}/review", ['decision' => 'disetujui'])
                ->assertOk()
                ->assertJsonPath('krs.status_persetujuan', 'disetujui');

            $student = (new AcademicRecord)->setTable('mahasiswa')->where('id_user', $userId)->first();
            $invoices->create([
                'id_tagihan' => $invoiceId,
                'id_mahasiswa' => $student->id_mahasiswa,
                'id_tahun_akademik' => $yearId,
                'no_invoice' => 'INV-WF-'.$invoiceId,
                'nominal_tagihan' => 1000,
                'batas_pembayaran' => now()->addMonth()->toDateString(),
                'status_bayar' => 'belum_lunas',
            ]);
            Livewire::actingAs($studentUser)
                ->test(StudentPaymentPage::class)
                ->set('selectedInvoiceId', (string) $invoiceId)
                ->set('amount', '1000')
                ->set('method', 'Tunai')
                ->call('submit')
                ->assertHasNoErrors();

            $payment = $payments->where('id_tagihan', $invoiceId)->first();
            $this->assertNotNull($payment);
            $this->withToken($studentToken)->getJson('/api/admin/dashboard')->assertForbidden();
            Livewire::actingAs($admin)
                ->test(AdminPaymentReviewPage::class)
                ->call('verify', $paymentId)
                ->assertHasNoErrors();
            $this->assertSame('valid', $payments->where('id_pembayaran', $paymentId)->first()->status_verifikasi);
            $this->assertSame('lunas', $invoices->where('id_tagihan', $invoiceId)->first()->status_bayar);
        } finally {
            $krsIds = $registrations->where('id_tahun_akademik', $yearId)->pluck('id_krs')->all();
            $audit->where('entity', 'users')->where('entity_id', (string) $userId)->delete();
            $audit->where('entity', 'pembayaran')->where('entity_id', (string) $paymentId)->delete();
            $audit->where('entity', 'tagihan_kuliah')->where('entity_id', (string) $invoiceId)->delete();
            $audit->where('entity', 'krs')->whereIn('entity_id', array_map('strval', $krsIds))->delete();
            if ($krsIds !== []) {
                $details->whereIn('id_krs', $krsIds)->delete();
            }
            if ($userId !== null) {
                $student = (new AcademicRecord)->setTable('mahasiswa')->where('id_user', $userId)->first();
                if ($student) {
                    $registrations->where('id_mahasiswa', $student->id_mahasiswa)->where('id_tahun_akademik', $yearId)->delete();
                    (new AcademicRecord)->setTable('mahasiswa')->where('id_user', $userId)->delete();
                }
                $users->where('id_user', $userId)->delete();
            }
            $registrations->where('id_tahun_akademik', $yearId)->delete();
            $payments->where('id_pembayaran', $paymentId)->delete();
            $invoices->where('id_tagihan', $invoiceId)->delete();
            $classes->where('id_kelas', $classId)->delete();
            $courses->where('id_matkul', $courseId)->delete();
            $years->where('id_tahun_akademik', $yearId)->delete();
            foreach ($previousActiveYearIds as $activeYearId) {
                $years->where('id_tahun_akademik', $activeYearId)->update(['is_aktif' => true]);
            }
        }
    }

    private function tokenFor(int $userId): string
    {
        return Crypt::encryptString(json_encode([
            'id_user' => $userId,
            'expires_at' => now()->addHour()->timestamp,
        ], JSON_THROW_ON_ERROR));
    }
}
