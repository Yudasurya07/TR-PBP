<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends AcademicRecordApiController
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->attributes->get('academic_user');
        $items = match ($user->role) {
            'mahasiswa' => $this->studentNotifications((int) $user->id_user),
            'dosen' => $this->lecturerNotifications((int) $user->id_user),
            'admin' => $this->adminNotifications(),
            default => [],
        };

        return response()->json([
            'unread_count' => count($items),
            'items' => $items,
        ]);
    }

    private function studentNotifications(int $userId): array
    {
        $student = $this->collection('mahasiswa')->where('id_user', $userId)->first();
        if (! $student) {
            return [];
        }

        $items = [];
        $krs = $this->collection('krs')->where('id_mahasiswa', $student->id_mahasiswa)->orderByDesc('id_krs')->first();
        if ($krs) {
            $items[] = [
                'id' => "krs-{$krs->id_krs}",
                'title' => match ($krs->status_persetujuan) {
                    'disetujui' => 'KRS semester ini disetujui',
                    'ditolak' => 'KRS perlu diperbaiki',
                    default => 'KRS menunggu persetujuan dosen wali',
                },
                'detail' => $krs->catatan_dosen_wali ?: "Total {$krs->total_sks} SKS diajukan.",
                'tone' => $krs->status_persetujuan === 'disetujui' ? 'success' : ($krs->status_persetujuan === 'ditolak' ? 'danger' : 'warning'),
                'target' => ['type' => 'page', 'value' => 'courses'],
            ];

            $latestKprs = $this->collection('perubahan_krs')->where('id_krs', $krs->id_krs)->orderByDesc('id_kprs')->first();
            if ($latestKprs) {
                $items[] = [
                    'id' => "kprs-{$latestKprs->id_kprs}",
                    'title' => 'Status perubahan KRS (KPRS)',
                    'detail' => "Permintaan {$latestKprs->jenis_perubahan} kelas berstatus {$latestKprs->status_persetujuan}.",
                    'tone' => $latestKprs->status_persetujuan === 'disetujui' ? 'success' : ($latestKprs->status_persetujuan === 'ditolak' ? 'danger' : 'warning'),
                    'target' => ['type' => 'page', 'value' => 'courses'],
                ];
            }
        }

        $invoice = $this->collection('tagihan_kuliah')->where('id_mahasiswa', $student->id_mahasiswa)->orderByDesc('id_tagihan')->first();
        if ($invoice && $invoice->status_bayar !== 'lunas') {
            $items[] = [
                'id' => "invoice-{$invoice->id_tagihan}",
                'title' => 'Tagihan kuliah aktif',
                'detail' => "{$invoice->no_invoice} · batas pembayaran {$invoice->batas_pembayaran}",
                'tone' => 'warning',
                'target' => ['type' => 'page', 'value' => 'billing'],
            ];
        }

        $leave = $this->collection('pengajuan_cuti')->where('id_mahasiswa', $student->id_mahasiswa)->orderByDesc('id_cuti')->first();
        if ($leave) {
            $items[] = [
                'id' => "leave-{$leave->id_cuti}",
                'title' => 'Pengajuan cuti kuliah',
                'detail' => "Status: {$leave->status_persetujuan}".($leave->catatan_approval ? " · {$leave->catatan_approval}" : ''),
                'tone' => $leave->status_persetujuan === 'disetujui' ? 'success' : ($leave->status_persetujuan === 'ditolak' ? 'danger' : 'info'),
                'target' => ['type' => 'page', 'value' => 'leave'],
            ];
        }

        $project = $this->collection('tugas_akhir')->where('id_mahasiswa', $student->id_mahasiswa)->orderByDesc('id_tugas_akhir')->first();
        if ($project) {
            $defense = $this->collection('sidang_yudisium')->where('id_tugas_akhir', $project->id_tugas_akhir)->orderByDesc('id_sidang')->first();
            if ($defense) {
                $items[] = [
                    'id' => "defense-{$defense->id_sidang}",
                    'title' => 'Jadwal sidang tugas akhir tersedia',
                    'detail' => "Tanggal sidang {$defense->tgl_sidang}".($defense->status_kelulusan ? " · {$defense->status_kelulusan}" : ''),
                    'tone' => 'info',
                    'target' => ['type' => 'page', 'value' => 'final-project'],
                ];
            }
        }

        $attendance = $this->collection('presensi')->where('id_mahasiswa', $student->id_mahasiswa)->get();
        if ($attendance->isNotEmpty()) {
            $rate = round($attendance->where('status_kehadiran', 'Hadir')->count() / $attendance->count() * 100);
            if ($rate < 75) {
                $items[] = [
                    'id' => 'attendance-low',
                    'title' => "Persentase kehadiran {$rate}%",
                    'detail' => 'Kehadiran di bawah 75%. Periksa rekap presensi kuliah Anda.',
                    'tone' => 'danger',
                    'target' => ['type' => 'page', 'value' => 'attendance'],
                ];
            }
        }

        return $items;
    }

    private function lecturerNotifications(int $userId): array
    {
        $lecturer = $this->collection('dosen')->where('id_user', $userId)->first();
        if (! $lecturer) {
            return [];
        }

        $items = [];
        $adviseeIds = $this->collection('mahasiswa')->where('id_dosen_wali', $lecturer->id_dosen)->pluck('id_mahasiswa')->all();
        if ($adviseeIds) {
            $pendingKrs = $this->collection('krs')->whereIn('id_mahasiswa', $adviseeIds)->where('status_persetujuan', 'pending')->count();
            if ($pendingKrs > 0) {
                $items[] = [
                    'id' => 'lecturer-krs-pending',
                    'title' => "{$pendingKrs} pengajuan KRS menunggu",
                    'detail' => 'Mahasiswa bimbingan akademik menunggu persetujuan KRS.',
                    'tone' => 'warning',
                    'target' => ['type' => 'section', 'value' => 'krs'],
                ];
            }

            $adviseeKrsIds = $this->collection('krs')->whereIn('id_mahasiswa', $adviseeIds)->pluck('id_krs')->all();
            $pendingKprs = $adviseeKrsIds
                ? $this->collection('perubahan_krs')->whereIn('id_krs', $adviseeKrsIds)->where('status_persetujuan', 'pending')->count()
                : 0;
            if ($pendingKprs > 0) {
                $items[] = [
                    'id' => 'lecturer-kprs-pending',
                    'title' => "{$pendingKprs} pengajuan perubahan KRS",
                    'detail' => 'Permintaan tambah/drop mata kuliah menunggu verifikasi Anda.',
                    'tone' => 'warning',
                    'target' => ['type' => 'section', 'value' => 'krs'],
                ];
            }
        }

        $thesisPending = $this->collection('tugas_akhir')
            ->where(function ($query) use ($lecturer) {
                $query->where('id_dosen_pembimbing_1', $lecturer->id_dosen)
                    ->orWhere('id_dosen_pembimbing_2', $lecturer->id_dosen);
            })
            ->whereIn('status_ta', ['pengajuan', 'siap_sidang'])
            ->count();
        if ($thesisPending > 0) {
            $items[] = [
                'id' => 'lecturer-thesis',
                'title' => "{$thesisPending} bimbingan TA perlu tindak lanjut",
                'detail' => 'Periksa pengajuan judul atau nilai sidang mahasiswa bimbingan.',
                'tone' => 'info',
                'target' => ['type' => 'section', 'value' => 'thesis'],
            ];
        }

        return $items;
    }

    private function adminNotifications(): array
    {
        $items = [];
        $pendingLeave = $this->collection('pengajuan_cuti')->where('status_persetujuan', 'pending')->count();
        if ($pendingLeave > 0) {
            $items[] = [
                'id' => 'admin-leave-pending',
                'title' => "{$pendingLeave} pengajuan cuti menunggu",
                'detail' => 'Perlu verifikasi administrator akademik.',
                'tone' => 'warning',
                'target' => ['type' => 'section', 'value' => 'leave'],
            ];
        }

        $pendingPayments = $this->collection('pembayaran')->where('status_verifikasi', 'pending')->count();
        if ($pendingPayments > 0) {
            $items[] = [
                'id' => 'admin-payments-pending',
                'title' => "{$pendingPayments} pembayaran menunggu verifikasi",
                'detail' => 'Periksa bukti transfer mahasiswa di halaman pembayaran.',
                'tone' => 'warning',
                'target' => ['type' => 'href', 'value' => '/admin/pembayaran'],
            ];
        }

        $readyForDefense = $this->collection('tugas_akhir')->where('status_ta', 'siap_sidang')->pluck('id_tugas_akhir')->all();
        if ($readyForDefense) {
            $scheduledIds = $this->collection('sidang_yudisium')->whereIn('id_tugas_akhir', $readyForDefense)->pluck('id_tugas_akhir')->all();
            $unscheduledCount = count(array_diff($readyForDefense, $scheduledIds));
            if ($unscheduledCount > 0) {
                $items[] = [
                    'id' => 'admin-defense-unscheduled',
                    'title' => "{$unscheduledCount} TA siap dijadwalkan sidang",
                    'detail' => 'Atur tanggal dan ruangan di menu Data akademik → Sidang & Yudisium.',
                    'tone' => 'info',
                    'target' => ['type' => 'section', 'value' => 'academic'],
                ];
            }
        }

        return $items;
    }
}
