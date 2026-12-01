<?php

namespace App\Http\Controllers\Api;

use App\Models\AcademicRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentTranscriptController extends AcademicRecordApiController
{
    public function index(Request $request): JsonResponse
    {
        $student = $this->studentFor($request, 'Transkrip akademik hanya tersedia untuk mahasiswa.');
        $krsList = $this->collection('krs')
            ->where('id_mahasiswa', $student->id_mahasiswa)
            ->orderByDesc('id_krs')
            ->get();

        if ($krsList->isEmpty()) {
            return response()->json([
                'semesters' => [],
                'cumulative' => ['total_sks' => 0, 'graded_sks' => 0, 'ipk' => null],
            ]);
        }

        $years = $this->collection('tahun_akademik')
            ->whereIn('id_tahun_akademik', $krsList->pluck('id_tahun_akademik')->unique()->all())
            ->get()
            ->keyBy('id_tahun_akademik');
        $details = $this->collection('krs_detail')->whereIn('id_krs', $krsList->pluck('id_krs')->all())->get();
        $classes = $details->isNotEmpty()
            ? $this->collection('kelas_perkuliahan')->whereIn('id_kelas', $details->pluck('id_kelas')->unique()->all())->get()->keyBy('id_kelas')
            : collect();
        $courses = $classes->isNotEmpty()
            ? $this->collection('mata_kuliah')->whereIn('id_matkul', $classes->pluck('id_matkul')->unique()->all())->get()->keyBy('id_matkul')
            : collect();
        $grades = $details->isNotEmpty()
            ? $this->collection('nilai')->whereIn('id_krs_detail', $details->pluck('id_krs_detail')->all())->get()->keyBy('id_krs_detail')
            : collect();

        $detailsByKrs = $details->groupBy('id_krs');
        $cumulativeCourses = [];

        $semesters = $krsList->map(function (AcademicRecord $krs) use ($years, $detailsByKrs, $classes, $courses, $grades, &$cumulativeCourses) {
            $year = $years->get($krs->id_tahun_akademik);
            $krsDetails = $detailsByKrs->get($krs->id_krs, collect());
            $semesterWeighted = 0.0;
            $semesterGradedSks = 0;

            $items = $krsDetails->map(function (AcademicRecord $detail) use ($classes, $courses, $grades, &$semesterWeighted, &$semesterGradedSks, &$cumulativeCourses) {
                $class = $classes->get($detail->id_kelas);
                $course = $class ? $courses->get($class->id_matkul) : null;
                $grade = $grades->get($detail->id_krs_detail);
                $sks = (int) ($course?->sks ?? 0);

                if ($grade && $sks > 0 && $grade->bobot_mutu !== null) {
                    $points = (float) $grade->bobot_mutu;
                    $semesterWeighted += $sks * $points;
                    $semesterGradedSks += $sks;
                    if (! isset($cumulativeCourses[$course->id_matkul]) || $points >= $cumulativeCourses[$course->id_matkul]['points']) {
                        $cumulativeCourses[$course->id_matkul] = ['sks' => $sks, 'points' => $points];
                    }
                }

                return [
                    'id_krs_detail' => $detail->id_krs_detail,
                    'kode_matkul' => $course?->kode_matkul,
                    'nama_matkul' => $course?->nama_matkul,
                    'sks' => $sks,
                    'nama_kelas' => $class?->nama_kelas,
                    'nilai_tugas' => $grade?->nilai_tugas,
                    'nilai_uts' => $grade?->nilai_uts,
                    'nilai_uas' => $grade?->nilai_uas,
                    'nilai_akhir' => $grade?->nilai_akhir,
                    'nilai_huruf' => $grade?->nilai_huruf,
                    'bobot_mutu' => $grade?->bobot_mutu,
                    'is_terkunci' => (bool) ($grade?->is_terkunci ?? false),
                ];
            })->values();

            return [
                'id_krs' => $krs->id_krs,
                'academic_year' => $year ? trim("{$year->nama_tahun} · {$year->semester}") : 'Semester',
                'status_persetujuan' => $krs->status_persetujuan,
                'total_sks' => (int) $krs->total_sks,
                'ips' => $semesterGradedSks > 0 ? round($semesterWeighted / $semesterGradedSks, 2) : null,
                'items' => $items,
            ];
        })->values();

        $totalGradedSks = array_sum(array_column($cumulativeCourses, 'sks'));
        $totalWeighted = array_sum(array_map(fn (array $item) => $item['sks'] * $item['points'], $cumulativeCourses));

        return response()->json([
            'semesters' => $semesters,
            'cumulative' => [
                'total_sks' => $semesters->where('status_persetujuan', 'disetujui')->sum('total_sks'),
                'graded_sks' => $totalGradedSks,
                'ipk' => $totalGradedSks > 0 ? round($totalWeighted / $totalGradedSks, 2) : null,
            ],
        ]);
    }
}
