<?php

namespace App\Http\Controllers\Api;

use App\Models\AcademicRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentLeaveRequestController extends AcademicRecordApiController
{
    public function index(Request $request): JsonResponse
    {
        $student = $this->studentFor($request, 'Pengajuan cuti hanya tersedia untuk mahasiswa.');
        $activeYear = $this->collection('tahun_akademik')->where('is_aktif', true)->first();
        $requests = $this->collection('pengajuan_cuti')
            ->where('id_mahasiswa', $student->id_mahasiswa)
            ->orderByDesc('id_cuti')
            ->get();
        $yearIds = $requests->pluck('id_tahun_akademik')->filter()->unique()->all();
        $years = $yearIds
            ? $this->collection('tahun_akademik')->whereIn('id_tahun_akademik', $yearIds)->get()->keyBy('id_tahun_akademik')
            : collect();

        $hasPendingOrApproved = $activeYear
            ? $requests->contains(fn (AcademicRecord $item) => (int) $item->id_tahun_akademik === (int) $activeYear->id_tahun_akademik
                && in_array($item->status_persetujuan, ['pending', 'disetujui'], true))
            : false;

        return response()->json([
            'student_status' => $student->status_mahasiswa,
            'active_year' => $activeYear,
            'can_submit' => $student->status_mahasiswa === 'aktif' && $activeYear !== null && ! $hasPendingOrApproved,
            'requests' => $requests->map(function (AcademicRecord $item) use ($years) {
                $year = $years->get($item->id_tahun_akademik);

                return [
                    ...$item->toArray(),
                    'academic_year' => $year ? trim("{$year->nama_tahun} {$year->semester}") : null,
                ];
            })->values(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'alasan_cuti' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        $student = $this->studentFor($request, 'Pengajuan cuti hanya tersedia untuk mahasiswa.');
        abort_unless($student->status_mahasiswa === 'aktif', 409, 'Pengajuan cuti hanya tersedia untuk mahasiswa berstatus aktif.');

        $activeYear = $this->collection('tahun_akademik')->where('is_aktif', true)->first();
        abort_unless($activeYear, 409, 'Tahun akademik aktif belum tersedia.');

        $existing = $this->collection('pengajuan_cuti')
            ->where('id_mahasiswa', $student->id_mahasiswa)
            ->where('id_tahun_akademik', $activeYear->id_tahun_akademik)
            ->whereIn('status_persetujuan', ['pending', 'disetujui'])
            ->exists();
        abort_if($existing, 409, 'Anda sudah memiliki pengajuan cuti pada tahun akademik aktif ini.');

        $collection = $this->collection('pengajuan_cuti');
        $nextId = ((int) $collection->max('id_cuti')) + 1;
        $record = $collection->create([
            'id_cuti' => $nextId,
            'id_mahasiswa' => $student->id_mahasiswa,
            'id_tahun_akademik' => $activeYear->id_tahun_akademik,
            'tgl_pengajuan' => now()->toDateString(),
            'alasan_cuti' => trim($validated['alasan_cuti']),
            'dokumen_pendukung' => null,
            'status_persetujuan' => 'pending',
            'catatan_approval' => null,
        ]);

        return response()->json([
            'message' => 'Pengajuan cuti berhasil dikirim dan menunggu verifikasi admin.',
            'leave_request' => $record,
        ], 201);
    }
}
