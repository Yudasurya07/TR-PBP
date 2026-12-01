<?php

namespace App\Http\Controllers\Api;

use App\Models\AcademicRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminMasterController extends AcademicRecordApiController
{
    public function createAccount(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'in:mahasiswa,dosen,admin'],
            'username' => ['required', 'string', 'min:3', 'max:60'],
            'email' => ['required', 'email', 'max:120'],
            'password' => ['required', 'string', 'min:6', 'max:255'],
            'nama_lengkap' => ['required', 'string', 'max:120'],
            'no_hp' => ['nullable', 'string', 'max:25'],
            'id_prodi' => ['required_if:role,mahasiswa,dosen', 'nullable', 'integer'],
            'id_dosen_wali' => ['nullable', 'integer'],
            'angkatan' => ['required_if:role,mahasiswa', 'nullable', 'integer', 'min:2000', 'max:2100'],
            'jenis_kelamin' => ['nullable', 'in:L,P'],
            'nidn' => ['nullable', 'string', 'max:30'],
            'nip' => ['nullable', 'string', 'max:30'],
            'jabatan' => ['nullable', 'string', 'max:80'],
        ]);

        $users = $this->collection('users');
        abort_if($users->where('username', $validated['username'])->exists(), 422, 'Username sudah digunakan.');
        abort_if($users->where('email', $validated['email'])->exists(), 422, 'Email sudah digunakan.');

        if ($validated['role'] === 'mahasiswa') {
            abort_if(
                $this->collection('mahasiswa')->where('nim', $validated['username'])->exists(),
                422,
                'NIM sudah terdaftar pada data mahasiswa.',
            );
        }

        $userId = ((int) $users->max('id_user')) + 1;
        $user = $users->create([
            'id_user' => $userId,
            'username' => trim($validated['username']),
            'email' => trim($validated['email']),
            'password_hash' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'is_active' => true,
        ]);

        if ($validated['role'] === 'mahasiswa') {
            $students = $this->collection('mahasiswa');
            $students->create([
                'id_mahasiswa' => ((int) $students->max('id_mahasiswa')) + 1,
                'id_user' => $userId,
                'id_prodi' => (int) ($validated['id_prodi'] ?? 1),
                'id_dosen_wali' => ! empty($validated['id_dosen_wali']) ? (int) $validated['id_dosen_wali'] : null,
                'nim' => trim($validated['username']),
                'nama_lengkap' => trim($validated['nama_lengkap']),
                'angkatan' => (int) ($validated['angkatan'] ?? now()->year),
                'jenis_kelamin' => $validated['jenis_kelamin'] ?? 'L',
                'alamat' => null,
                'no_hp' => trim((string) ($validated['no_hp'] ?? '')) ?: null,
                'status_mahasiswa' => 'aktif',
            ]);
        } elseif ($validated['role'] === 'dosen') {
            $lecturers = $this->collection('dosen');
            $lecturers->create([
                'id_dosen' => ((int) $lecturers->max('id_dosen')) + 1,
                'id_user' => $userId,
                'id_prodi' => (int) ($validated['id_prodi'] ?? 1),
                'nidn' => trim((string) ($validated['nidn'] ?? '')) ?: null,
                'nip' => trim((string) ($validated['nip'] ?? '')) ?: null,
                'nama_lengkap' => trim($validated['nama_lengkap']),
                'gelar_depan' => '',
                'gelar_belakang' => '',
                'no_hp' => trim((string) ($validated['no_hp'] ?? '')) ?: null,
                'status_aktif' => 'aktif',
            ]);
        } else {
            $admins = $this->collection('admin');
            $admins->create([
                'id_admin' => ((int) $admins->max('id_admin')) + 1,
                'id_user' => $userId,
                'nip_admin' => trim((string) ($validated['nip'] ?? $validated['username'])),
                'nama_lengkap' => trim($validated['nama_lengkap']),
                'jabatan' => trim((string) ($validated['jabatan'] ?? '')) ?: 'Administrator Akademik',
                'no_hp' => trim((string) ($validated['no_hp'] ?? '')) ?: null,
            ]);
        }

        return response()->json([
            'message' => 'Akun pengguna baru berhasil dibuat.',
            'account' => [
                'id_user' => $user->id_user,
                'username' => $user->username,
                'email' => $user->email,
                'role' => $user->role,
                'is_active' => true,
                'nama_lengkap' => trim($validated['nama_lengkap']),
            ],
        ], 201);
    }

    public function createCourse(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kode_matkul' => ['required', 'string', 'max:20'],
            'nama_matkul' => ['required', 'string', 'max:120'],
            'sks' => ['required', 'integer', 'min:1', 'max:12'],
            'semester_paket' => ['required', 'integer', 'min:1', 'max:14'],
            'jenis' => ['required', 'in:Wajib,Pilihan'],
        ]);

        $courses = $this->collection('mata_kuliah');
        abort_if($courses->where('kode_matkul', $validated['kode_matkul'])->exists(), 422, 'Kode mata kuliah sudah digunakan.');

        $course = $courses->create([
            'id_matkul' => ((int) $courses->max('id_matkul')) + 1,
            'kode_matkul' => trim($validated['kode_matkul']),
            'nama_matkul' => trim($validated['nama_matkul']),
            'sks' => (int) $validated['sks'],
            'semester_paket' => (int) $validated['semester_paket'],
            'jenis' => $validated['jenis'],
        ]);

        return response()->json(['message' => 'Mata kuliah berhasil ditambahkan.', 'course' => $course], 201);
    }

    public function createRoom(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kode_ruangan' => ['required', 'string', 'max:20'],
            'nama_ruangan' => ['required', 'string', 'max:80'],
            'gedung' => ['required', 'string', 'max:80'],
            'kapasitas' => ['required', 'integer', 'min:1', 'max:1000'],
        ]);

        $rooms = $this->collection('ruangan');
        abort_if($rooms->where('kode_ruangan', $validated['kode_ruangan'])->exists(), 422, 'Kode ruangan sudah digunakan.');

        $room = $rooms->create([
            'id_ruangan' => ((int) $rooms->max('id_ruangan')) + 1,
            'kode_ruangan' => trim($validated['kode_ruangan']),
            'nama_ruangan' => trim($validated['nama_ruangan']),
            'gedung' => trim($validated['gedung']),
            'kapasitas' => (int) $validated['kapasitas'],
        ]);

        return response()->json(['message' => 'Ruangan berhasil ditambahkan.', 'room' => $room], 201);
    }

    public function invoices(): JsonResponse
    {
        $invoices = $this->collection('tagihan_kuliah')->orderByDesc('id_tagihan')->limit(100)->get();
        $students = $this->collection('mahasiswa')->orderBy('nim')->get();
        $studentsById = $students->keyBy('id_mahasiswa');
        $years = $this->collection('tahun_akademik')->orderByDesc('id_tahun_akademik')->get();
        $yearsById = $years->keyBy('id_tahun_akademik');

        return response()->json([
            'students' => $students->map(fn (AcademicRecord $s) => [
                'id_mahasiswa' => $s->id_mahasiswa,
                'nim' => $s->nim,
                'nama_lengkap' => $s->nama_lengkap,
                'status_mahasiswa' => $s->status_mahasiswa,
            ])->values(),
            'years' => $years,
            'invoices' => $invoices->map(function (AcademicRecord $invoice) use ($studentsById, $yearsById) {
                $student = $studentsById->get($invoice->id_mahasiswa);
                $year = $yearsById->get($invoice->id_tahun_akademik);

                return [
                    ...$invoice->toArray(),
                    'nim' => $student?->nim,
                    'nama_lengkap' => $student?->nama_lengkap,
                    'academic_year' => $year ? trim("{$year->nama_tahun} {$year->semester}") : null,
                ];
            })->values(),
        ]);
    }

    public function createInvoice(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'target' => ['required', 'in:single,all_active'],
            'id_mahasiswa' => ['required_if:target,single', 'nullable', 'integer'],
            'id_tahun_akademik' => ['required', 'integer'],
            'nominal_tagihan' => ['required', 'integer', 'min:1000'],
            'batas_pembayaran' => ['required', 'date'],
        ]);

        $year = $this->collection('tahun_akademik')->where('id_tahun_akademik', (int) $validated['id_tahun_akademik'])->firstOrFail();
        $targetStudents = $validated['target'] === 'all_active'
            ? $this->collection('mahasiswa')->where('status_mahasiswa', 'aktif')->get()
            : collect([$this->collection('mahasiswa')->where('id_mahasiswa', (int) $validated['id_mahasiswa'])->firstOrFail()]);

        $invoiceCollection = $this->collection('tagihan_kuliah');
        $nextId = ((int) $invoiceCollection->max('id_tagihan')) + 1;
        $created = 0;

        foreach ($targetStudents as $student) {
            $exists = $this->collection('tagihan_kuliah')
                ->where('id_mahasiswa', $student->id_mahasiswa)
                ->where('id_tahun_akademik', $year->id_tahun_akademik)
                ->exists();
            if ($exists) {
                continue;
            }

            $invoiceCollection->create([
                'id_tagihan' => $nextId,
                'id_mahasiswa' => $student->id_mahasiswa,
                'id_tahun_akademik' => $year->id_tahun_akademik,
                'no_invoice' => sprintf('INV/%s/%04d', now()->format('Y'), $nextId),
                'nominal_tagihan' => (int) $validated['nominal_tagihan'],
                'batas_pembayaran' => $validated['batas_pembayaran'],
                'status_bayar' => 'belum_lunas',
            ]);
            $nextId++;
            $created++;
        }

        abort_if($created === 0, 409, 'Tagihan untuk mahasiswa dan tahun akademik tersebut sudah diterbitkan.');

        return response()->json([
            'message' => "{$created} tagihan kuliah berhasil diterbitkan.",
        ], 201);
    }
}
