<?php

namespace App\Http\Controllers\Api;

use App\Models\AcademicRecord;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KrsChangeController extends AcademicRecordApiController
{
    public function studentIndex(Request $request): JsonResponse
    {
        $student = $this->studentFor($request, 'Perubahan KRS hanya tersedia untuk mahasiswa.');
        $year = $this->collection('tahun_akademik')->where('is_aktif', true)->first();
        $krs = $year
            ? $this->collection('krs')
                ->where('id_mahasiswa', $student->id_mahasiswa)
                ->where('id_tahun_akademik', $year->id_tahun_akademik)
                ->orderByDesc('id_krs')
                ->first()
            : null;

        if (! $krs || ! $year) {
            return response()->json([
                'can_request' => false,
                'krs_status' => $krs?->status_persetujuan,
                'current_classes' => [],
                'addable_classes' => [],
                'changes' => [],
            ]);
        }

        $details = $this->collection('krs_detail')->where('id_krs', $krs->id_krs)->get();
        $enrolledClassIds = $details->pluck('id_kelas')->all();
        $allYearClasses = $this->collection('kelas_perkuliahan')
            ->where('id_tahun_akademik', $year->id_tahun_akademik)
            ->orderBy('hari')
            ->orderBy('jam_mulai')
            ->get();
        $courses = $this->collection('mata_kuliah')->get()->keyBy('id_matkul');
        $lecturers = $this->collection('dosen')->get()->keyBy('id_dosen');

        $formatClass = function (AcademicRecord $class) use ($courses, $lecturers) {
            $course = $courses->get($class->id_matkul);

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
                'dosen' => $lecturers->get($class->id_dosen)?->nama_lengkap,
                'kuota' => (int) $class->kuota,
            ];
        };

        $currentClasses = $allYearClasses
            ->filter(fn (AcademicRecord $class) => in_array($class->id_kelas, $enrolledClassIds, true))
            ->map($formatClass)
            ->values();
        $currentCourseIds = $currentClasses->pluck('id_matkul')->all();

        $addableClasses = $allYearClasses
            ->reject(fn (AcademicRecord $class) => in_array($class->id_kelas, $enrolledClassIds, true)
                || in_array($class->id_matkul, $currentCourseIds, true))
            ->map($formatClass)
            ->values();

        $classesById = $allYearClasses->keyBy('id_kelas');
        $changes = $this->collection('perubahan_krs')
            ->where('id_krs', $krs->id_krs)
            ->orderByDesc('id_kprs')
            ->get()
            ->map(function (AcademicRecord $change) use ($classesById, $courses) {
                $class = $classesById->get($change->id_kelas);
                $course = $class ? $courses->get($class->id_matkul) : null;

                return [
                    ...$change->toArray(),
                    'kode_matkul' => $course?->kode_matkul,
                    'nama_matkul' => $course?->nama_matkul,
                    'nama_kelas' => $class?->nama_kelas,
                    'sks' => (int) ($course?->sks ?? 0),
                ];
            })->values();

        return response()->json([
            'can_request' => $student->status_mahasiswa === 'aktif' && $krs->status_persetujuan === 'disetujui',
            'krs_status' => $krs->status_persetujuan,
            'total_sks' => (int) $krs->total_sks,
            'current_classes' => $currentClasses,
            'addable_classes' => $addableClasses,
            'changes' => $changes,
        ]);
    }

    public function studentStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_kelas' => ['required', 'integer'],
            'jenis_perubahan' => ['required', 'in:tambah,drop'],
            'alasan' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $student = $this->studentFor($request, 'Perubahan KRS hanya tersedia untuk mahasiswa.');
        abort_unless($student->status_mahasiswa === 'aktif', 409, 'Perubahan KRS hanya tersedia untuk mahasiswa aktif.');

        $year = $this->collection('tahun_akademik')->where('is_aktif', true)->first();
        abort_unless($year, 409, 'Tahun akademik aktif belum tersedia.');

        $krs = $this->collection('krs')
            ->where('id_mahasiswa', $student->id_mahasiswa)
            ->where('id_tahun_akademik', $year->id_tahun_akademik)
            ->where('status_persetujuan', 'disetujui')
            ->orderByDesc('id_krs')
            ->first();
        abort_unless($krs, 409, 'Perubahan KRS hanya dapat diajukan setelah KRS semester ini disetujui.');

        $targetClass = $this->collection('kelas_perkuliahan')
            ->where('id_kelas', (int) $validated['id_kelas'])
            ->where('id_tahun_akademik', $year->id_tahun_akademik)
            ->firstOrFail();

        $duplicatePending = $this->collection('perubahan_krs')
            ->where('id_krs', $krs->id_krs)
            ->where('id_kelas', $targetClass->id_kelas)
            ->where('status_persetujuan', 'pending')
            ->exists();
        abort_if($duplicatePending, 409, 'Pengajuan perubahan untuk kelas ini masih menunggu persetujuan.');

        $details = $this->collection('krs_detail')->where('id_krs', $krs->id_krs)->get();
        $enrolledClassIds = $details->pluck('id_kelas')->all();

        if ($validated['jenis_perubahan'] === 'drop') {
            abort_unless(in_array($targetClass->id_kelas, $enrolledClassIds, true), 422, 'Kelas yang ingin di-drop tidak ada di KRS Anda.');
            abort_if(count($enrolledClassIds) <= 1, 422, 'Minimal satu kelas harus tetap ada dalam KRS.');
        } else {
            abort_if(in_array($targetClass->id_kelas, $enrolledClassIds, true), 422, 'Kelas sudah terdaftar dalam KRS Anda.');
            $this->assertCanAddClass($krs, $details, $targetClass, $year);
        }

        $collection = $this->collection('perubahan_krs');
        $record = $collection->create([
            'id_kprs' => ((int) $collection->max('id_kprs')) + 1,
            'id_krs' => $krs->id_krs,
            'id_kelas' => $targetClass->id_kelas,
            'jenis_perubahan' => $validated['jenis_perubahan'],
            'tgl_pengajuan' => now()->toDateString(),
            'alasan' => trim($validated['alasan']),
            'status_persetujuan' => 'pending',
            'tgl_persetujuan' => null,
        ]);

        return response()->json([
            'message' => 'Pengajuan perubahan KRS berhasil dikirim ke dosen wali.',
            'change' => $record,
        ], 201);
    }

    public function lecturerPending(Request $request): JsonResponse
    {
        $lecturer = $this->lecturerFor($request);
        $students = $this->collection('mahasiswa')->where('id_dosen_wali', $lecturer->id_dosen)->get()->keyBy('id_mahasiswa');
        $studentIds = $students->keys()->all();

        if ($studentIds === []) {
            return response()->json(['requests' => []]);
        }

        $krsList = $this->collection('krs')->whereIn('id_mahasiswa', $studentIds)->get()->keyBy('id_krs');
        $krsIds = $krsList->keys()->all();
        if ($krsIds === []) {
            return response()->json(['requests' => []]);
        }

        $changes = $this->collection('perubahan_krs')
            ->whereIn('id_krs', $krsIds)
            ->where('status_persetujuan', 'pending')
            ->orderByDesc('id_kprs')
            ->get();
        $classes = $changes->isNotEmpty()
            ? $this->collection('kelas_perkuliahan')->whereIn('id_kelas', $changes->pluck('id_kelas')->unique()->all())->get()->keyBy('id_kelas')
            : collect();
        $courses = $classes->isNotEmpty()
            ? $this->collection('mata_kuliah')->whereIn('id_matkul', $classes->pluck('id_matkul')->unique()->all())->get()->keyBy('id_matkul')
            : collect();

        $rows = $changes->map(function (AcademicRecord $change) use ($krsList, $students, $classes, $courses) {
            $krs = $krsList->get($change->id_krs);
            $student = $krs ? $students->get($krs->id_mahasiswa) : null;
            $class = $classes->get($change->id_kelas);
            $course = $class ? $courses->get($class->id_matkul) : null;

            return [
                ...$change->toArray(),
                'student' => $student ? [
                    'nim' => $student->nim,
                    'nama_lengkap' => $student->nama_lengkap,
                ] : null,
                'course' => $class && $course ? [
                    'kode_matkul' => $course->kode_matkul,
                    'nama_matkul' => $course->nama_matkul,
                    'sks' => (int) $course->sks,
                    'nama_kelas' => $class->nama_kelas,
                    'hari' => $class->hari,
                    'jam_mulai' => $class->jam_mulai,
                    'jam_selesai' => $class->jam_selesai,
                ] : null,
            ];
        })->values();

        return response()->json(['requests' => $rows]);
    }

    public function lecturerReview(Request $request, int $kprsId): JsonResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:disetujui,ditolak'],
        ]);

        $lecturer = $this->lecturerFor($request);
        $change = $this->collection('perubahan_krs')->where('id_kprs', $kprsId)->firstOrFail();
        abort_unless($change->status_persetujuan === 'pending', 409, 'Pengajuan perubahan KRS sudah diproses.');

        $krs = $this->collection('krs')->where('id_krs', $change->id_krs)->firstOrFail();
        $beforeKrs = ['total_sks' => $krs->total_sks];
        $student = $this->collection('mahasiswa')
            ->where('id_mahasiswa', $krs->id_mahasiswa)
            ->where('id_dosen_wali', $lecturer->id_dosen)
            ->first();
        abort_unless($student, 403, 'Pengajuan ini bukan mahasiswa bimbingan Anda.');

        if ($validated['decision'] === 'disetujui') {
            $targetClass = $this->collection('kelas_perkuliahan')->where('id_kelas', $change->id_kelas)->firstOrFail();
            $targetCourse = $this->collection('mata_kuliah')->where('id_matkul', $targetClass->id_matkul)->firstOrFail();

            if ($change->jenis_perubahan === 'tambah') {
                $existingDetail = $this->collection('krs_detail')
                    ->where('id_krs', $krs->id_krs)
                    ->where('id_kelas', $targetClass->id_kelas)
                    ->exists();
                if (! $existingDetail) {
                    $detailCollection = $this->collection('krs_detail');
                    $detailCollection->create([
                        'id_krs_detail' => ((int) $detailCollection->max('id_krs_detail')) + 1,
                        'id_krs' => $krs->id_krs,
                        'id_kelas' => $targetClass->id_kelas,
                        'status_ambil' => 'tambah',
                    ]);
                    $krs->total_sks = (int) $krs->total_sks + (int) $targetCourse->sks;
                    $krs->save();
                }
            } else {
                $deleted = $this->collection('krs_detail')
                    ->where('id_krs', $krs->id_krs)
                    ->where('id_kelas', $targetClass->id_kelas)
                    ->delete();
                if ($deleted) {
                    $krs->total_sks = max(0, (int) $krs->total_sks - (int) $targetCourse->sks);
                    $krs->save();
                }
            }
        }

        $beforeChange = [
            'status_persetujuan' => $change->status_persetujuan,
            'tgl_persetujuan' => $change->tgl_persetujuan,
        ];
        $change->status_persetujuan = $validated['decision'];
        $change->tgl_persetujuan = now()->toDateTimeString();
        $change->save();
        app(AuditLogger::class)->record($request, 'reviewed', 'perubahan_krs', $kprsId, $beforeChange, [
            'status_persetujuan' => $change->status_persetujuan,
            'tgl_persetujuan' => $change->tgl_persetujuan,
            'jenis_perubahan' => $change->jenis_perubahan,
            'alasan' => $change->alasan,
        ]);
        if ($beforeKrs['total_sks'] !== $krs->total_sks) {
            app(AuditLogger::class)->record($request, 'updated', 'krs', $krs->id_krs, $beforeKrs, [
                'total_sks' => $krs->total_sks,
            ]);
        }

        return response()->json([
            'message' => $validated['decision'] === 'disetujui'
                ? 'Perubahan KRS disetujui dan daftar kelas diperbarui.'
                : 'Perubahan KRS ditolak.',
        ]);
    }

    private function assertCanAddClass(AcademicRecord $krs, $details, AcademicRecord $targetClass, AcademicRecord $year): void
    {
        $enrolledClasses = $details->isNotEmpty()
            ? $this->collection('kelas_perkuliahan')->whereIn('id_kelas', $details->pluck('id_kelas')->all())->get()
            : collect();
        abort_if(
            $enrolledClasses->contains(fn (AcademicRecord $class) => (int) $class->id_matkul === (int) $targetClass->id_matkul),
            422,
            'Mata kuliah tersebut sudah terdaftar pada KRS Anda.',
        );

        $conflict = $enrolledClasses->first(fn (AcademicRecord $class) => $class->hari === $targetClass->hari
            && $targetClass->jam_mulai < $class->jam_selesai
            && $targetClass->jam_selesai > $class->jam_mulai);
        abort_if($conflict !== null, 422, 'Jadwal kelas yang dipilih bertabrakan dengan kelas di KRS Anda.');

        $targetCourse = $this->collection('mata_kuliah')->where('id_matkul', $targetClass->id_matkul)->firstOrFail();
        abort_if(((int) $krs->total_sks + (int) $targetCourse->sks) > 24, 422, 'Penambahan kelas akan melebihi batas 24 SKS.');

        $activeKrsIds = $this->collection('krs')
            ->where('id_tahun_akademik', $year->id_tahun_akademik)
            ->whereIn('status_persetujuan', ['pending', 'disetujui'])
            ->pluck('id_krs')
            ->all();
        $occupied = $activeKrsIds
            ? $this->collection('krs_detail')->whereIn('id_krs', $activeKrsIds)->where('id_kelas', $targetClass->id_kelas)->count()
            : 0;
        abort_if($occupied >= (int) $targetClass->kuota, 409, 'Kuota kelas yang dipilih sudah penuh.');
    }
}
