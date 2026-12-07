<?php

namespace App\Http\Controllers\Api;

use App\Models\AcademicRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminAcademicController extends AcademicRecordApiController
{
    public function academicData(): JsonResponse
    {
        $years = $this->collection('tahun_akademik')->orderByDesc('id_tahun_akademik')->get();
        $courses = $this->collection('mata_kuliah')->orderBy('kode_matkul')->get();
        $lecturers = $this->collection('dosen')->where('status_aktif', 'aktif')->orderBy('nama_lengkap')->get();
        $rooms = $this->collection('ruangan')->orderBy('nama_ruangan')->get();
        $programs = $this->collection('prodi')->orderBy('nama_prodi')->get();
        $classes = $this->collection('kelas_perkuliahan')->orderByDesc('id_kelas')->limit(200)->get();
        $coursesById = $courses->keyBy('id_matkul');
        $lecturersById = $this->collection('dosen')
            ->whereIn('id_dosen', $classes->pluck('id_dosen')->unique()->all())
            ->get()
            ->keyBy('id_dosen');
        $yearsById = $years->keyBy('id_tahun_akademik');
        $roomsById = $rooms->keyBy('id_ruangan');

        return response()->json([
            'years' => $years,
            'courses' => $courses,
            'lecturers' => $lecturers,
            'rooms' => $rooms,
            'programs' => $programs,
            'classes' => $classes->map(function (AcademicRecord $class) use ($coursesById, $lecturersById, $yearsById, $roomsById) {
                return [
                    ...$class->toArray(),
                    'nama_matkul' => $coursesById->get($class->id_matkul)?->nama_matkul,
                    'nama_dosen' => $lecturersById->get($class->id_dosen)?->nama_lengkap,
                    'nama_tahun' => $yearsById->get($class->id_tahun_akademik)?->nama_tahun,
                    'nama_ruangan' => $roomsById->get($class->id_ruangan)?->nama_ruangan,
                ];
            })->values(),
        ]);
    }

    public function createAcademicYear(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kode_tahun' => ['required', 'string', 'max:30'],
            'nama_tahun' => ['required', 'string', 'max:20'],
            'semester' => ['required', 'in:Ganjil,Genap,Antara'],
            'tgl_mulai_krs' => ['required', 'date'],
            'tgl_selesai_krs' => ['required', 'date', 'after_or_equal:tgl_mulai_krs'],
        ]);
        $years = $this->collection('tahun_akademik');
        abort_if($years->where('kode_tahun', $validated['kode_tahun'])->exists(), 422, 'Kode tahun akademik sudah digunakan.');

        $year = $years->create([
            'id_tahun_akademik' => ((int) $years->max('id_tahun_akademik')) + 1,
            ...$validated,
            'is_aktif' => false,
        ]);

        return response()->json([
            'message' => 'Tahun akademik berhasil ditambahkan. Aktifkan periode setelah detailnya diperiksa.',
            'year' => $year,
        ], 201);
    }

    public function activateAcademicYear(int $yearId): JsonResponse
    {
        $years = $this->collection('tahun_akademik');
        $year = $years->where('id_tahun_akademik', $yearId)->firstOrFail();
        abort_if($year->is_arsip, 422, 'Tahun akademik yang diarsipkan tidak dapat diaktifkan.');
        $year->is_aktif = true;
        $year->save();
        $years->where('id_tahun_akademik', '!=', $yearId)->update(['is_aktif' => false]);

        return response()->json(['message' => "Periode {$year->nama_tahun} ({$year->semester}) kini aktif."]);
    }

    public function updateAcademicRecord(Request $request, string $resource, int $recordId): JsonResponse
    {
        [$table, $idField] = $this->academicResource($resource);
        $record = $this->collection($table)->where($idField, $recordId)->firstOrFail();
        abort_if($record->is_arsip, 422, 'Data yang sudah diarsipkan tidak dapat diedit.');
        abort_if($this->academicRecordIsUsed($resource, $recordId), 409, 'Data sudah dipakai pada catatan akademik dan tidak dapat diubah.');

        $rules = match ($resource) {
            'courses' => [
                'kode_matkul' => ['required', 'string', 'max:20'],
                'nama_matkul' => ['required', 'string', 'max:120'],
                'sks' => ['required', 'integer', 'min:1', 'max:12'],
                'semester_paket' => ['required', 'integer', 'min:1', 'max:14'],
                'jenis' => ['required', 'in:Wajib,Pilihan'],
            ],
            'rooms' => [
                'kode_ruangan' => ['required', 'string', 'max:20'],
                'nama_ruangan' => ['required', 'string', 'max:80'],
                'gedung' => ['required', 'string', 'max:80'],
                'kapasitas' => ['required', 'integer', 'min:1', 'max:1000'],
            ],
            'classes' => [
                'id_matkul' => ['required', 'integer'],
                'id_dosen' => ['required', 'integer'],
                'id_tahun_akademik' => ['required', 'integer'],
                'id_ruangan' => ['required', 'integer'],
                'nama_kelas' => ['required', 'string', 'max:10'],
                'hari' => ['required', 'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu'],
                'jam_mulai' => ['required', 'date_format:H:i'],
                'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
                'kuota' => ['required', 'integer', 'min:1', 'max:1000'],
            ],
            'years' => [
                'kode_tahun' => ['required', 'string', 'max:30'],
                'nama_tahun' => ['required', 'string', 'max:20'],
                'semester' => ['required', 'in:Ganjil,Genap,Antara'],
                'tgl_mulai_krs' => ['required', 'date'],
                'tgl_selesai_krs' => ['required', 'date', 'after_or_equal:tgl_mulai_krs'],
            ],
        };
        $validated = $request->validate($rules);

        if ($resource === 'courses') {
            abort_if(
                $this->collection($table)->where('kode_matkul', $validated['kode_matkul'])->where($idField, '!=', $recordId)->exists(),
                422,
                'Kode mata kuliah sudah digunakan.',
            );
            $validated['sks'] = (int) $validated['sks'];
            $validated['semester_paket'] = (int) $validated['semester_paket'];
        } elseif ($resource === 'rooms') {
            abort_if(
                $this->collection($table)->where('kode_ruangan', $validated['kode_ruangan'])->where($idField, '!=', $recordId)->exists(),
                422,
                'Kode ruangan sudah digunakan.',
            );
            $validated['kapasitas'] = (int) $validated['kapasitas'];
        } elseif ($resource === 'classes') {
            foreach ([
                ['mata_kuliah', 'id_matkul', $validated['id_matkul']],
                ['dosen', 'id_dosen', $validated['id_dosen']],
                ['tahun_akademik', 'id_tahun_akademik', $validated['id_tahun_akademik']],
                ['ruangan', 'id_ruangan', $validated['id_ruangan']],
            ] as [$relatedTable, $relatedId, $relatedValue]) {
                $related = $this->collection($relatedTable)->where($relatedId, (int) $relatedValue)->firstOrFail();
                abort_if($related->is_arsip || ($relatedTable === 'dosen' && $related->status_aktif !== 'aktif'), 422, 'Kelas harus menggunakan data akademik yang aktif.');
            }
            $validated['id_matkul'] = (int) $validated['id_matkul'];
            $validated['id_dosen'] = (int) $validated['id_dosen'];
            $validated['id_tahun_akademik'] = (int) $validated['id_tahun_akademik'];
            $validated['id_ruangan'] = (int) $validated['id_ruangan'];
            $validated['kuota'] = (int) $validated['kuota'];
            $room = $this->collection('ruangan')->where('id_ruangan', $validated['id_ruangan'])->firstOrFail();
            abort_if($validated['kuota'] > (int) $room->kapasitas, 422, 'Kuota kelas melebihi kapasitas ruangan.');
            $otherClasses = $this->collection('kelas_perkuliahan')
                ->where('id_tahun_akademik', $validated['id_tahun_akademik'])
                ->where('id_kelas', '!=', $recordId)
                ->get();
            abort_if(
                $otherClasses->contains(fn (AcademicRecord $class) => (int) $class->id_matkul === $validated['id_matkul']
                    && mb_strtolower((string) $class->nama_kelas) === mb_strtolower($validated['nama_kelas'])),
                409,
                'Nama kelas untuk mata kuliah dan tahun akademik tersebut sudah digunakan.',
            );
            $overlap = $otherClasses->first(fn (AcademicRecord $class) => ! $class->is_arsip
                && $class->hari === $validated['hari']
                && $validated['jam_mulai'] < $class->jam_selesai
                && $validated['jam_selesai'] > $class->jam_mulai
                && ((int) $class->id_dosen === $validated['id_dosen'] || (int) $class->id_ruangan === $validated['id_ruangan']));
            abort_if($overlap, 409, 'Jadwal dosen atau ruangan bertabrakan dengan kelas lain.');
        } else {
            abort_if(
                $this->collection($table)->where('kode_tahun', $validated['kode_tahun'])->where($idField, '!=', $recordId)->exists(),
                422,
                'Kode tahun akademik sudah digunakan.',
            );
        }

        $record->fill($validated);
        $record->save();

        return response()->json(['message' => 'Data akademik berhasil diperbarui.', 'record' => $record]);
    }

    public function archiveAcademicRecord(string $resource, int $recordId): JsonResponse
    {
        [$table, $idField] = $this->academicResource($resource);
        $record = $this->collection($table)->where($idField, $recordId)->firstOrFail();
        abort_if($record->is_arsip, 409, 'Data akademik sudah diarsipkan.');

        if ($resource === 'years') {
            abort_if($record->is_aktif, 409, 'Periode aktif tidak dapat diarsipkan. Aktifkan periode pengganti terlebih dahulu.');
            $pendingKrs = $this->collection('krs')->where('id_tahun_akademik', $recordId)->where('status_persetujuan', 'pending')->exists();
            abort_if($pendingKrs, 409, 'Periode masih memiliki pengajuan KRS yang menunggu keputusan.');
        } elseif (in_array($resource, ['courses', 'rooms'], true)) {
            $field = $resource === 'courses' ? 'id_matkul' : 'id_ruangan';
            $activeYearIds = $this->collection('tahun_akademik')->where('is_aktif', true)->pluck('id_tahun_akademik')->all();
            $inUse = $activeYearIds !== [] && $this->collection('kelas_perkuliahan')
                ->where($field, $recordId)
                ->whereIn('id_tahun_akademik', $activeYearIds)
                ->where('is_arsip', '!=', true)
                ->exists();
            abort_if($inUse, 409, 'Data masih digunakan pada penawaran kelas periode aktif.');
        } elseif ($resource === 'classes') {
            $activeKrsIds = $this->collection('krs')->whereIn('status_persetujuan', ['pending', 'disetujui'])->pluck('id_krs')->all();
            $hasActiveEnrollment = $activeKrsIds !== [] && $this->collection('krs_detail')
                ->where('id_kelas', $recordId)
                ->whereIn('id_krs', $activeKrsIds)
                ->exists();
            abort_if($hasActiveEnrollment, 409, 'Kelas masih digunakan oleh KRS yang menunggu atau sudah disetujui.');
        }

        $record->is_arsip = true;
        $record->save();

        return response()->json(['message' => 'Data akademik berhasil diarsipkan.']);
    }

    public function createClass(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_matkul' => ['required', 'integer'],
            'id_dosen' => ['required', 'integer'],
            'id_tahun_akademik' => ['required', 'integer'],
            'id_ruangan' => ['required', 'integer'],
            'nama_kelas' => ['required', 'string', 'max:10'],
            'hari' => ['required', 'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'kuota' => ['required', 'integer', 'min:1', 'max:1000'],
        ]);
        $course = $this->collection('mata_kuliah')->where('id_matkul', $validated['id_matkul'])->firstOrFail();
        abort_if($course->is_arsip, 422, 'Mata kuliah yang diarsipkan tidak dapat ditawarkan.');
        $lecturer = $this->collection('dosen')
            ->where('id_dosen', $validated['id_dosen'])
            ->where('status_aktif', 'aktif')
            ->firstOrFail();
        $year = $this->collection('tahun_akademik')
            ->where('id_tahun_akademik', $validated['id_tahun_akademik'])
            ->firstOrFail();
        abort_if($year->is_arsip, 422, 'Tahun akademik yang diarsipkan tidak dapat digunakan.');
        $room = $this->collection('ruangan')->where('id_ruangan', $validated['id_ruangan'])->firstOrFail();
        abort_if($room->is_arsip, 422, 'Ruangan yang diarsipkan tidak dapat digunakan.');
        abort_if((int) $validated['kuota'] > (int) $room->kapasitas, 422, 'Kuota kelas melebihi kapasitas ruangan.');

        $classes = $this->collection('kelas_perkuliahan')
            ->where('id_tahun_akademik', $year->id_tahun_akademik)
            ->get();
        abort_if(
            $classes->contains(fn (AcademicRecord $class) => (int) $class->id_matkul === (int) $course->id_matkul
                && mb_strtolower((string) $class->nama_kelas) === mb_strtolower($validated['nama_kelas'])),
            409,
            'Nama kelas untuk mata kuliah dan tahun akademik tersebut sudah digunakan.',
        );

        $overlap = $classes->first(fn (AcademicRecord $class) => ! $class->is_arsip
            && $class->hari === $validated['hari']
            && $validated['jam_mulai'] < $class->jam_selesai
            && $validated['jam_selesai'] > $class->jam_mulai
            && ((int) $class->id_dosen === (int) $lecturer->id_dosen || (int) $class->id_ruangan === (int) $room->id_ruangan));
        if ($overlap) {
            abort(
                409,
                (int) $overlap->id_dosen === (int) $lecturer->id_dosen
                    ? 'Jadwal dosen bertabrakan dengan kelas lain.'
                    : 'Ruangan sudah digunakan pada jadwal tersebut.',
            );
        }

        $class = $this->collection('kelas_perkuliahan');
        $class->create([
            'id_kelas' => ((int) $class->max('id_kelas')) + 1,
            ...$validated,
            'id_matkul' => (int) $validated['id_matkul'],
            'id_dosen' => (int) $validated['id_dosen'],
            'id_tahun_akademik' => (int) $validated['id_tahun_akademik'],
            'id_ruangan' => (int) $validated['id_ruangan'],
            'kuota' => (int) $validated['kuota'],
        ]);

        return response()->json(['message' => 'Kelas perkuliahan berhasil ditambahkan.'], 201);
    }

    public function createClassBatch(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_matkul' => ['required', 'integer'],
            'id_tahun_akademik' => ['required', 'integer'],
            'classes' => ['required', 'array', 'min:1', 'max:20'],
            'classes.*.id_dosen' => ['required', 'integer'],
            'classes.*.id_ruangan' => ['required', 'integer'],
            'classes.*.nama_kelas' => ['required', 'string', 'max:10'],
            'classes.*.hari' => ['required', 'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu'],
            'classes.*.jam_mulai' => ['required', 'date_format:H:i'],
            'classes.*.jam_selesai' => ['required', 'date_format:H:i'],
            'classes.*.kuota' => ['required', 'integer', 'min:1', 'max:1000'],
        ]);

        $course = $this->collection('mata_kuliah')->where('id_matkul', $validated['id_matkul'])->firstOrFail();
        abort_if($course->is_arsip, 422, 'Mata kuliah yang diarsipkan tidak dapat ditawarkan.');
        $year = $this->collection('tahun_akademik')->where('id_tahun_akademik', $validated['id_tahun_akademik'])->firstOrFail();
        abort_if($year->is_arsip, 422, 'Tahun akademik yang diarsipkan tidak dapat digunakan.');

        $rows = collect($validated['classes'])->map(fn (array $row) => [
            ...$row,
            'id_dosen' => (int) $row['id_dosen'],
            'id_ruangan' => (int) $row['id_ruangan'],
            'nama_kelas' => trim($row['nama_kelas']),
            'kuota' => (int) $row['kuota'],
        ])->values();
        abort_if($rows->contains(fn (array $row) => $row['nama_kelas'] === ''), 422, 'Nama kelas wajib diisi.');
        $lecturers = $this->collection('dosen')
            ->whereIn('id_dosen', $rows->pluck('id_dosen')->unique()->all())
            ->get()
            ->keyBy('id_dosen');
        $rooms = $this->collection('ruangan')
            ->whereIn('id_ruangan', $rows->pluck('id_ruangan')->unique()->all())
            ->get()
            ->keyBy('id_ruangan');

        foreach ($rows as $row) {
            $lecturer = $lecturers->get($row['id_dosen']);
            abort_unless($lecturer && $lecturer->status_aktif === 'aktif', 422, 'Pilih dosen pengampu yang aktif.');
            $room = $rooms->get($row['id_ruangan']);
            abort_unless($room && ! $room->is_arsip, 422, 'Pilih ruangan yang aktif.');
            abort_if($row['kuota'] > (int) $room->kapasitas, 422, 'Kuota kelas melebihi kapasitas ruangan.');
            abort_if($row['jam_selesai'] <= $row['jam_mulai'], 422, 'Jam selesai harus setelah jam mulai.');
        }

        $existingClasses = $this->collection('kelas_perkuliahan')
            ->where('id_tahun_akademik', $year->id_tahun_akademik)
            ->get();
        $existingSchedules = collect($existingClasses
            ->filter(fn (AcademicRecord $class) => ! $class->is_arsip)
            ->map(fn (AcademicRecord $class) => [
                'id_dosen' => (int) $class->id_dosen,
                'id_ruangan' => (int) $class->id_ruangan,
                'hari' => $class->hari,
                'jam_mulai' => $class->jam_mulai,
                'jam_selesai' => $class->jam_selesai,
            ])
            ->all());
        $classNames = [];
        $overlaps = static fn (array $left, array $right): bool => $left['hari'] === $right['hari']
            && $left['jam_mulai'] < $right['jam_selesai']
            && $left['jam_selesai'] > $right['jam_mulai']
            && ($left['id_dosen'] === $right['id_dosen'] || $left['id_ruangan'] === $right['id_ruangan']);

        foreach ($rows as $index => $row) {
            $normalizedName = mb_strtolower($row['nama_kelas']);
            abort_if(
                in_array($normalizedName, $classNames, true)
                    || $existingClasses->contains(fn (AcademicRecord $class) => (int) $class->id_matkul === (int) $course->id_matkul
                        && mb_strtolower((string) $class->nama_kelas) === $normalizedName),
                409,
                "Nama kelas {$row['nama_kelas']} untuk mata kuliah dan tahun akademik tersebut sudah digunakan.",
            );
            $classNames[] = $normalizedName;

            $conflict = $existingSchedules
                ->merge($rows->take($index))
                ->first(fn (array $other) => $overlaps($row, $other));
            abort_if($conflict, 409, 'Jadwal dosen atau ruangan bertabrakan dengan kelas lain dalam penawaran ini.');
        }

        $classes = $this->collection('kelas_perkuliahan');
        $nextId = ((int) $classes->max('id_kelas')) + 1;
        $created = [];
        foreach ($rows as $index => $row) {
            $created[] = $classes->create([
                'id_kelas' => $nextId + $index,
                'id_matkul' => (int) $course->id_matkul,
                'id_dosen' => $row['id_dosen'],
                'id_tahun_akademik' => (int) $year->id_tahun_akademik,
                'id_ruangan' => $row['id_ruangan'],
                'nama_kelas' => $row['nama_kelas'],
                'hari' => $row['hari'],
                'jam_mulai' => $row['jam_mulai'],
                'jam_selesai' => $row['jam_selesai'],
                'kuota' => $row['kuota'],
            ]);
        }

        return response()->json([
            'message' => count($created).' kelas berhasil ditambahkan untuk '.$course->nama_matkul.'.',
            'created_count' => count($created),
            'classes' => $created,
        ], 201);
    }

    private function academicResource(string $resource): array
    {
        return match ($resource) {
            'courses' => ['mata_kuliah', 'id_matkul'],
            'rooms' => ['ruangan', 'id_ruangan'],
            'classes' => ['kelas_perkuliahan', 'id_kelas'],
            'years' => ['tahun_akademik', 'id_tahun_akademik'],
            default => abort(404, 'Jenis data akademik tidak ditemukan.'),
        };
    }

    private function academicRecordIsUsed(string $resource, int $recordId): bool
    {
        return match ($resource) {
            'courses' => $this->collection('kelas_perkuliahan')->where('id_matkul', $recordId)->exists(),
            'rooms' => $this->collection('kelas_perkuliahan')->where('id_ruangan', $recordId)->exists()
                || $this->collection('sidang_yudisium')->where('id_ruangan', $recordId)->exists(),
            'classes' => $this->collection('krs_detail')->where('id_kelas', $recordId)->exists()
                || $this->collection('pertemuan_kuliah')->where('id_kelas', $recordId)->exists(),
            'years' => $this->collection('krs')->where('id_tahun_akademik', $recordId)->exists()
                || $this->collection('tagihan_kuliah')->where('id_tahun_akademik', $recordId)->exists(),
        };
    }
}
