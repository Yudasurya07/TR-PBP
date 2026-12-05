<?php

namespace App\Http\Controllers\Api;

use App\Models\AcademicRecord;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminLeaveRequestController extends AcademicRecordApiController
{
    public function leaveRequests(): JsonResponse
    {
        $requests = $this->collection('pengajuan_cuti')
            ->where('status_persetujuan', 'pending')
            ->orderByDesc('id_cuti')
            ->limit(100)
            ->get();
        $students = $this->collection('mahasiswa')
            ->whereIn('id_mahasiswa', $requests->pluck('id_mahasiswa')->all())
            ->get()
            ->keyBy('id_mahasiswa');
        $years = $this->collection('tahun_akademik')
            ->whereIn('id_tahun_akademik', $requests->pluck('id_tahun_akademik')->all())
            ->get()
            ->keyBy('id_tahun_akademik');

        return response()->json(['requests' => $requests->map(function (AcademicRecord $request) use ($students, $years) {
            $student = $students->get($request->id_mahasiswa);
            $year = $years->get($request->id_tahun_akademik);

            return [
                ...$request->toArray(),
                'student' => $student ? [
                    'nim' => $student->nim,
                    'nama_lengkap' => $student->nama_lengkap,
                    'status_mahasiswa' => $student->status_mahasiswa,
                ] : null,
                'academic_year' => $year?->nama_tahun,
            ];
        })->values()]);
    }

    public function reviewLeaveRequest(Request $request, int $leaveId): JsonResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:disetujui,ditolak'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);
        $leave = $this->collection('pengajuan_cuti')->where('id_cuti', $leaveId)->firstOrFail();
        abort_unless($leave->status_persetujuan === 'pending', 409, 'Pengajuan cuti sudah diproses.');
        $student = $this->collection('mahasiswa')->where('id_mahasiswa', $leave->id_mahasiswa)->firstOrFail();
        $beforeLeave = ['status_persetujuan' => $leave->status_persetujuan, 'catatan_approval' => $leave->catatan_approval];
        $beforeStudent = ['status_mahasiswa' => $student->status_mahasiswa];
        if ($validated['decision'] === 'disetujui') {
            abort_unless($student->status_mahasiswa === 'aktif', 409, 'Cuti hanya dapat disetujui untuk mahasiswa aktif.');
        }

        $comment = trim((string) ($validated['comment'] ?? ''));
        $leave->status_persetujuan = $validated['decision'];
        $leave->catatan_approval = $comment !== ''
            ? $comment
            : ($validated['decision'] === 'disetujui' ? 'Pengajuan cuti disetujui.' : 'Pengajuan cuti ditolak.');
        $leave->save();
        app(AuditLogger::class)->record($request, 'reviewed', 'pengajuan_cuti', $leaveId, $beforeLeave, [
            'status_persetujuan' => $leave->status_persetujuan,
            'catatan_approval' => $leave->catatan_approval,
        ]);

        if ($validated['decision'] === 'disetujui') {
            $student->status_mahasiswa = 'cuti';
            $student->save();
            app(AuditLogger::class)->record($request, 'updated', 'mahasiswa', $student->id_mahasiswa, $beforeStudent, [
                'status_mahasiswa' => $student->status_mahasiswa,
            ]);
        }

        return response()->json([
            'message' => $validated['decision'] === 'disetujui'
                ? 'Pengajuan cuti disetujui.'
                : 'Pengajuan cuti ditolak.',
        ]);
    }
}
