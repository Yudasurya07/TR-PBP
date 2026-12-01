<?php

namespace App\Http\Controllers\Api;

use App\Models\AcademicRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends AcademicRecordApiController
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->attributes->get('academic_user');
        $profile = $this->profileFor($user->role, (int) $user->id_user);

        return response()->json([
            'user' => $user->makeHidden(['password_hash'])->toArray(),
            'profile' => $profile?->toArray(),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->attributes->get('academic_user');
        $rules = [
            'email' => ['required', 'email', 'max:120'],
            'no_hp' => ['nullable', 'string', 'max:25'],
        ];
        if ($user->role === 'mahasiswa') {
            $rules['alamat'] = ['nullable', 'string', 'max:255'];
        }

        $validated = $request->validate($rules);

        $emailUsed = $this->collection('users')
            ->where('email', $validated['email'])
            ->where('id_user', '!=', $user->id_user)
            ->exists();
        abort_if($emailUsed, 422, 'Email sudah digunakan oleh akun lain.');

        $user->email = $validated['email'];
        $user->save();

        $profile = $this->profileFor($user->role, (int) $user->id_user);
        if ($profile) {
            $profile->no_hp = trim((string) ($validated['no_hp'] ?? '')) ?: null;
            if ($user->role === 'mahasiswa') {
                $profile->alamat = trim((string) ($validated['alamat'] ?? '')) ?: null;
            }
            $profile->save();
        }

        return response()->json([
            'message' => 'Profil akun berhasil diperbarui.',
            'user' => $user->makeHidden(['password_hash'])->toArray(),
            'profile' => $profile?->toArray(),
        ]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'max:255', 'confirmed'],
        ]);

        $user = $request->attributes->get('academic_user');
        abort_unless(
            Hash::check($validated['current_password'], $user->password_hash),
            422,
            'Kata sandi saat ini tidak sesuai.',
        );

        $user->password_hash = Hash::make($validated['password']);
        $user->save();

        return response()->json(['message' => 'Kata sandi berhasil diperbarui.']);
    }

    private function profileFor(string $role, int $userId): ?AcademicRecord
    {
        $table = match ($role) {
            'mahasiswa' => 'mahasiswa',
            'dosen' => 'dosen',
            'admin' => 'admin',
            default => null,
        };

        return $table ? $this->collection($table)->where('id_user', $userId)->first() : null;
    }
}
