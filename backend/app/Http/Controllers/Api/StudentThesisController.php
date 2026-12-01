<?php

namespace App\Http\Controllers\Api;

use App\Models\AcademicRecord;
use App\Services\AcademicEligibilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentThesisController extends AcademicRecordApiController
{
    public function options(Request $request, AcademicEligibilityService $eligibilityService): JsonResponse
    {
        $student = $this->studentFor($request, 'Pengajuan tugas akhir hanya tersedia untuk mahasiswa.');
        $eligibility = $eligibilityService->thesisEligibility($student);
        $lecturers = $this->collection('dosen')
            ->orderBy('nama_lengkap')
            ->get()
            ->filter(fn (AcademicRecord $lecturer) => ($lecturer->status_aktif ?? 'aktif') === 'aktif')
            ->map(fn (AcademicRecord $lecturer) => [
                'id_dosen' => $lecturer->id_dosen,
                'nama_lengkap' => trim(implode(' ', array_filter([
                    $lecturer->gelar_depan,
                    $lecturer->nama_lengkap,
                    $lecturer->gelar_belakang,
                ]))),
            ])
            ->values();

        return response()->json([
            'eligibility' => $eligibility,
            'lecturers' => $lecturers,
        ]);
    }

    public function store(Request $request, AcademicEligibilityService $eligibilityService): JsonResponse
    {
        $validated = $request->validate([
            'judul_ta' => ['required', 'string', 'min:10', 'max:255'],
            'id_dosen_pembimbing_1' => ['required', 'integer'],
            'id_dosen_pembimbing_2' => ['nullable', 'integer', 'different:id_dosen_pembimbing_1'],
        ]);

        $student = $this->studentFor($request, 'Pengajuan tugas akhir hanya tersedia untuk mahasiswa.');
        $eligibility = $eligibilityService->thesisEligibility($student);
        abort_if($eligibility['has_project'], 409, 'Pengajuan tugas akhir sudah tercatat pada akun Anda.');
        abort_unless($eligibility['eligible'], 409, $eligibility['message']);

        $advisor1 = $this->collection('dosen')->where('id_dosen', (int) $validated['id_dosen_pembimbing_1'])->first();
        abort_unless($advisor1, 422, 'Dosen pembimbing 1 tidak ditemukan.');

        $advisor2Id = ! empty($validated['id_dosen_pembimbing_2']) ? (int) $validated['id_dosen_pembimbing_2'] : null;
        if ($advisor2Id !== null) {
            $advisor2 = $this->collection('dosen')->where('id_dosen', $advisor2Id)->first();
            abort_unless($advisor2, 422, 'Dosen pembimbing 2 tidak ditemukan.');
        }

        $activeYear = $this->collection('tahun_akademik')->where('is_aktif', true)->first();
        $collection = $this->collection('tugas_akhir');
        $nextId = ((int) $collection->max('id_tugas_akhir')) + 1;

        $project = $collection->create([
            'id_tugas_akhir' => $nextId,
            'id_mahasiswa' => $student->id_mahasiswa,
            'id_dosen_pembimbing_1' => $advisor1->id_dosen,
            'id_dosen_pembimbing_2' => $advisor2Id,
            'id_tahun_akademik' => $activeYear?->id_tahun_akademik,
            'judul_ta' => trim($validated['judul_ta']),
            'tgl_pengajuan' => now()->toDateString(),
            'status_ta' => 'pengajuan',
        ]);

        return response()->json([
            'message' => 'Pengajuan judul tugas akhir berhasil dikirim.',
            'project' => $project,
        ], 201);
    }
}
