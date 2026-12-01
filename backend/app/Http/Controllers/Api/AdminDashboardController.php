<?php

namespace App\Http\Controllers\Api;

use App\Models\AcademicRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
                'pembayaran_pending' => $this->collection('pembayaran')->where('status_verifikasi', 'pending')->count(),
            ],
            'academic_year' => $year,
        ]);
    }

    public function accounts(): JsonResponse
    {
        $users = $this->collection('users')->orderBy('id_user')->limit(200)->get();
        $userIds = $users->pluck('id_user')->all();
        $students = $this->collection('mahasiswa')->whereIn('id_user', $userIds)->get()->keyBy('id_user');
        $lecturers = $this->collection('dosen')->whereIn('id_user', $userIds)->get()->keyBy('id_user');
        $admins = $this->collection('admin')->whereIn('id_user', $userIds)->get()->keyBy('id_user');

        return response()->json($users->map(function (AcademicRecord $user) use ($students, $lecturers, $admins) {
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
            ];
        })->values());
    }

    public function updateAccount(Request $request, int $userId): JsonResponse
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);
        $currentUser = $request->attributes->get('academic_user');
        $account = $this->collection('users')->where('id_user', $userId)->firstOrFail();
        $active = filter_var($validated['is_active'], FILTER_VALIDATE_BOOLEAN);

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

        return response()->json(['message' => 'Status akun berhasil diperbarui.']);
    }
}
