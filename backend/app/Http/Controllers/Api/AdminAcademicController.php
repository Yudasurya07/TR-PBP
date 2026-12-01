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
        $year->is_aktif = true;
        $year->save();
        $years->where('id_tahun_akademik', '!=', $yearId)->update(['is_aktif' => false]);

        return response()->json(['message' => "Periode {$year->nama_tahun} ({$year->semester}) kini aktif."]);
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
        $lecturer = $this->collection('dosen')
            ->where('id_dosen', $validated['id_dosen'])
            ->where('status_aktif', 'aktif')
            ->firstOrFail();
        $year = $this->collection('tahun_akademik')
            ->where('id_tahun_akademik', $validated['id_tahun_akademik'])
            ->firstOrFail();
        $room = $this->collection('ruangan')->where('id_ruangan', $validated['id_ruangan'])->firstOrFail();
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

        $overlap = $classes->first(fn (AcademicRecord $class) => $class->hari === $validated['hari']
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
}
