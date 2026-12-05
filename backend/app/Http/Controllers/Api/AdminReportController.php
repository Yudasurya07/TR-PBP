<?php

namespace App\Http\Controllers\Api;

use App\Models\AcademicRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminReportController extends AcademicRecordApiController
{
    public function filters(): array
    {
        return [
            'years' => $this->collection('tahun_akademik')
                ->orderByDesc('id_tahun_akademik')
                ->get(['id_tahun_akademik', 'nama_tahun', 'semester']),
        ];
    }

    public function export(Request $request, string $report): StreamedResponse
    {
        abort_unless(in_array($report, ['accounts', 'krs', 'leave', 'invoices', 'payments'], true), 404);
        $validated = $request->validate([
            'year_id' => ['nullable', 'integer'],
            'role' => ['nullable', 'in:all,mahasiswa,dosen,admin'],
        ]);
        $role = $validated['role'] ?? 'all';
        abort_if($report !== 'accounts' && ! in_array($role, ['all', 'mahasiswa'], true), 422, 'Laporan akademik hanya tersedia untuk mahasiswa.');
        $yearId = isset($validated['year_id']) ? (int) $validated['year_id'] : null;
        $rows = $this->reportRows($report, $yearId, $role);
        $headers = array_shift($rows) ?? [];
        $filename = sprintf('laporan-%s-%s.csv', $report, now()->format('Ymd-His'));

        return response()->streamDownload(function () use ($headers, $rows) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, $headers);
            foreach ($rows as $row) {
                fputcsv($output, array_map($this->safeCsvCell(...), $row));
            }
            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function reportRows(string $report, ?int $yearId, string $role): array
    {
        return match ($report) {
            'accounts' => $this->accountRows($role),
            'krs' => $this->krsRows($yearId),
            'leave' => $this->leaveRows($yearId),
            'invoices' => $this->invoiceRows($yearId),
            'payments' => $this->paymentRows($yearId),
        };
    }

    private function accountRows(string $role): array
    {
        $users = $this->collection('users')->orderBy('id_user')->get();
        $userIds = $users->pluck('id_user')->all();
        $profiles = collect();
        foreach (['mahasiswa' => 'mahasiswa', 'dosen' => 'dosen', 'admin' => 'admin'] as $profileTable => $userRole) {
            $profiles = $profiles->merge($this->collection($profileTable)
                ->whereIn('id_user', $userIds)
                ->get()
                ->mapWithKeys(fn (AcademicRecord $profile) => [(string) $profile->id_user => $profile]));
        }
        $programIds = $profiles->pluck('id_prodi')->filter()->unique()->all();
        $programs = $this->collection('prodi')->whereIn('id_prodi', $programIds)->get()->keyBy('id_prodi');
        $rows = [['Peran', 'Username', 'Email', 'Nama lengkap', 'Status akun', 'NIM/NIDN/NIP', 'Program studi', 'Angkatan']];
        foreach ($users as $user) {
            if ($role !== 'all' && $user->role !== $role) {
                continue;
            }
            $profile = $profiles->get((string) $user->id_user);
            $program = $profile?->id_prodi ? $programs->get($profile->id_prodi)?->nama_prodi : null;
            $rows[] = [
                $user->role,
                $user->username,
                $user->email,
                $profile?->nama_lengkap,
                $user->is_active ? 'Aktif' : 'Tidak aktif',
                $profile?->nim ?? $profile?->nidn ?? $profile?->nip_admin ?? $profile?->nip,
                $program,
                $profile?->angkatan,
            ];
        }

        return $rows;
    }

    private function krsRows(?int $yearId): array
    {
        $krs = $this->collection('krs');
        if ($yearId) {
            $krs->where('id_tahun_akademik', $yearId);
        }
        $registrations = $krs->orderByDesc('id_krs')->get();
        $students = $this->recordsByIds('mahasiswa', 'id_mahasiswa', $registrations->pluck('id_mahasiswa')->unique()->all());
        $years = $this->recordsByIds('tahun_akademik', 'id_tahun_akademik', $registrations->pluck('id_tahun_akademik')->unique()->all());
        $details = $this->recordsByIds('krs_detail', 'id_krs', $registrations->pluck('id_krs')->all());
        $classes = $this->recordsByIds('kelas_perkuliahan', 'id_kelas', $details->pluck('id_kelas')->unique()->all());
        $courses = $this->recordsByIds('mata_kuliah', 'id_matkul', $classes->pluck('id_matkul')->unique()->all());
        $rows = [['ID KRS', 'Tahun akademik', 'NIM', 'Nama mahasiswa', 'Kode mata kuliah', 'Mata kuliah', 'Kelas', 'SKS', 'Status', 'Tanggal pengajuan', 'Catatan dosen wali']];
        foreach ($registrations as $registration) {
            $student = $students->get((string) $registration->id_mahasiswa);
            $year = $years->get((string) $registration->id_tahun_akademik);
            $items = $details->where('id_krs', $registration->id_krs);
            if ($items->isEmpty()) {
                $rows[] = [$registration->id_krs, $this->yearLabel($year), $student?->nim, $student?->nama_lengkap, null, null, null, null, $registration->status_persetujuan, $registration->tgl_pengajuan, $registration->catatan_dosen_wali];
            }
            foreach ($items as $detail) {
                $class = $classes->get((string) $detail->id_kelas);
                $course = $class ? $courses->get((string) $class->id_matkul) : null;
                $rows[] = [$registration->id_krs, $this->yearLabel($year), $student?->nim, $student?->nama_lengkap, $course?->kode_matkul, $course?->nama_matkul, $class?->nama_kelas, $course?->sks, $registration->status_persetujuan, $registration->tgl_pengajuan, $registration->catatan_dosen_wali];
            }
        }

        return $rows;
    }

    private function leaveRows(?int $yearId): array
    {
        $query = $this->collection('pengajuan_cuti');
        if ($yearId) {
            $query->where('id_tahun_akademik', $yearId);
        }
        $requests = $query->orderByDesc('id_cuti')->get();
        $students = $this->recordsByIds('mahasiswa', 'id_mahasiswa', $requests->pluck('id_mahasiswa')->unique()->all());
        $years = $this->recordsByIds('tahun_akademik', 'id_tahun_akademik', $requests->pluck('id_tahun_akademik')->unique()->all());
        $rows = [['ID pengajuan', 'Tahun akademik', 'NIM', 'Nama mahasiswa', 'Tanggal pengajuan', 'Alasan', 'Status', 'Catatan admin']];
        foreach ($requests as $request) {
            $student = $students->get((string) $request->id_mahasiswa);
            $year = $years->get((string) $request->id_tahun_akademik);
            $rows[] = [$request->id_cuti, $this->yearLabel($year), $student?->nim, $student?->nama_lengkap, $request->tgl_pengajuan, $request->alasan_cuti, $request->status_persetujuan, $request->catatan_approval];
        }

        return $rows;
    }

    private function invoiceRows(?int $yearId): array
    {
        $query = $this->collection('tagihan_kuliah');
        if ($yearId) {
            $query->where('id_tahun_akademik', $yearId);
        }
        $invoices = $query->orderByDesc('id_tagihan')->get();
        $students = $this->recordsByIds('mahasiswa', 'id_mahasiswa', $invoices->pluck('id_mahasiswa')->unique()->all());
        $years = $this->recordsByIds('tahun_akademik', 'id_tahun_akademik', $invoices->pluck('id_tahun_akademik')->unique()->all());
        $rows = [['ID tagihan', 'No. invoice', 'Tahun akademik', 'NIM', 'Nama mahasiswa', 'Nominal', 'Batas pembayaran', 'Status']];
        foreach ($invoices as $invoice) {
            $student = $students->get((string) $invoice->id_mahasiswa);
            $year = $years->get((string) $invoice->id_tahun_akademik);
            $rows[] = [$invoice->id_tagihan, $invoice->no_invoice, $this->yearLabel($year), $student?->nim, $student?->nama_lengkap, $invoice->nominal_tagihan, $invoice->batas_pembayaran, $invoice->status_bayar];
        }

        return $rows;
    }

    private function paymentRows(?int $yearId): array
    {
        $payments = $this->collection('pembayaran')->orderByDesc('id_pembayaran')->get();
        $invoices = $this->recordsByIds('tagihan_kuliah', 'id_tagihan', $payments->pluck('id_tagihan')->unique()->all());
        if ($yearId) {
            $invoices = $invoices->filter(fn (AcademicRecord $invoice) => (int) $invoice->id_tahun_akademik === $yearId);
        }
        $invoiceIds = $invoices->pluck('id_tagihan')->all();
        $payments = $payments->whereIn('id_tagihan', $invoiceIds);
        $students = $this->recordsByIds('mahasiswa', 'id_mahasiswa', $invoices->pluck('id_mahasiswa')->unique()->all());
        $years = $this->recordsByIds('tahun_akademik', 'id_tahun_akademik', $invoices->pluck('id_tahun_akademik')->unique()->all());
        $invoicesById = $invoices->keyBy(fn (AcademicRecord $invoice) => (string) $invoice->id_tagihan);
        $rows = [['ID pembayaran', 'ID tagihan', 'No. invoice', 'Tahun akademik', 'NIM', 'Nama mahasiswa', 'Jumlah bayar', 'Metode', 'Tanggal bayar', 'Status verifikasi', 'Catatan verifikasi']];
        foreach ($payments as $payment) {
            $invoice = $invoicesById->get((string) $payment->id_tagihan);
            $student = $invoice ? $students->get((string) $invoice->id_mahasiswa) : null;
            $year = $invoice ? $years->get((string) $invoice->id_tahun_akademik) : null;
            $rows[] = [$payment->id_pembayaran, $invoice?->id_tagihan, $invoice?->no_invoice, $this->yearLabel($year), $student?->nim, $student?->nama_lengkap, $payment->jumlah_bayar, $payment->metode_bayar, $payment->tgl_bayar, $payment->status_verifikasi, $payment->catatan_verifikasi];
        }

        return $rows;
    }

    private function recordsByIds(string $table, string $field, array $ids): Collection
    {
        return $ids === []
            ? collect()
            : $this->collection($table)->whereIn($field, $ids)->get()->keyBy(fn (AcademicRecord $record) => (string) $record->getAttribute($field));
    }

    private function yearLabel(?AcademicRecord $year): ?string
    {
        return $year ? trim("{$year->nama_tahun} {$year->semester}") : null;
    }

    private function safeCsvCell(mixed $value): mixed
    {
        if (! is_string($value) || $value === '') {
            return $value;
        }

        return preg_match('/^[\s]*[=+\-@]/u', $value) ? "'".$value : $value;
    }
}
