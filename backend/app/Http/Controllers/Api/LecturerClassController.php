<?php

namespace App\Http\Controllers\Api;

use App\Models\AcademicRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LecturerClassController extends AcademicRecordApiController
{
    public function classes(Request $request): JsonResponse
    {
        $lecturer = $this->lecturerFor($request);
        $classes = $this->collection('kelas_perkuliahan')
            ->where('id_dosen', $lecturer->id_dosen)
            ->orderBy('id_tahun_akademik')
            ->orderBy('hari')
            ->get();

        if ($classes->isEmpty()) {
            return response()->json(['classes' => []]);
        }

        $classIds = $classes->pluck('id_kelas')->all();
        $courses = $this->collection('mata_kuliah')
            ->whereIn('id_matkul', $classes->pluck('id_matkul')->unique()->all())
            ->get()
            ->keyBy('id_matkul');
        $rooms = $this->collection('ruangan')
            ->whereIn('id_ruangan', $classes->pluck('id_ruangan')->unique()->all())
            ->get()
            ->keyBy('id_ruangan');
        $approvedKrs = $this->collection('krs')
            ->where('status_persetujuan', 'disetujui')
            ->get()
            ->keyBy('id_krs');
        $details = $this->collection('krs_detail')->whereIn('id_kelas', $classIds)->get()
            ->filter(fn (AcademicRecord $detail) => $approvedKrs->has($detail->id_krs))
            ->values();
        $students = $this->collection('mahasiswa')
            ->whereIn('id_mahasiswa', $details->pluck('id_krs')->map(function ($krsId) use ($approvedKrs) {
                return $approvedKrs->get($krsId)?->id_mahasiswa;
            })->filter()->unique()->values()->all())
            ->get()
            ->keyBy('id_mahasiswa');
        $grades = $this->collection('nilai')
            ->whereIn('id_krs_detail', $details->pluck('id_krs_detail')->all())
            ->get()
            ->keyBy('id_krs_detail');
        $meetings = $this->collection('pertemuan_kuliah')
            ->whereIn('id_kelas', $classIds)
            ->orderBy('pertemuan_ke')
            ->get();
        $attendance = $this->collection('presensi')
            ->whereIn('id_pertemuan', $meetings->pluck('id_pertemuan')->all())
            ->get()
            ->groupBy('id_pertemuan');
        $detailsByClass = $details->groupBy('id_kelas');
        $meetingsByClass = $meetings->groupBy('id_kelas');

        return response()->json(['classes' => $classes->map(function (AcademicRecord $class) use (
            $courses,
            $rooms,
            $detailsByClass,
            $meetingsByClass,
            $approvedKrs,
            $students,
            $grades,
            $attendance,
        ) {
            $course = $courses->get($class->id_matkul);

            return [
                'id_kelas' => $class->id_kelas,
                'id_tahun_akademik' => $class->id_tahun_akademik,
                'id_matkul' => $class->id_matkul,
                'nama_matkul' => $course?->nama_matkul,
                'kode_matkul' => $course?->kode_matkul,
                'sks' => $course?->sks,
                'nama_kelas' => $class->nama_kelas,
                'hari' => $class->hari,
                'jam_mulai' => $class->jam_mulai,
                'jam_selesai' => $class->jam_selesai,
                'ruangan' => $rooms->get($class->id_ruangan)?->nama_ruangan,
                'students' => ($detailsByClass->get($class->id_kelas, collect()))->map(function (AcademicRecord $detail) use (
                    $approvedKrs,
                    $students,
                    $grades,
                ) {
                    $studentId = $approvedKrs->get($detail->id_krs)?->id_mahasiswa;
                    $student = $students->get($studentId);
                    $grade = $grades->get($detail->id_krs_detail);

                    return $student ? [
                        'id_mahasiswa' => $student->id_mahasiswa,
                        'id_krs_detail' => $detail->id_krs_detail,
                        'nim' => $student->nim,
                        'nama_lengkap' => $student->nama_lengkap,
                        'grade' => $grade,
                    ] : null;
                })->filter()->values(),
                'meetings' => ($meetingsByClass->get($class->id_kelas, collect()))->map(fn (AcademicRecord $meeting) => [
                    ...$meeting->toArray(),
                    'attendance' => ($attendance->get($meeting->id_pertemuan, collect()))->values(),
                ])->values(),
            ];
        })->values()]);
    }
}
