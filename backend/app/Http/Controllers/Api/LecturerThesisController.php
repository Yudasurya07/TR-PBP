<?php

namespace App\Http\Controllers\Api;

use App\Models\AcademicRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LecturerThesisController extends AcademicRecordApiController
{
    public function thesis(Request $request): JsonResponse
    {
        $lecturer = $this->lecturerFor($request);
        $projects = $this->collection('tugas_akhir')
            ->where(function ($query) use ($lecturer) {
                $query->where('id_dosen_pembimbing_1', $lecturer->id_dosen)
                    ->orWhere('id_dosen_pembimbing_2', $lecturer->id_dosen);
            })
            ->orderByDesc('id_tugas_akhir')
            ->get();
        $students = $this->collection('mahasiswa')
            ->whereIn('id_mahasiswa', $projects->pluck('id_mahasiswa')->all())
            ->get()
            ->keyBy('id_mahasiswa');
        $consultations = $this->collection('bimbingan_ta')
            ->whereIn('id_tugas_akhir', $projects->pluck('id_tugas_akhir')->all())
            ->where('id_dosen', $lecturer->id_dosen)
            ->orderByDesc('tgl_bimbingan')
            ->get()
            ->groupBy('id_tugas_akhir');
        $defenses = $projects->isNotEmpty()
            ? $this->collection('sidang_yudisium')->whereIn('id_tugas_akhir', $projects->pluck('id_tugas_akhir')->all())->get()->keyBy('id_tugas_akhir')
            : collect();
        $rooms = $defenses->isNotEmpty()
            ? $this->collection('ruangan')->whereIn('id_ruangan', $defenses->pluck('id_ruangan')->filter()->unique()->all())->get()->keyBy('id_ruangan')
            : collect();

        return response()->json(['projects' => $projects->map(function (AcademicRecord $project) use ($students, $consultations, $defenses, $rooms) {
            $student = $students->get($project->id_mahasiswa);
            $defense = $defenses->get($project->id_tugas_akhir);
            $room = $defense?->id_ruangan ? $rooms->get($defense->id_ruangan) : null;

            return [
                ...$project->toArray(),
                'student' => $student ? [
                    'nim' => $student->nim,
                    'nama_lengkap' => $student->nama_lengkap,
                ] : null,
                'consultations' => $consultations->get($project->id_tugas_akhir, collect())->values(),
                'defense' => $defense ? [
                    ...$defense->toArray(),
                    'nama_ruangan' => $room?->nama_ruangan,
                ] : null,
            ];
        })->values()]);
    }

    public function addConsultation(Request $request, int $projectId): JsonResponse
    {
        $validated = $request->validate([
            'tgl_bimbingan' => ['required', 'date'],
            'catatan_revisi' => ['required', 'string', 'max:2000'],
            'status_acc' => ['required', 'in:revisi,acc'],
        ]);
        $project = $this->supervisedProject($request, $projectId);
        $lecturer = $this->lecturerFor($request);
        $consultations = $this->collection('bimbingan_ta');
        $consultations->create([
            'id_bimbingan' => ((int) $consultations->max('id_bimbingan')) + 1,
            'id_tugas_akhir' => $project->id_tugas_akhir,
            'id_dosen' => $lecturer->id_dosen,
            ...$validated,
        ]);

        return response()->json(['message' => 'Catatan bimbingan berhasil disimpan.'], 201);
    }

    public function updateStatus(Request $request, int $projectId): JsonResponse
    {
        $validated = $request->validate([
            'status_ta' => ['required', 'in:pengajuan,bimbingan,siap_sidang,selesai'],
        ]);
        $project = $this->supervisedProject($request, $projectId);
        $project->status_ta = $validated['status_ta'];
        $project->save();

        return response()->json([
            'message' => 'Status tugas akhir berhasil diperbarui.',
            'status_ta' => $project->status_ta,
        ]);
    }

    public function updateDefense(Request $request, int $projectId): JsonResponse
    {
        $validated = $request->validate([
            'nilai_sidang' => ['required', 'numeric', 'min:0', 'max:100'],
            'status_kelulusan' => ['required', 'in:lulus,lulus_revisi,tidak_lulus'],
        ]);
        $project = $this->supervisedProject($request, $projectId);
        $defense = $this->collection('sidang_yudisium')->where('id_tugas_akhir', $project->id_tugas_akhir)->first();
        abort_unless($defense, 404, 'Jadwal sidang untuk tugas akhir ini belum ditetapkan oleh admin.');

        $defense->nilai_sidang = (float) $validated['nilai_sidang'];
        $defense->status_kelulusan = $validated['status_kelulusan'];
        $defense->save();

        if (in_array($validated['status_kelulusan'], ['lulus', 'lulus_revisi'], true)) {
            $project->status_ta = 'selesai';
            $project->save();
        }

        return response()->json(['message' => 'Nilai dan hasil sidang berhasil disimpan.']);
    }

    private function supervisedProject(Request $request, int $projectId): AcademicRecord
    {
        $lecturer = $this->lecturerFor($request);

        return $this->collection('tugas_akhir')
            ->where('id_tugas_akhir', $projectId)
            ->where(function ($query) use ($lecturer) {
                $query->where('id_dosen_pembimbing_1', $lecturer->id_dosen)
                    ->orWhere('id_dosen_pembimbing_2', $lecturer->id_dosen);
            })
            ->firstOrFail();
    }
}
