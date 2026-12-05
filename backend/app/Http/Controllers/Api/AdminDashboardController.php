<?php

namespace App\Http\Controllers\Api;

use App\Models\AcademicRecord;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminDashboardController extends AcademicRecordApiController
{
    public function dashboard(): JsonResponse
    {
        $users = $this->collection('users');
        $year = $this->collection('tahun_akademik')->where('is_aktif', true)->first();

        return response()->json([
            'counts' => [
                'mahasiswa' => $users->where('role', 'mahasiswa')->count(),
                'dosen' => $users->where('role', 'dosen')->count(),
                'akun_nonaktif' => $users->where('is_active', false)->count(),
                'cuti_pending' => $this->collection('pengajuan_cuti')->where('status_persetujuan', 'pending')->count(),
                'krs_pending' => $this->collection('krs')->where('status_persetujuan', 'pending')->count(),
                'pembayaran_pending' => $this->collection('pembayaran')->whereIn('status_verifikasi', ['pending', 'pending_gateway'])->count(),
            ],
            'academic_year' => $year,
        ]);
    }

    public function accounts(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:10', 'max:100'],
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', 'in:all,mahasiswa,dosen,admin'],
        ]);
        $users = $this->collection('users')->orderByDesc('id_user')->get();
        $userIds = $users->pluck('id_user')->all();
        $students = $this->collection('mahasiswa')->whereIn('id_user', $userIds)->get()->keyBy('id_user');
        $lecturers = $this->collection('dosen')->whereIn('id_user', $userIds)->get()->keyBy('id_user');
        $admins = $this->collection('admin')->whereIn('id_user', $userIds)->get()->keyBy('id_user');

        $search = Str::lower(trim((string) ($validated['search'] ?? '')));
        $role = $validated['role'] ?? 'all';
        $accounts = $users->map(function (AcademicRecord $user) use ($students, $lecturers, $admins) {
            $profile = match ($user->role) {
                'mahasiswa' => $students->get($user->id_user),
                'dosen' => $lecturers->get($user->id_user),
                'admin' => $admins->get($user->id_user),
                default => null,
            };

            return [
                'id_user' => $user->id_user,
                'username' => $user->username,
                'email' => $user->email,
                'role' => $user->role,
                'is_active' => (bool) $user->is_active,
                'nama_lengkap' => $profile?->nama_lengkap,
                'student_profile' => $user->role === 'mahasiswa' && $profile ? [
                    'id_mahasiswa' => $profile->id_mahasiswa,
                    'id_prodi' => $profile->id_prodi,
                    'id_dosen_wali' => $profile->id_dosen_wali,
                    'angkatan' => $profile->angkatan,
                    'jenis_kelamin' => $profile->jenis_kelamin,
                    'alamat' => $profile->alamat,
                    'no_hp' => $profile->no_hp,
                ] : null,
            ];
        })->filter(function (array $account) use ($role, $search) {
            if ($role !== 'all' && $account['role'] !== $role) {
                return false;
            }

            return $search === ''
                || Str::contains(Str::lower(implode(' ', [
                    $account['nama_lengkap'] ?? '',
                    $account['username'],
                    $account['email'],
                ])), $search);
        })->values();

        $perPage = (int) ($validated['per_page'] ?? 25);
        $total = $accounts->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min((int) ($validated['page'] ?? 1), $lastPage);

        return response()->json([
            'data' => $accounts->slice(($page - 1) * $perPage, $perPage)->values(),
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => $lastPage,
            ],
        ]);
    }

    public function updateAccount(Request $request, int $userId): JsonResponse
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);
        $currentUser = $request->attributes->get('academic_user');
        $account = $this->collection('users')->where('id_user', $userId)->firstOrFail();
        $active = filter_var($validated['is_active'], FILTER_VALIDATE_BOOLEAN);
        $before = ['is_active' => (bool) $account->is_active];

        abort_if(
            (int) $currentUser->id_user === $userId && ! $active,
            422,
            'Akun yang sedang digunakan tidak dapat dinonaktifkan.',
        );

        if ($account->role === 'admin' && ! $active && $account->is_active) {
            abort_if(
                $this->collection('users')->where('role', 'admin')->where('is_active', true)->count() <= 1,
                422,
                'Akun administrator aktif terakhir tidak dapat dinonaktifkan.',
            );
        }

        $account->is_active = $active;
        $account->save();
        app(AuditLogger::class)->record($request, 'updated', 'users', $userId, $before, ['is_active' => $active]);

        return response()->json(['message' => 'Status akun berhasil diperbarui.']);
    }
}
