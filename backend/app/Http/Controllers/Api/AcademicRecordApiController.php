<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AcademicRecord;
use Illuminate\Http\Request;

abstract class AcademicRecordApiController extends Controller
{
    protected function collection(string $name): AcademicRecord
    {
        return (new AcademicRecord)->setTable($name);
    }

    protected function lecturerFor(Request $request): AcademicRecord
    {
        $user = $request->attributes->get('academic_user');
        abort_unless($user->role === 'dosen', 403, 'Halaman ini hanya tersedia untuk dosen.');

        return $this->collection('dosen')->where('id_user', $user->id_user)->firstOrFail();
    }

    protected function studentFor(Request $request, string $forbiddenMessage = 'Halaman ini hanya tersedia untuk mahasiswa.'): AcademicRecord
    {
        $user = $request->attributes->get('academic_user');
        abort_unless($user?->role === 'mahasiswa', 403, $forbiddenMessage);

        $student = $this->collection('mahasiswa')->where('id_user', $user->id_user)->first();
        abort_unless($student, 404, 'Profil mahasiswa belum tersedia.');

        return $student;
    }
}
