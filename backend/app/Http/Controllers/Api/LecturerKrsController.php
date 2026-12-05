<?php

namespace App\Http\Controllers\Api;

use App\Models\AcademicRecord;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LecturerKrsController extends AcademicRecordApiController
{
    public function pending(Request $request): JsonResponse
    {
        $lecturer = $this->lecturerFor($request);
        $students = $this->collection('mahasiswa')
            ->where('id_dosen_wali', $lecturer->id_dosen)
            ->get()
            ->keyBy('id_mahasiswa');
        $studentIds = $students->keys()->all();

        if ($studentIds === []) {
            return response()->json(['requests' => []]);
        }

        $requests = $this->collection('krs')
            ->whereIn('id_mahasiswa', $studentIds)
            ->where('status_persetujuan', 'pending')
            ->orderByDesc('id_krs')
            ->limit(100)
            ->get();

        $rows = $requests->map(function (AcademicRecord $krs) use ($students) {
            $student = $students->get($krs->id_mahasiswa);
            $details = $this->collection('krs_detail')->where('id_krs', $krs->id_krs)->get();
            $classes = $this->collection('kelas_perkuliahan')
                ->whereIn('id_kelas', $details->pluck('id_kelas')->all())
                ->get()
                ->keyBy('id_kelas');
            $courses = $this->collection('mata_kuliah')
                ->whereIn('id_matkul', $classes->pluck('id_matkul')->all())
                ->get()
                ->keyBy('id_matkul');

            return [
                'id_krs' => $krs->id_krs,
                'tgl_pengajuan' => $krs->tgl_pengajuan,
                'total_sks' => $krs->total_sks,
                'student' => [
                    'nim' => $student?->nim,
                    'nama_lengkap' => $student?->nama_lengkap,
                ],
                'classes' => $details->map(function (AcademicRecord $detail) use ($classes, $courses) {
                    $class = $classes->get($detail->id_kelas);
                    $course = $class ? $courses->get($class->id_matkul) : null;

                    return $class && $course ? [
                        'kode_matkul' => $course->kode_matkul,
                        'nama_matkul' => $course->nama_matkul,
                        'sks' => (int) $course->sks,
                        'nama_kelas' => $class->nama_kelas,
                        'hari' => $class->hari,
                        'jam_mulai' => $class->jam_mulai,
                        'jam_selesai' => $class->jam_selesai,
                    ] : null;
                })->filter()->values(),
            ];
        })->values();

        return response()->json(['requests' => $rows]);
    }

    public function review(Request $request, int $krsId): JsonResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:disetujui,ditolak'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);
        $lecturer = $this->lecturerFor($request);
        $krs = $this->collection('krs')->where('id_krs', $krsId)->first();
        abort_unless($krs, 404, 'Pengajuan KRS tidak ditemukan.');

        $student = $this->collection('mahasiswa')
            ->where('id_mahasiswa', $krs->id_mahasiswa)
            ->where('id_dosen_wali', $lecturer->id_dosen)
            ->first();
        abort_unless($student, 403, 'Pengajuan ini bukan mahasiswa bimbingan Anda.');
        abort_unless($krs->status_persetujuan === 'pending', 409, 'Pengajuan KRS sudah diproses.');
        $before = [
            'status_persetujuan' => $krs->status_persetujuan,
            'catatan_dosen_wali' => $krs->catatan_dosen_wali,
            'tgl_persetujuan' => $krs->tgl_persetujuan,
        ];

        $comment = trim((string) ($validated['comment'] ?? ''));
        if ($comment === '') {
            $comment = $validated['decision'] === 'disetujui'
                ? 'KRS disetujui dosen wali.'
                : 'KRS ditolak dosen wali.';
        }

        $krs->status_persetujuan = $validated['decision'];
        $krs->catatan_dosen_wali = $comment;
        $krs->tgl_persetujuan = now()->toDateTimeString();
        $krs->save();
        app(AuditLogger::class)->record($request, 'reviewed', 'krs', $krsId, $before, [
            'status_persetujuan' => $krs->status_persetujuan,
            'catatan_dosen_wali' => $krs->catatan_dosen_wali,
            'tgl_persetujuan' => $krs->tgl_persetujuan,
        ]);

        return response()->json([
            'message' => $validated['decision'] === 'disetujui'
                ? 'Pengajuan KRS berhasil disetujui.'
                : 'Pengajuan KRS berhasil ditolak.',
            'krs' => $krs,
        ]);
    }
}
