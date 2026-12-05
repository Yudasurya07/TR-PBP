<?php

namespace App\Http\Controllers\Api;

use App\Models\AcademicRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LecturerAdvisingController extends AcademicRecordApiController
{
    public function index(Request $request): JsonResponse
    {
        $lecturer = $this->lecturerFor($request);
        $students = $this->collection('mahasiswa')
            ->where('id_dosen_wali', $lecturer->id_dosen)
            ->orderBy('nim')
            ->get();
        $studentIds = $students->pluck('id_mahasiswa')->all();

        if ($studentIds === []) {
            return response()->json(['students' => []]);
        }

        $latestKrsByStudent = $this->collection('krs')
            ->whereIn('id_mahasiswa', $studentIds)
            ->orderByDesc('id_krs')
            ->get()
            ->groupBy('id_mahasiswa')
            ->map(fn ($records) => $records->first());
        $krsIds = $latestKrsByStudent->pluck('id_krs')->all();
        $detailsByKrs = $krsIds
            ? $this->collection('krs_detail')->whereIn('id_krs', $krsIds)->get()->groupBy('id_krs')
            : collect();
        $detailIds = $detailsByKrs->flatten(1)->pluck('id_krs_detail')->all();
        $gradesByDetail = $detailIds
            ? $this->collection('nilai')->whereIn('id_krs_detail', $detailIds)->get()->keyBy('id_krs_detail')
            : collect();
        $attendanceByStudent = $this->collection('presensi')
            ->whereIn('id_mahasiswa', $studentIds)
            ->get()
            ->groupBy('id_mahasiswa');
        $leaveByStudent = $this->collection('pengajuan_cuti')
            ->whereIn('id_mahasiswa', $studentIds)
            ->orderByDesc('id_cuti')
            ->get()
            ->groupBy('id_mahasiswa')
            ->map(fn ($records) => $records->first());
        $invoicesByStudent = $this->collection('tagihan_kuliah')
            ->whereIn('id_mahasiswa', $studentIds)
            ->orderByDesc('id_tagihan')
            ->get()
            ->groupBy('id_mahasiswa')
            ->map(fn ($records) => $records->first());
        $consultationsByStudent = $this->collection('perwalian')
            ->whereIn('id_mahasiswa', $studentIds)
            ->orderByDesc('id_perwalian')
            ->get()
            ->groupBy('id_mahasiswa')
            ->map(fn ($records) => $records->first());
        $programIds = $students->pluck('id_prodi')->unique()->all();
        $programs = $this->collection('prodi')->whereIn('id_prodi', $programIds)->get()->keyBy('id_prodi');
        $yearIds = $latestKrsByStudent->pluck('id_tahun_akademik')->unique()->all();
        $years = $yearIds
            ? $this->collection('tahun_akademik')->whereIn('id_tahun_akademik', $yearIds)->get()->keyBy('id_tahun_akademik')
            : collect();

        return response()->json([
            'students' => $students->map(function (AcademicRecord $student) use (
                $latestKrsByStudent,
                $detailsByKrs,
                $gradesByDetail,
                $attendanceByStudent,
                $leaveByStudent,
                $invoicesByStudent,
                $consultationsByStudent,
                $programs,
                $years,
            ) {
                $studentId = $student->id_mahasiswa;
                $krs = $latestKrsByStudent->get($studentId);
                $details = $krs ? $detailsByKrs->get($krs->id_krs, collect()) : collect();
                $grades = $details->map(fn (AcademicRecord $detail) => $gradesByDetail->get($detail->id_krs_detail))
                    ->filter();
                $attendance = $attendanceByStudent->get($studentId, collect());
                $leave = $leaveByStudent->get($studentId);
                $invoice = $invoicesByStudent->get($studentId);
                $consultation = $consultationsByStudent->get($studentId);
                $program = $programs->get($student->id_prodi);
                $year = $krs ? $years->get($krs->id_tahun_akademik) : null;

                return [
                    'id_mahasiswa' => $studentId,
                    'nim' => $student->nim,
                    'nama_lengkap' => $student->nama_lengkap,
                    'angkatan' => $student->angkatan,
                    'status_mahasiswa' => $student->status_mahasiswa,
                    'program_study' => $program?->nama_prodi,
                    'krs' => $krs ? [
                        'status' => $krs->status_persetujuan,
                        'total_sks' => (int) $krs->total_sks,
                        'academic_year' => $year ? trim("{$year->nama_tahun} {$year->semester}") : null,
                    ] : null,
                    'grades' => [
                        'gpa' => $grades->isNotEmpty()
                            ? round($grades->sum(fn (AcademicRecord $grade) => (float) $grade->bobot_mutu) / $grades->count(), 2)
                            : null,
                        'count' => $grades->count(),
                    ],
                    'attendance' => [
                        'rate' => $attendance->isNotEmpty()
                            ? (int) round($attendance->where('status_kehadiran', 'Hadir')->count() / $attendance->count() * 100)
                            : 0,
                        'count' => $attendance->count(),
                    ],
                    'leave' => $leave ? [
                        'status' => $leave->status_persetujuan,
                        'tgl_pengajuan' => $leave->tgl_pengajuan,
                    ] : null,
                    'invoice' => $invoice ? [
                        'no_invoice' => $invoice->no_invoice,
                        'status' => $invoice->status_bayar,
                        'nominal_tagihan' => (int) $invoice->nominal_tagihan,
                    ] : null,
                    'latest_consultation' => $consultation ? [
                        'tanggal' => $consultation->tanggal,
                        'topik' => $consultation->topik,
                        'catatan' => $consultation->catatan,
                        'status_tindak_lanjut' => $consultation->status_tindak_lanjut,
                    ] : null,
                ];
            })->values(),
        ]);
    }

    public function store(Request $request, int $studentId): JsonResponse
    {
        $validated = $request->validate([
            'topik' => ['nullable', 'string', 'max:120'],
            'catatan' => ['required', 'string', 'max:2000'],
            'status_tindak_lanjut' => ['required', 'in:perlu_tindak_lanjut,selesai'],
        ]);
        $lecturer = $this->lecturerFor($request);
        $student = $this->collection('mahasiswa')
            ->where('id_mahasiswa', $studentId)
            ->where('id_dosen_wali', $lecturer->id_dosen)
            ->first();

        abort_unless($student, 404, 'Mahasiswa bukan mahasiswa perwalian Anda atau tidak ditemukan.');

        $consultations = $this->collection('perwalian');
        $consultation = $consultations->create([
            'id_perwalian' => ((int) $consultations->max('id_perwalian')) + 1,
            'id_mahasiswa' => $studentId,
            'id_dosen' => $lecturer->id_dosen,
            'tanggal' => now()->toDateTimeString(),
            'topik' => trim((string) ($validated['topik'] ?? '')) ?: null,
            'catatan' => trim($validated['catatan']),
            'status_tindak_lanjut' => $validated['status_tindak_lanjut'],
        ]);

        return response()->json([
            'message' => 'Catatan perwalian berhasil disimpan.',
            'consultation' => $consultation,
        ], 201);
    }
}
