<?php

namespace App\Http\Controllers\Api;

use App\Models\AcademicRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentClassmatesController extends AcademicRecordApiController
{
    public function __invoke(Request $request): JsonResponse
    {
        $student = $this->studentFor($request, 'Daftar teman sekelas hanya tersedia untuk mahasiswa.');
        $year = $this->collection('tahun_akademik')->where('is_aktif', true)->first();

        if (! $year) {
            return response()->json(['classes' => []]);
        }

        $registration = $this->collection('krs')
            ->where('id_mahasiswa', $student->id_mahasiswa)
            ->where('id_tahun_akademik', $year->id_tahun_akademik)
            ->where('status_persetujuan', 'disetujui')
            ->orderByDesc('id_krs')
            ->first();

        if (! $registration) {
            return response()->json(['classes' => []]);
        }

        $details = $this->collection('krs_detail')->where('id_krs', $registration->id_krs)->get();
        $classIds = $details->pluck('id_kelas')->unique()->values()->all();

        if ($classIds === []) {
            return response()->json(['classes' => []]);
        }

        $classes = $this->collection('kelas_perkuliahan')->whereIn('id_kelas', $classIds)->get()->keyBy('id_kelas');
        $courses = $classes->isNotEmpty()
            ? $this->collection('mata_kuliah')->whereIn('id_matkul', $classes->pluck('id_matkul')->unique()->all())->get()->keyBy('id_matkul')
            : collect();
        $approvedRegistrations = $this->collection('krs')
            ->where('id_tahun_akademik', $year->id_tahun_akademik)
            ->where('status_persetujuan', 'disetujui')
            ->get()
            ->keyBy('id_krs');
        $participants = $approvedRegistrations->isNotEmpty()
            ? $this->collection('krs_detail')
                ->whereIn('id_krs', $approvedRegistrations->pluck('id_krs')->all())
                ->whereIn('id_kelas', $classIds)
                ->get()
            : collect();
        $participantStudentIds = $participants
            ->map(fn (AcademicRecord $detail) => $approvedRegistrations->get($detail->id_krs)?->id_mahasiswa)
            ->filter()
            ->unique()
            ->values()
            ->all();
        $students = $participantStudentIds
            ? $this->collection('mahasiswa')->whereIn('id_mahasiswa', $participantStudentIds)->get()->keyBy('id_mahasiswa')
            : collect();

        $classmates = $classes->map(function (AcademicRecord $class) use ($courses, $participants, $approvedRegistrations, $students, $student) {
            $course = $courses->get($class->id_matkul);
            $classParticipants = $participants
                ->filter(fn (AcademicRecord $detail) => (int) $detail->id_kelas === (int) $class->id_kelas)
                ->map(function (AcademicRecord $detail) use ($approvedRegistrations, $students, $student) {
                    $registration = $approvedRegistrations->get($detail->id_krs);
                    $participant = $registration ? $students->get($registration->id_mahasiswa) : null;

                    return $participant ? [
                        'nim' => $participant->nim,
                        'nama_lengkap' => $participant->nama_lengkap,
                        'is_me' => (int) $participant->id_mahasiswa === (int) $student->id_mahasiswa,
                    ] : null;
                })
                ->filter()
                ->unique('nim')
                ->sortBy('nama_lengkap')
                ->values();

            return [
                'id_kelas' => $class->id_kelas,
                'kode_matkul' => $course?->kode_matkul,
                'nama_matkul' => $course?->nama_matkul,
                'nama_kelas' => $class->nama_kelas,
                'hari' => $class->hari,
                'jam_mulai' => $class->jam_mulai,
                'jam_selesai' => $class->jam_selesai,
                'participants_count' => $classParticipants->count(),
                'participants' => $classParticipants,
            ];
        })
            ->filter(fn (array $class) => $class['nama_matkul'] !== null)
            ->sortBy('nama_matkul')
            ->values();

        return response()->json(['classes' => $classmates]);
    }
}
