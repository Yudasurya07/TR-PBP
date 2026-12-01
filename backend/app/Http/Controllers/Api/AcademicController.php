<?php

namespace App\Http\Controllers\Api;

use App\Models\AcademicRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AcademicController extends AcademicRecordApiController
{
    public function resources(): JsonResponse
    {
        return response()->json(collect(config('academic.resources'))->map(
            fn (array $resource, string $key) => ['key' => $key, 'label' => $resource['label']]
        )->values());
    }

    public function records(Request $request, string $resource): JsonResponse
    {
        abort_unless(isset(config('academic.resources')[$resource]), 404, 'Data akademik tidak ditemukan.');

        $query = $this->collection($resource)->newQuery();
        $user = $request->attributes->get('academic_user');

        if ($user->role === 'mahasiswa') {
            $student = $this->collection('mahasiswa')->where('id_user', $user->id_user)->first();
            abort_unless($student, 404, 'Profil mahasiswa belum tersedia.');
            $studentId = $student->id_mahasiswa;
            $studentKrsIds = $this->collection('krs')->where('id_mahasiswa', $studentId)->pluck('id_krs')->all();
            $studentDetailIds = $studentKrsIds
                ? $this->collection('krs_detail')->whereIn('id_krs', $studentKrsIds)->pluck('id_krs_detail')->all()
                : [];
            $studentClassIds = $studentKrsIds
                ? $this->collection('krs_detail')->whereIn('id_krs', $studentKrsIds)->pluck('id_kelas')->all()
                : [];
            $studentInvoiceIds = $this->collection('tagihan_kuliah')
                ->where('id_mahasiswa', $studentId)->pluck('id_tagihan')->all();
            $studentProjectIds = $this->collection('tugas_akhir')
                ->where('id_mahasiswa', $studentId)->pluck('id_tugas_akhir')->all();

            match ($resource) {
                'users' => $query->where('id_user', $user->id_user),
                'mahasiswa', 'admin' => $query->where('id_user', $user->id_user),
                'krs' => $query->where('id_mahasiswa', $studentId),
                'krs_detail', 'perubahan_krs' => $query->whereIn('id_krs', $studentKrsIds),
                'nilai' => $query->whereIn('id_krs_detail', $studentDetailIds),
                'presensi' => $query->where('id_mahasiswa', $studentId),
                'kelas_perkuliahan' => $query->whereIn('id_kelas', $studentClassIds),
                'pertemuan_kuliah' => $query->whereIn('id_kelas', $studentClassIds),
                'tagihan_kuliah' => $query->where('id_mahasiswa', $studentId),
                'pembayaran' => $query->whereIn('id_tagihan', $studentInvoiceIds),
                'pengajuan_cuti' => $query->where('id_mahasiswa', $studentId),
                'tugas_akhir' => $query->where('id_mahasiswa', $studentId),
                'bimbingan_ta', 'sidang_yudisium' => $query->whereIn('id_tugas_akhir', $studentProjectIds),
                'fakultas', 'prodi', 'dosen', 'mata_kuliah', 'tahun_akademik', 'ruangan', 'mengampu' => $query,
                default => abort(403, 'Anda tidak memiliki akses ke data ini.'),
            };
        } elseif ($user->role !== 'admin') {
            return response()->json(['message' => 'Anda tidak memiliki akses ke data ini.'], 403);
        }

        $records = $query->orderBy(config("academic.resources.$resource.id"))->limit(100)->get();

        if ($resource === 'users') {
            $records->each(fn (AcademicRecord $record) => $record->makeHidden(['password_hash']));
        }

        return response()->json($records);
    }
}
