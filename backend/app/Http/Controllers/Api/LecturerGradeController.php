<?php

namespace App\Http\Controllers\Api;

use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LecturerGradeController extends AcademicRecordApiController
{
    public function saveGrade(Request $request, int $detailId): JsonResponse
    {
        $validated = $request->validate([
            'nilai_tugas' => ['required', 'numeric', 'min:0', 'max:100'],
            'nilai_uts' => ['required', 'numeric', 'min:0', 'max:100'],
            'nilai_uas' => ['required', 'numeric', 'min:0', 'max:100'],
            'nilai_akhir' => ['required', 'numeric', 'min:0', 'max:100'],
            'nilai_huruf' => ['required', 'string', 'max:2'],
            'bobot_mutu' => ['required', 'numeric', 'min:0', 'max:4'],
            'is_terkunci' => ['required', 'boolean'],
        ]);
        $lecturer = $this->lecturerFor($request);
        $detail = $this->collection('krs_detail')->where('id_krs_detail', $detailId)->firstOrFail();
        $this->collection('kelas_perkuliahan')
            ->where('id_kelas', $detail->id_kelas)
            ->where('id_dosen', $lecturer->id_dosen)
            ->firstOrFail();
        $this->collection('krs')
            ->where('id_krs', $detail->id_krs)
            ->where('status_persetujuan', 'disetujui')
            ->firstOrFail();
        $gradeCollection = $this->collection('nilai');
        $grade = $gradeCollection->where('id_krs_detail', $detailId)->first();
        abort_if($grade?->is_terkunci, 409, 'Nilai telah dikunci dan tidak dapat diubah.');
        $before = $grade?->only([
            'nilai_tugas', 'nilai_uts', 'nilai_uas', 'nilai_akhir', 'nilai_huruf', 'bobot_mutu', 'is_terkunci',
        ]) ?? [];

        if (! $grade) {
            $grade = $gradeCollection->newInstance();
            $grade->id_nilai = ((int) $gradeCollection->max('id_nilai')) + 1;
            $grade->id_krs_detail = $detail->id_krs_detail;
        }

        foreach (['nilai_tugas', 'nilai_uts', 'nilai_uas', 'nilai_akhir', 'bobot_mutu'] as $field) {
            $validated[$field] = (float) $validated[$field];
        }

        $grade->fill([
            ...$validated,
            'is_terkunci' => filter_var($validated['is_terkunci'], FILTER_VALIDATE_BOOLEAN),
            'updated_at' => now()->toDateTimeString(),
        ]);
        $grade->save();
        app(AuditLogger::class)->record($request, 'saved', 'nilai', $grade->id_nilai, $before, $grade->only([
            'nilai_tugas', 'nilai_uts', 'nilai_uas', 'nilai_akhir', 'nilai_huruf', 'bobot_mutu', 'is_terkunci',
        ]));

        return response()->json(['message' => 'Nilai berhasil disimpan.']);
    }
}
