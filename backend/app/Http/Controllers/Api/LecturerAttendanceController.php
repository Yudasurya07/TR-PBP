<?php

namespace App\Http\Controllers\Api;

use App\Models\AcademicRecord;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LecturerAttendanceController extends AcademicRecordApiController
{
    public function createMeeting(Request $request, int $classId): JsonResponse
    {
        $validated = $request->validate([
            'pertemuan_ke' => ['required', 'integer', 'min:1', 'max:32'],
            'tanggal' => ['required', 'date'],
            'materi_pembahasan' => ['required', 'string', 'max:500'],
            'metode' => ['required', 'in:Luring,Daring,Hybrid'],
        ]);
        $lecturer = $this->lecturerFor($request);
        $class = $this->collection('kelas_perkuliahan')
            ->where('id_kelas', $classId)
            ->where('id_dosen', $lecturer->id_dosen)
            ->firstOrFail();
        abort_if(
            $this->collection('pertemuan_kuliah')
                ->where('id_kelas', $class->id_kelas)
                ->where('pertemuan_ke', $validated['pertemuan_ke'])
                ->exists(),
            409,
            'Nomor pertemuan tersebut sudah digunakan untuk kelas ini.',
        );

        $meeting = $this->collection('pertemuan_kuliah');
        $meeting->create([
            'id_pertemuan' => ((int) $meeting->max('id_pertemuan')) + 1,
            'id_kelas' => $class->id_kelas,
            ...$validated,
            'pertemuan_ke' => (int) $validated['pertemuan_ke'],
        ]);

        return response()->json(['message' => 'Pertemuan berhasil dicatat.'], 201);
    }

    public function saveAttendance(Request $request, int $meetingId): JsonResponse
    {
        $validated = $request->validate([
            'attendance' => ['required', 'array', 'min:1'],
            'attendance.*.id_mahasiswa' => ['required', 'integer', 'distinct'],
            'attendance.*.status_kehadiran' => ['required', 'in:Hadir,Izin,Sakit,Alpa'],
            'attendance.*.keterangan' => ['nullable', 'string', 'max:255'],
        ]);
        $lecturer = $this->lecturerFor($request);
        $meeting = $this->collection('pertemuan_kuliah')->where('id_pertemuan', $meetingId)->firstOrFail();
        $class = $this->collection('kelas_perkuliahan')
            ->where('id_kelas', $meeting->id_kelas)
            ->where('id_dosen', $lecturer->id_dosen)
            ->firstOrFail();
        $approvedKrs = $this->collection('krs')->where('status_persetujuan', 'disetujui')->get()->keyBy('id_krs');
        $eligibleStudentIds = $this->collection('krs_detail')
            ->where('id_kelas', $class->id_kelas)
            ->get()
            ->filter(fn (AcademicRecord $detail) => $approvedKrs->has($detail->id_krs))
            ->map(fn (AcademicRecord $detail) => $approvedKrs->get($detail->id_krs)?->id_mahasiswa)
            ->filter()
            ->unique()
            ->values()
            ->all();
        $submittedStudentIds = collect($validated['attendance'])->pluck('id_mahasiswa')->all();
        abort_if(
            array_diff($submittedStudentIds, $eligibleStudentIds) !== [],
            422,
            'Daftar presensi berisi mahasiswa yang tidak terdaftar pada kelas ini.',
        );

        $records = $this->collection('presensi');
        $nextId = ((int) $records->max('id_presensi')) + 1;
        foreach ($validated['attendance'] as $entry) {
            $record = $records->where('id_pertemuan', $meetingId)
                ->where('id_mahasiswa', $entry['id_mahasiswa'])
                ->first();

            if (! $record) {
                $record = $records->newInstance();
                $record->id_presensi = $nextId++;
                $record->id_pertemuan = $meetingId;
                $record->id_mahasiswa = $entry['id_mahasiswa'];
            }

            $before = [
                'status_kehadiran' => $record->status_kehadiran,
                'keterangan' => $record->keterangan,
            ];
            $record->status_kehadiran = $entry['status_kehadiran'];
            $record->keterangan = trim((string) ($entry['keterangan'] ?? ''));
            $record->save();
            app(AuditLogger::class)->record($request, 'saved', 'presensi', $record->id_presensi, $before, [
                'status_kehadiran' => $record->status_kehadiran,
                'keterangan' => $record->keterangan,
                'id_pertemuan' => $record->id_pertemuan,
                'id_mahasiswa' => $record->id_mahasiswa,
            ]);
        }

        return response()->json(['message' => 'Presensi berhasil disimpan.']);
    }
}
