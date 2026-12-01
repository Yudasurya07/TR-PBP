<?php

namespace App\Http\Controllers;

use App\Models\AcademicRecord;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AcademicDocumentController extends Controller
{
    public function downloadKrs(Request $request, int $krsId): Response
    {
        [$student, $krs, $year, $faculty, $rows] = $this->resolveKrsContext($request, $krsId);

        return $this->renderPdf(
            'documents.krs',
            compact('student', 'krs', 'year', 'faculty', 'rows'),
            Str::slug("krs-{$student->nim}-{$year?->nama_tahun}-{$year?->semester}").'.pdf',
        );
    }

    public function downloadKhs(Request $request, int $krsId): Response
    {
        [$student, $krs, $year, $faculty, $rows] = $this->resolveKrsContext($request, $krsId);

        $weighted = 0.0;
        $gradedSks = 0;
        foreach ($rows as $row) {
            if ($row['grade'] && $row['grade']->bobot_mutu !== null) {
                $weighted += $row['sks'] * (float) $row['grade']->bobot_mutu;
                $gradedSks += $row['sks'];
            }
        }
        $ips = $gradedSks > 0 ? round($weighted / $gradedSks, 2) : null;

        return $this->renderPdf(
            'documents.khs',
            compact('student', 'krs', 'year', 'faculty', 'rows', 'ips'),
            Str::slug("khs-{$student->nim}-{$year?->nama_tahun}-{$year?->semester}").'.pdf',
        );
    }

    private function resolveKrsContext(Request $request, int $krsId): array
    {
        $user = $request->attributes->get('academic_user');
        abort_unless($user?->role === 'mahasiswa', 403, 'Dokumen akademik hanya tersedia untuk mahasiswa.');

        $student = $this->collection('mahasiswa')->where('id_user', $user->id_user)->firstOrFail();
        $krs = $this->collection('krs')
            ->where('id_krs', $krsId)
            ->where('id_mahasiswa', $student->id_mahasiswa)
            ->firstOrFail();

        $year = $this->collection('tahun_akademik')->where('id_tahun_akademik', $krs->id_tahun_akademik)->first();
        $faculty = $this->collection('prodi')->where('id_prodi', $student->id_prodi)->first();
        $details = $this->collection('krs_detail')->where('id_krs', $krs->id_krs)->get();
        $classes = $details->isNotEmpty()
            ? $this->collection('kelas_perkuliahan')->whereIn('id_kelas', $details->pluck('id_kelas')->unique()->all())->get()->keyBy('id_kelas')
            : collect();
        $courses = $classes->isNotEmpty()
            ? $this->collection('mata_kuliah')->whereIn('id_matkul', $classes->pluck('id_matkul')->unique()->all())->get()->keyBy('id_matkul')
            : collect();
        $lecturers = $classes->isNotEmpty()
            ? $this->collection('dosen')->whereIn('id_dosen', $classes->pluck('id_dosen')->unique()->all())->get()->keyBy('id_dosen')
            : collect();
        $grades = $details->isNotEmpty()
            ? $this->collection('nilai')->whereIn('id_krs_detail', $details->pluck('id_krs_detail')->all())->get()->keyBy('id_krs_detail')
            : collect();

        $rows = $details->map(function (AcademicRecord $detail) use ($classes, $courses, $lecturers, $grades) {
            $class = $classes->get($detail->id_kelas);
            $course = $class ? $courses->get($class->id_matkul) : null;
            $lecturer = $class ? $lecturers->get($class->id_dosen) : null;

            return [
                'kode_matkul' => $course?->kode_matkul ?? '—',
                'nama_matkul' => $course?->nama_matkul ?? 'Mata kuliah',
                'sks' => (int) ($course?->sks ?? 0),
                'nama_kelas' => $class?->nama_kelas ?? '—',
                'jadwal' => $class ? "{$class->hari}, {$class->jam_mulai}–{$class->jam_selesai}" : '—',
                'dosen' => $lecturer?->nama_lengkap ?? '—',
                'grade' => $grades->get($detail->id_krs_detail),
            ];
        })->values();

        return [$student, $krs, $year, $faculty, $rows];
    }

    private function renderPdf(string $view, array $data, string $filename): Response
    {
        $pdf = new Dompdf(['isRemoteEnabled' => false]);
        $pdf->loadHtml(view($view, $data)->render(), 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    private function collection(string $name): AcademicRecord
    {
        return (new AcademicRecord)->setTable($name);
    }
}
