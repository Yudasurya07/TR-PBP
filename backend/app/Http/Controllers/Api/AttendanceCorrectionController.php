<?php

namespace App\Http\Controllers\Api;

use App\Models\AcademicRecord;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceCorrectionController extends AcademicRecordApiController
{
    public function studentIndex(Request $request): JsonResponse
    {
        $student = $this->studentFor($request);
        $corrections = $this->collection('koreksi_presensi')
            ->where('id_mahasiswa', $student->id_mahasiswa)
            ->orderByDesc('id_koreksi_presensi')
            ->get();

        return response()->json(['corrections' => $corrections->values()]);
    }

    public function studentStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_presensi' => ['required', 'integer'],
            'status_diminta' => ['required', 'in:Hadir,Izin,Sakit,Alpa'],
            'alasan' => ['required', 'string', 'min:10', 'max:500'],
        ]);
        $student = $this->studentFor($request);
        $attendance = $this->collection('presensi')
            ->where('id_presensi', $validated['id_presensi'])
            ->where('id_mahasiswa', $student->id_mahasiswa)
            ->firstOrFail();
        abort_if(
            $attendance->status_kehadiran === $validated['status_diminta'],
            422,
            'Status presensi yang diminta sama dengan status saat ini.',
        );

        $meeting = $this->collection('pertemuan_kuliah')
            ->where('id_pertemuan', $attendance->id_pertemuan)
            ->firstOrFail();
        $class = $this->collection('kelas_perkuliahan')->where('id_kelas', $meeting->id_kelas)->firstOrFail();
        $approvedKrs = $this->collection('krs')
            ->where('id_mahasiswa', $student->id_mahasiswa)
            ->where('status_persetujuan', 'disetujui')
            ->get()
            ->keyBy('id_krs');
        $isEnrolled = $this->collection('krs_detail')
            ->where('id_kelas', $class->id_kelas)
            ->get()
            ->contains(fn (AcademicRecord $detail) => $approvedKrs->has($detail->id_krs));
        abort_unless($isEnrolled, 403, 'Presensi ini bukan milik kelas yang Anda ambil.');

        $corrections = $this->collection('koreksi_presensi');
        abort_if(
            $corrections->where('id_presensi', $attendance->id_presensi)
                ->where('status', 'pending')
                ->exists(),
            409,
            'Pengajuan koreksi untuk presensi ini masih menunggu dosen.',
        );

        $correction = $corrections->create([
            'id_koreksi_presensi' => ((int) $corrections->max('id_koreksi_presensi')) + 1,
            'id_presensi' => $attendance->id_presensi,
            'id_pertemuan' => $attendance->id_pertemuan,
            'id_mahasiswa' => $student->id_mahasiswa,
            'id_dosen' => $class->id_dosen,
            'status_awal' => $attendance->status_kehadiran,
            'status_diminta' => $validated['status_diminta'],
            'alasan' => trim($validated['alasan']),
            'status' => 'pending',
            'catatan_review' => null,
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ]);

        return response()->json([
            'message' => 'Pengajuan koreksi presensi berhasil dikirim.',
            'correction' => $correction,
        ], 201);
    }

    public function lecturerIndex(Request $request): JsonResponse
    {
        $lecturer = $this->lecturerFor($request);
        $corrections = $this->collection('koreksi_presensi')
            ->where('id_dosen', $lecturer->id_dosen)
            ->where('status', 'pending')
            ->orderBy('id_koreksi_presensi')
            ->get();

        if ($corrections->isEmpty()) {
            return response()->json(['corrections' => []]);
        }

        $students = $this->collection('mahasiswa')
            ->whereIn('id_mahasiswa', $corrections->pluck('id_mahasiswa')->unique()->all())
            ->get()
            ->keyBy('id_mahasiswa');
        $attendances = $this->collection('presensi')
            ->whereIn('id_presensi', $corrections->pluck('id_presensi')->unique()->all())
            ->get()
            ->keyBy('id_presensi');
        $meetings = $this->collection('pertemuan_kuliah')
            ->whereIn('id_pertemuan', $corrections->pluck('id_pertemuan')->unique()->all())
            ->get()
            ->keyBy('id_pertemuan');
        $classes = $this->collection('kelas_perkuliahan')
            ->whereIn('id_kelas', $meetings->pluck('id_kelas')->unique()->all())
            ->where('id_dosen', $lecturer->id_dosen)
            ->get()
            ->keyBy('id_kelas');
        $courses = $this->collection('mata_kuliah')
            ->whereIn('id_matkul', $classes->pluck('id_matkul')->unique()->all())
            ->get()
            ->keyBy('id_matkul');

        return response()->json([
            'corrections' => $corrections
                ->filter(function (AcademicRecord $correction) use ($meetings, $classes) {
                    $meeting = $meetings->get($correction->id_pertemuan);

                    return $meeting && $classes->has($meeting->id_kelas);
                })
                ->map(function (AcademicRecord $correction) use ($students, $attendances, $meetings, $classes, $courses) {
                    $meeting = $meetings->get($correction->id_pertemuan);
                    $class = $meeting ? $classes->get($meeting->id_kelas) : null;
                    $course = $class ? $courses->get($class->id_matkul) : null;

                    return [
                        ...$correction->toArray(),
                        'student' => $students->get($correction->id_mahasiswa),
                        'current_status' => $attendances->get($correction->id_presensi)?->status_kehadiran,
                        'pertemuan_ke' => $meeting?->pertemuan_ke,
                        'nama_kelas' => $class?->nama_kelas,
                        'nama_matkul' => $course?->nama_matkul,
                        'kode_matkul' => $course?->kode_matkul,
                    ];
                })
                ->values(),
        ]);
    }

    public function lecturerReview(Request $request, int $correctionId): JsonResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'comment' => ['nullable', 'string', 'max:500', 'required_if:decision,reject'],
        ]);
        $lecturer = $this->lecturerFor($request);
        $correction = $this->collection('koreksi_presensi')
            ->where('id_koreksi_presensi', $correctionId)
            ->where('id_dosen', $lecturer->id_dosen)
            ->where('status', 'pending')
            ->firstOrFail();
        $beforeCorrection = [
            'status' => $correction->status,
            'catatan_review' => $correction->catatan_review,
        ];
        $meeting = $this->collection('pertemuan_kuliah')
            ->where('id_pertemuan', $correction->id_pertemuan)
            ->firstOrFail();
        $this->collection('kelas_perkuliahan')
            ->where('id_kelas', $meeting->id_kelas)
            ->where('id_dosen', $lecturer->id_dosen)
            ->firstOrFail();

        if ($validated['decision'] === 'approve') {
            $attendance = $this->collection('presensi')
                ->where('id_presensi', $correction->id_presensi)
                ->where('id_mahasiswa', $correction->id_mahasiswa)
                ->firstOrFail();
            abort_if(
                $attendance->status_kehadiran !== $correction->status_awal,
                409,
                'Presensi telah berubah sejak pengajuan dibuat. Tinjau status terbaru sebelum memprosesnya.',
            );
            $beforeAttendance = [
                'status_kehadiran' => $attendance->status_kehadiran,
                'keterangan' => $attendance->keterangan,
            ];
            $attendance->status_kehadiran = $correction->status_diminta;
            $attendance->save();
            app(AuditLogger::class)->record($request, 'corrected', 'presensi', $attendance->id_presensi, $beforeAttendance, [
                'status_kehadiran' => $attendance->status_kehadiran,
                'keterangan' => $attendance->keterangan,
            ]);
        }

        $correction->status = $validated['decision'] === 'approve' ? 'disetujui' : 'ditolak';
        $correction->catatan_review = trim((string) ($validated['comment'] ?? '')) ?: null;
        $correction->id_dosen_pemeriksa = $lecturer->id_dosen;
        $correction->updated_at = now()->toDateTimeString();
        $correction->save();
        app(AuditLogger::class)->record($request, 'reviewed', 'koreksi_presensi', $correctionId, $beforeCorrection, [
            'status' => $correction->status,
            'catatan_review' => $correction->catatan_review,
            'id_dosen_pemeriksa' => $correction->id_dosen_pemeriksa,
        ]);

        return response()->json([
            'message' => $validated['decision'] === 'approve'
                ? 'Koreksi presensi disetujui dan status kehadiran diperbarui.'
                : 'Pengajuan koreksi presensi ditolak.',
            'correction' => $correction,
        ]);
    }
}
