<?php

namespace App\Services;

use App\Models\AcademicRecord;
use Carbon\CarbonImmutable;

class AcademicEligibilityService
{
    public function krsEligibility(AcademicRecord $student, ?AcademicRecord $year): array
    {
        $start = $year?->tgl_mulai_krs ? CarbonImmutable::parse($year->tgl_mulai_krs)->startOfDay() : null;
        $end = $year?->tgl_selesai_krs ? CarbonImmutable::parse($year->tgl_selesai_krs)->endOfDay() : null;
        $existingKrs = $year
            ? $this->collection('krs')
                ->where('id_mahasiswa', $student->id_mahasiswa)
                ->where('id_tahun_akademik', $year->id_tahun_akademik)
                ->whereIn('status_persetujuan', ['pending', 'disetujui'])
                ->exists()
            : false;

        if ($student->status_mahasiswa !== 'aktif') {
            return ['eligible' => false, 'message' => 'Status mahasiswa belum aktif.'];
        }

        if (! $year || $year->is_arsip || ! $start || ! $end) {
            return ['eligible' => false, 'message' => 'Periode pengisian KRS belum tersedia.'];
        }

        if ($existingKrs) {
            return ['eligible' => false, 'message' => 'KRS untuk semester ini sudah diajukan.'];
        }

        if (now()->lt($start)) {
            return ['eligible' => false, 'message' => 'Periode KRS belum dimulai.'];
        }

        if (now()->gt($end)) {
            return ['eligible' => false, 'message' => 'Periode KRS sudah ditutup.'];
        }

        return [
            'eligible' => true,
            'message' => 'Periode pengisian KRS sedang dibuka.',
            'tgl_mulai_krs' => $start->toDateString(),
            'tgl_selesai_krs' => $end->toDateString(),
        ];
    }

    public function thesisEligibility(AcademicRecord $student): array
    {
        $minimumCredits = (int) config('academic.eligibility.thesis_minimum_credits', 110);
        $minimumGpa = (float) config('academic.eligibility.thesis_minimum_gpa', 2.0);
        $krsIds = $this->collection('krs')
            ->where('id_mahasiswa', $student->id_mahasiswa)
            ->where('status_persetujuan', 'disetujui')
            ->pluck('id_krs')
            ->all();
        $details = $krsIds
            ? $this->collection('krs_detail')->whereIn('id_krs', $krsIds)->get()
            : collect();
        $detailIds = $details->pluck('id_krs_detail')->all();
        $classes = $details->isNotEmpty()
            ? $this->collection('kelas_perkuliahan')->whereIn('id_kelas', $details->pluck('id_kelas')->all())->get()->keyBy('id_kelas')
            : collect();
        $grades = $detailIds
            ? $this->collection('nilai')->whereIn('id_krs_detail', $detailIds)->where('is_terkunci', true)->get()
            : collect();
        $detailById = $details->keyBy('id_krs_detail');
        $completedCourses = [];

        foreach ($grades as $grade) {
            if ((float) $grade->bobot_mutu <= 0) {
                continue;
            }

            $detail = $detailById->get($grade->id_krs_detail);
            $class = $detail ? $classes->get($detail->id_kelas) : null;
            $courseId = $class?->id_matkul;
            if (! $courseId) {
                continue;
            }

            $completedCourses[(string) $courseId] = [
                'grade_points' => (float) $grade->bobot_mutu,
            ];
        }

        $courseIds = array_map('intval', array_keys($completedCourses));
        $courses = $courseIds
            ? $this->collection('mata_kuliah')->whereIn('id_matkul', $courseIds)->get()->keyBy('id_matkul')
            : collect();
        foreach ($completedCourses as $courseId => &$course) {
            $course['credits'] = (int) ($courses->get((int) $courseId)?->sks ?? 0);
        }
        unset($course);
        $completedCourses = array_filter($completedCourses, fn (array $course) => $course['credits'] > 0);

        $completedCredits = array_sum(array_column($completedCourses, 'credits'));
        $weightedPoints = array_sum(array_map(
            fn (array $course) => $course['credits'] * $course['grade_points'],
            $completedCourses,
        ));
        $gpa = $completedCredits > 0 ? round($weightedPoints / $completedCredits, 2) : null;
        $hasProject = $this->collection('tugas_akhir')->where('id_mahasiswa', $student->id_mahasiswa)->exists();
        $eligible = $student->status_mahasiswa === 'aktif'
            && $completedCredits >= $minimumCredits
            && $gpa !== null
            && $gpa >= $minimumGpa;

        return [
            'eligible' => $eligible,
            'has_project' => $hasProject,
            'completed_credits' => $completedCredits,
            'minimum_credits' => $minimumCredits,
            'gpa' => $gpa,
            'minimum_gpa' => $minimumGpa,
            'message' => $eligible
                ? 'Syarat pengajuan tugas akhir terpenuhi.'
                : "Tugas akhir tersedia setelah lulus minimal {$minimumCredits} SKS dengan IPK minimal ".number_format($minimumGpa, 2, ',', '.').'.',
        ];
    }

    private function collection(string $name): AcademicRecord
    {
        return (new AcademicRecord)->setTable($name);
    }
}
