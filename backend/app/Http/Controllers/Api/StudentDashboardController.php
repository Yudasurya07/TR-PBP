<?php

namespace App\Http\Controllers\Api;

use App\Models\AcademicRecord;
use App\Services\AcademicEligibilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentDashboardController extends AcademicRecordApiController
{
    public function __invoke(Request $request, AcademicEligibilityService $eligibilityService): JsonResponse
    {
        $user = $request->attributes->get('academic_user');
        abort_unless($user->role === 'mahasiswa', 403, 'Dashboard ini hanya tersedia untuk mahasiswa.');
        $student = $this->collection('mahasiswa')->where('id_user', $user->id_user)->first();

        if (! $student) {
            return response()->json(['message' => 'Profil mahasiswa belum tersedia.'], 404);
        }

        $studentId = $student->id_mahasiswa;
        $krs = $this->collection('krs')->where('id_mahasiswa', $studentId)->orderByDesc('id_krs')->first();
        $hasActiveKrs = $krs && in_array($krs->status_persetujuan, ['pending', 'disetujui'], true);
        $activeYear = $this->collection('tahun_akademik')->where('is_aktif', true)->first();
        $registrationEligibility = $eligibilityService->krsEligibility($student, $activeYear);
        $details = $hasActiveKrs
            ? $this->collection('krs_detail')->where('id_krs', $krs->id_krs)->get()
            : collect();
        $classIds = $details->pluck('id_kelas')->all();
        $classes = $classIds
            ? $this->collection('kelas_perkuliahan')->whereIn('id_kelas', $classIds)->get()
            : collect();
        $courseIds = $classes->pluck('id_matkul')->all();
        $courses = $courseIds
            ? $this->collection('mata_kuliah')->whereIn('id_matkul', $courseIds)->get()->keyBy('id_matkul')
            : collect();
        $classMap = $classes->keyBy('id_kelas');
        $courseByDetail = $details->map(function (AcademicRecord $detail) use ($classMap, $courses) {
            $class = $classMap->get($detail->id_kelas);
            $course = $class ? $courses->get($class->id_matkul) : null;

            return $course ? ['detail' => $detail, 'class' => $class, 'course' => $course] : null;
        })->filter()->values();

        $detailIds = $details->pluck('id_krs_detail')->all();
        $grades = $detailIds
            ? $this->collection('nilai')->whereIn('id_krs_detail', $detailIds)->get()
            : collect();
        $attendance = $this->collection('presensi')->where('id_mahasiswa', $studentId)->get();
        $meetingIds = $attendance->pluck('id_pertemuan')->all();
        $meetings = $meetingIds
            ? $this->collection('pertemuan_kuliah')->whereIn('id_pertemuan', $meetingIds)->get()->keyBy('id_pertemuan')
            : collect();
        $attendanceClassIds = $meetings->pluck('id_kelas')->filter()->unique()->all();
        $attendanceClasses = $attendanceClassIds
            ? $this->collection('kelas_perkuliahan')->whereIn('id_kelas', $attendanceClassIds)->get()->keyBy('id_kelas')
            : collect();
        $attendanceCourseIds = $attendanceClasses->pluck('id_matkul')->filter()->unique()->all();
        $attendanceCourses = $attendanceCourseIds
            ? $this->collection('mata_kuliah')->whereIn('id_matkul', $attendanceCourseIds)->get()->keyBy('id_matkul')
            : collect();
        $attendance = $attendance->map(function (AcademicRecord $record) use ($meetings, $attendanceClasses, $attendanceCourses) {
            $meeting = $meetings->get($record->id_pertemuan);
            $class = $meeting ? $attendanceClasses->get($meeting->id_kelas) : null;
            $course = $class ? $attendanceCourses->get($class->id_matkul) : null;

            return [
                ...$record->toArray(),
                'tanggal' => $meeting?->tanggal,
                'pertemuan_ke' => $meeting?->pertemuan_ke,
                'materi_pembahasan' => $meeting?->materi_pembahasan,
                'metode' => $meeting?->metode,
                'id_kelas' => $class?->id_kelas,
                'nama_kelas' => $class?->nama_kelas,
                'kode_matkul' => $course?->kode_matkul,
                'nama_matkul' => $course?->nama_matkul,
            ];
        })->sortByDesc('tanggal')->values();
        $invoice = $this->collection('tagihan_kuliah')->where('id_mahasiswa', $studentId)
            ->orderByDesc('id_tagihan')->first();
        $academicYear = $krs
            ? $this->collection('tahun_akademik')->where('id_tahun_akademik', $krs->id_tahun_akademik)->first()
            : $activeYear;
        $lecturerIds = $classes->pluck('id_dosen')->unique()->all();
        $lecturers = $lecturerIds
            ? $this->collection('dosen')->whereIn('id_dosen', $lecturerIds)->get()->keyBy('id_dosen')
            : collect();
        $roomIds = $classes->pluck('id_ruangan')->unique()->all();
        $rooms = $roomIds
            ? $this->collection('ruangan')->whereIn('id_ruangan', $roomIds)->get()->keyBy('id_ruangan')
            : collect();

        $schedule = $classes->map(function (AcademicRecord $class) use ($courses, $lecturers, $rooms) {
            $course = $courses->get($class->id_matkul);
            $lecturer = $lecturers->get($class->id_dosen);
            $room = $rooms->get($class->id_ruangan);

            return [
                'id_kelas' => $class->id_kelas,
                'nama_matkul' => $course?->nama_matkul,
                'kode_matkul' => $course?->kode_matkul,
                'sks' => $course?->sks,
                'nama_kelas' => $class->nama_kelas,
                'hari' => $class->hari,
                'jam_mulai' => $class->jam_mulai,
                'jam_selesai' => $class->jam_selesai,
                'dosen' => $lecturer?->nama_lengkap,
                'ruangan' => $room?->nama_ruangan,
                'gedung' => $room?->gedung,
            ];
        })->sortBy(fn (array $class) => $this->dayOrder($class['hari'] ?? ''))->values();

        $weightedGrade = $grades->sum(fn (AcademicRecord $grade) => (float) $grade->bobot_mutu);
        $gpa = $grades->isNotEmpty() ? round($weightedGrade / $grades->count(), 2) : null;
        $attendanceRate = $attendance->isNotEmpty()
            ? round($attendance->where('status_kehadiran', 'Hadir')->count() / $attendance->count() * 100)
            : 0;
        $finalProject = $this->collection('tugas_akhir')->where('id_mahasiswa', $studentId)->orderByDesc('id_tugas_akhir')->first();
        $thesisDefense = $finalProject
            ? $this->collection('sidang_yudisium')->where('id_tugas_akhir', $finalProject->id_tugas_akhir)->orderByDesc('id_sidang')->first()
            : null;
        $defenseRoom = $thesisDefense?->id_ruangan
            ? $this->collection('ruangan')->where('id_ruangan', $thesisDefense->id_ruangan)->first()
            : null;
        $thesisEligibility = $eligibilityService->thesisEligibility($student);
        $faculty = $this->collection('prodi')->where('id_prodi', $student->id_prodi)->first();
        $adviser = $student->id_dosen_wali
            ? $this->collection('dosen')->where('id_dosen', $student->id_dosen_wali)->first()
            : null;
        $latestAdvising = $this->collection('perwalian')
            ->where('id_mahasiswa', $studentId)
            ->orderByDesc('id_perwalian')
            ->first();

        return response()->json([
            'student' => $student,
            'program_study' => $faculty,
            'academic_advisor' => $adviser ? [
                'nama_lengkap' => $adviser->nama_lengkap,
                'nidn' => $adviser->nidn,
                'no_hp' => $adviser->no_hp,
            ] : null,
            'advising' => $latestAdvising ? [
                'tanggal' => $latestAdvising->tanggal,
                'topik' => $latestAdvising->topik,
                'catatan' => $latestAdvising->catatan,
                'status_tindak_lanjut' => $latestAdvising->status_tindak_lanjut,
            ] : null,
            'academic_year' => $academicYear,
            'krs' => $krs,
            'courses' => $courseByDetail->map(fn (array $item) => [
                ...$item['course']->toArray(),
                'id_krs_detail' => $item['detail']->id_krs_detail,
                'status_ambil' => $item['detail']->status_ambil,
                'hari' => $item['class']->hari,
                'jam_mulai' => $item['class']->jam_mulai,
                'jam_selesai' => $item['class']->jam_selesai,
                'nama_kelas' => $item['class']->nama_kelas,
            ]),
            'schedule' => $schedule,
            'grades' => $grades,
            'attendance' => $attendance,
            'invoice' => $invoice,
            'final_project' => $finalProject,
            'thesis_defense' => $thesisDefense ? [
                ...$thesisDefense->toArray(),
                'nama_ruangan' => $defenseRoom?->nama_ruangan,
                'gedung' => $defenseRoom?->gedung,
            ] : null,
            'eligibility' => [
                'course_registration' => $registrationEligibility,
                'final_project' => $thesisEligibility,
            ],
            'stats' => [
                'total_sks' => $hasActiveKrs ? $krs->total_sks : 0,
                'course_count' => $details->count(),
                'gpa' => $gpa,
                'attendance_rate' => $attendanceRate,
            ],
        ]);
    }

    private function dayOrder(string $day): int
    {
        return array_search($day, ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'], true) ?: 0;
    }
}
