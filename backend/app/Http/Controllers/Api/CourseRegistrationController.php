<?php

namespace App\Http\Controllers\Api;

use App\Models\AcademicRecord;
use App\Services\AcademicEligibilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourseRegistrationController extends AcademicRecordApiController
{
    public function options(Request $request, AcademicEligibilityService $eligibilityService): JsonResponse
    {
        $user = $request->attributes->get('academic_user');
        abort_unless($user->role === 'mahasiswa', 403, 'Pengajuan KRS hanya tersedia untuk mahasiswa.');

        $student = $this->collection('mahasiswa')->where('id_user', $user->id_user)->first();
        abort_unless($student, 404, 'Profil mahasiswa belum tersedia.');

        $year = $this->collection('tahun_akademik')->where('is_aktif', true)->first();
        $eligibility = $eligibilityService->krsEligibility($student, $year);
        $classes = collect();

        if ($eligibility['eligible'] && $year) {
            $classes = $this->registrationClasses($year);
        }

        return response()->json([
            'eligibility' => $eligibility,
            'academic_year' => $year ? [
                'id_tahun_akademik' => $year->id_tahun_akademik,
                'nama_tahun' => $year->nama_tahun,
                'semester' => $year->semester,
                'tgl_mulai_krs' => $year->tgl_mulai_krs,
                'tgl_selesai_krs' => $year->tgl_selesai_krs,
            ] : null,
            'classes' => $classes,
        ]);
    }

    public function submit(Request $request, AcademicEligibilityService $eligibilityService): JsonResponse
    {
        $validated = $request->validate([
            'class_ids' => ['required', 'array', 'min:1', 'max:12'],
            'class_ids.*' => ['required', 'integer', 'distinct'],
        ]);

        $user = $request->attributes->get('academic_user');
        abort_unless($user->role === 'mahasiswa', 403, 'Pengajuan KRS hanya tersedia untuk mahasiswa.');
        $student = $this->collection('mahasiswa')->where('id_user', $user->id_user)->first();
        abort_unless($student, 404, 'Profil mahasiswa belum tersedia.');

        $year = $this->collection('tahun_akademik')->where('is_aktif', true)->first();
        $eligibility = $eligibilityService->krsEligibility($student, $year);
        abort_unless($eligibility['eligible'], 409, $eligibility['message']);

        $classes = $this->collection('kelas_perkuliahan')
            ->where('id_tahun_akademik', $year->id_tahun_akademik)
            ->where('is_arsip', '!=', true)
            ->whereIn('id_kelas', $validated['class_ids'])
            ->get();

        if ($classes->count() !== count($validated['class_ids'])) {
            return response()->json(['message' => 'Salah satu kelas tidak ditemukan.'], 422);
        }

        $existingKrs = $this->collection('krs')
            ->where('id_mahasiswa', $student->id_mahasiswa)
            ->where('id_tahun_akademik', $year->id_tahun_akademik)
            ->whereIn('status_persetujuan', ['pending', 'disetujui'])
            ->first();

        if ($existingKrs) {
            return response()->json(['message' => 'KRS untuk semester ini sudah tercatat.'], 409);
        }

        $courseIds = $classes->pluck('id_matkul')->all();
        $courses = $this->collection('mata_kuliah')->whereIn('id_matkul', $courseIds)->get();
        if ($courses->count() !== $classes->count()) {
            return response()->json(['message' => 'Data mata kuliah untuk kelas yang dipilih tidak lengkap.'], 422);
        }
        if ($courses->contains(fn (AcademicRecord $course) => (bool) $course->is_arsip)) {
            return response()->json(['message' => 'Mata kuliah yang diarsipkan tidak dapat dipilih.'], 422);
        }
        $rooms = $this->collection('ruangan')->whereIn('id_ruangan', $classes->pluck('id_ruangan')->all())->get();
        if ($rooms->contains(fn (AcademicRecord $room) => (bool) $room->is_arsip)) {
            return response()->json(['message' => 'Ruangan yang diarsipkan tidak dapat digunakan.'], 422);
        }
        if ($courses->pluck('id_matkul')->unique()->count() !== $courses->count()) {
            return response()->json(['message' => 'Pilih satu kelas untuk setiap mata kuliah.'], 422);
        }

        if ($this->hasScheduleConflict($classes)) {
            return response()->json(['message' => 'Jadwal kelas yang dipilih saling bertabrakan.'], 422);
        }

        $activeKrsIds = $this->collection('krs')
            ->where('id_tahun_akademik', $year->id_tahun_akademik)
            ->whereIn('status_persetujuan', ['pending', 'disetujui'])
            ->pluck('id_krs')
            ->all();
        $enrolledClassIds = $activeKrsIds
            ? $this->collection('krs_detail')->whereIn('id_krs', $activeKrsIds)->pluck('id_kelas')->all()
            : [];
        $classSeatsTaken = array_count_values(array_map('strval', $enrolledClassIds));
        foreach ($classes as $class) {
            $occupiedSeats = $classSeatsTaken[(string) $class->id_kelas] ?? 0;
            if ($occupiedSeats >= (int) $class->kuota) {
                return response()->json(['message' => "Kuota kelas {$class->nama_kelas} sudah penuh."], 409);
            }
        }

        $totalSks = $courses->sum(fn (AcademicRecord $course) => (int) $course->sks);

        if ($totalSks > 24) {
            return response()->json(['message' => 'Total pengambilan tidak boleh melebihi 24 SKS.'], 422);
        }

        $krsId = ((int) $this->collection('krs')->max('id_krs')) + 1;
        $krs = $this->collection('krs');
        $krs->create([
            'id_krs' => $krsId,
            'id_mahasiswa' => $student->id_mahasiswa,
            'id_tahun_akademik' => $year->id_tahun_akademik,
            'tgl_pengajuan' => now()->toDateTimeString(),
            'total_sks' => $totalSks,
            'status_persetujuan' => 'pending',
        ]);

        $nextDetailId = ((int) $this->collection('krs_detail')->max('id_krs_detail')) + 1;

        foreach ($classes as $index => $class) {
            $this->collection('krs_detail')->create([
                'id_krs_detail' => $nextDetailId + $index,
                'id_krs' => $krsId,
                'id_kelas' => $class->id_kelas,
                'status_ambil' => 'baru',
            ]);
        }

        return response()->json(['message' => 'Pengajuan KRS berhasil dikirim.', 'krs' => $krs->where('id_krs', $krsId)->first()], 201);
    }

    private function registrationClasses(AcademicRecord $year)
    {
        $classes = $this->collection('kelas_perkuliahan')
            ->where('id_tahun_akademik', $year->id_tahun_akademik)
            ->where('is_arsip', '!=', true)
            ->orderBy('hari')
            ->orderBy('jam_mulai')
            ->get();

        if ($classes->isEmpty()) {
            return collect();
        }

        $courseIds = $classes->pluck('id_matkul')->unique()->all();
        $lecturerIds = $classes->pluck('id_dosen')->unique()->all();
        $roomIds = $classes->pluck('id_ruangan')->unique()->all();
        $courses = $this->collection('mata_kuliah')->whereIn('id_matkul', $courseIds)->get()->keyBy('id_matkul');
        $lecturers = $this->collection('dosen')->whereIn('id_dosen', $lecturerIds)->get()->keyBy('id_dosen');
        $rooms = $this->collection('ruangan')->whereIn('id_ruangan', $roomIds)->get()->keyBy('id_ruangan');
        $krsIds = $this->collection('krs')
            ->where('id_tahun_akademik', $year->id_tahun_akademik)
            ->whereIn('status_persetujuan', ['pending', 'disetujui'])
            ->pluck('id_krs')
            ->all();
        $classIds = $krsIds
            ? $this->collection('krs_detail')->whereIn('id_krs', $krsIds)->pluck('id_kelas')->all()
            : [];
        $occupied = array_count_values(array_map('strval', $classIds));

        return $classes->filter(function (AcademicRecord $class) use ($courses, $rooms) {
            return ! $class->is_arsip
                && ! $courses->get($class->id_matkul)?->is_arsip
                && ! $rooms->get($class->id_ruangan)?->is_arsip;
        })->map(function (AcademicRecord $class) use ($courses, $lecturers, $rooms, $occupied) {
            $course = $courses->get($class->id_matkul);
            $lecturer = $lecturers->get($class->id_dosen);
            $room = $rooms->get($class->id_ruangan);

            return [
                'id_kelas' => $class->id_kelas,
                'id_matkul' => $class->id_matkul,
                'kode_matkul' => $course?->kode_matkul,
                'nama_matkul' => $course?->nama_matkul,
                'sks' => (int) ($course?->sks ?? 0),
                'nama_kelas' => $class->nama_kelas,
                'hari' => $class->hari,
                'jam_mulai' => $class->jam_mulai,
                'jam_selesai' => $class->jam_selesai,
                'dosen' => $lecturer?->nama_lengkap,
                'ruangan' => $room?->nama_ruangan,
                'kuota' => (int) $class->kuota,
                'terisi' => $occupied[(string) $class->id_kelas] ?? 0,
            ];
        })->filter(fn (array $class) => $class['nama_matkul'] !== null)->values();
    }

    private function hasScheduleConflict($classes): bool
    {
        $byDay = $classes->groupBy('hari');

        foreach ($byDay as $dayClasses) {
            $ordered = $dayClasses->sortBy('jam_mulai')->values();

            for ($index = 1; $index < $ordered->count(); $index++) {
                if ($ordered[$index]['jam_mulai'] < $ordered[$index - 1]['jam_selesai']) {
                    return true;
                }
            }
        }

        return false;
    }
}
