<?php

namespace App\Http\Controllers\Api;

use App\Models\AcademicRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminThesisDefenseController extends AcademicRecordApiController
{
    public function index(): JsonResponse
    {
        $projects = $this->collection('tugas_akhir')->orderByDesc('id_tugas_akhir')->limit(100)->get();
        $students = $projects->isNotEmpty()
            ? $this->collection('mahasiswa')->whereIn('id_mahasiswa', $projects->pluck('id_mahasiswa')->unique()->all())->get()->keyBy('id_mahasiswa')
            : collect();
        $lecturers = $this->collection('dosen')->get()->keyBy('id_dosen');
        $defenses = $projects->isNotEmpty()
            ? $this->collection('sidang_yudisium')->whereIn('id_tugas_akhir', $projects->pluck('id_tugas_akhir')->all())->get()->keyBy('id_tugas_akhir')
            : collect();
        $rooms = $this->collection('ruangan')->orderBy('nama_ruangan')->get();
        $availableRooms = $rooms->reject(fn (AcademicRecord $room) => (bool) $room->is_arsip)->values();
        $roomsById = $rooms->keyBy('id_ruangan');

        return response()->json([
            'rooms' => $availableRooms,
            'projects' => $projects->map(function (AcademicRecord $project) use ($students, $lecturers, $defenses, $roomsById) {
                $student = $students->get($project->id_mahasiswa);
                $advisor = $lecturers->get($project->id_dosen_pembimbing_1);
                $defense = $defenses->get($project->id_tugas_akhir);
                $room = $defense?->id_ruangan ? $roomsById->get($defense->id_ruangan) : null;

                return [
                    ...$project->toArray(),
                    'student' => $student ? ['nim' => $student->nim, 'nama_lengkap' => $student->nama_lengkap] : null,
                    'advisor' => $advisor?->nama_lengkap,
                    'defense' => $defense ? [
                        ...$defense->toArray(),
                        'nama_ruangan' => $room?->nama_ruangan,
                    ] : null,
                ];
            })->values(),
        ]);
    }

    public function upsert(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_tugas_akhir' => ['required', 'integer'],
            'id_ruangan' => ['required', 'integer'],
            'tgl_sidang' => ['required', 'date'],
            'nilai_sidang' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'status_kelulusan' => ['nullable', 'in:terjadwal,lulus,lulus_revisi,tidak_lulus'],
            'no_sk_yudisium' => ['nullable', 'string', 'max:80'],
            'tgl_yudisium' => ['nullable', 'date'],
        ]);

        $project = $this->collection('tugas_akhir')->where('id_tugas_akhir', (int) $validated['id_tugas_akhir'])->firstOrFail();
        $room = $this->collection('ruangan')->where('id_ruangan', (int) $validated['id_ruangan'])->firstOrFail();
        abort_if($room->is_arsip, 422, 'Ruangan yang diarsipkan tidak dapat digunakan untuk sidang.');

        $defenses = $this->collection('sidang_yudisium');
        $defense = $defenses->where('id_tugas_akhir', $project->id_tugas_akhir)->first();

        if (! $defense) {
            $defense = $defenses->newInstance();
            $defense->id_sidang = ((int) $defenses->max('id_sidang')) + 1;
            $defense->id_tugas_akhir = $project->id_tugas_akhir;
        }

        $defense->fill([
            'id_ruangan' => (int) $validated['id_ruangan'],
            'tgl_sidang' => $validated['tgl_sidang'],
            'nilai_sidang' => isset($validated['nilai_sidang']) && $validated['nilai_sidang'] !== '' ? (float) $validated['nilai_sidang'] : null,
            'status_kelulusan' => $validated['status_kelulusan'] ?? 'terjadwal',
            'no_sk_yudisium' => trim((string) ($validated['no_sk_yudisium'] ?? '')) ?: null,
            'tgl_yudisium' => $validated['tgl_yudisium'] ?? null,
        ]);
        $defense->save();

        if (in_array($defense->status_kelulusan, ['lulus', 'lulus_revisi'], true) && $project->status_ta !== 'selesai') {
            $project->status_ta = 'selesai';
            $project->save();
        }

        return response()->json([
            'message' => 'Jadwal sidang dan yudisium berhasil disimpan.',
            'defense' => $defense,
        ]);
    }
}
