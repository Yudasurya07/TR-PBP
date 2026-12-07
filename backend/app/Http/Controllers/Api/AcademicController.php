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
            switch ($resource) {
                case 'users':
                case 'mahasiswa':
                case 'admin':
                    $query->where('id_user', $user->id_user);
                    break;
                case 'krs':
                case 'presensi':
                case 'tagihan_kuliah':
                case 'pengajuan_cuti':
                case 'tugas_akhir':
                    $query->where('id_mahasiswa', $studentId);
                    break;
                case 'krs_detail':
                case 'perubahan_krs':
                case 'nilai':
                case 'kelas_perkuliahan':
                case 'pertemuan_kuliah':
                    $studentKrsIds = $this->collection('krs')
                        ->where('id_mahasiswa', $studentId)
                        ->pluck('id_krs')
                        ->all();

                    if ($resource === 'krs_detail' || $resource === 'perubahan_krs') {
                        $query->whereIn('id_krs', $studentKrsIds);
                    } else {
                        $details = $studentKrsIds
                            ? $this->collection('krs_detail')->whereIn('id_krs', $studentKrsIds)
                            : null;

                        if ($resource === 'nilai') {
                            $detailIds = $details?->pluck('id_krs_detail')->all() ?? [];
                            $query->whereIn('id_krs_detail', $detailIds);
                        } else {
                            $classIds = $details?->pluck('id_kelas')->all() ?? [];
                            $query->whereIn('id_kelas', $classIds);
                        }
                    }
                    break;
                case 'pembayaran':
                    $invoiceIds = $this->collection('tagihan_kuliah')
                        ->where('id_mahasiswa', $studentId)
                        ->pluck('id_tagihan')
                        ->all();
                    $query->whereIn('id_tagihan', $invoiceIds);
                    break;
                case 'bimbingan_ta':
                case 'sidang_yudisium':
                    $projectIds = $this->collection('tugas_akhir')
                        ->where('id_mahasiswa', $studentId)
                        ->pluck('id_tugas_akhir')
                        ->all();
                    $query->whereIn('id_tugas_akhir', $projectIds);
                    break;
                case 'fakultas':
                case 'prodi':
                case 'dosen':
                case 'mata_kuliah':
                case 'tahun_akademik':
                case 'ruangan':
                case 'mengampu':
                    break;
                default:
                    abort(403, 'Anda tidak memiliki akses ke data ini.');
            }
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
