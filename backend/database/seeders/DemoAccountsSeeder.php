<?php

namespace Database\Seeders;

use App\Models\AcademicRecord;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoAccountsSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $this->put('users', 'id_user', 1, [
            'username' => 'admin',
            'email' => 'admin@siasat.ac.id',
            'password_hash' => Hash::make('admin12345'),
            'role' => 'admin',
            'is_active' => true,
        ]);
        $this->put('users', 'id_user', 3, [
            'username' => 'dosen',
            'email' => 'aditya.pratama@kampus.ac.id',
            'password_hash' => Hash::make('dosen12345'),
            'role' => 'dosen',
            'is_active' => true,
        ]);
        $this->put('users', 'id_user', 4, [
            'username' => '2310101002',
            'email' => 'bima.aditya@kampus.ac.id',
            'password_hash' => Hash::make('password'),
            'role' => 'mahasiswa',
            'is_active' => true,
        ]);

        $this->put('admin', 'id_admin', 1, [
            'id_user' => 1,
            'nip_admin' => '198901012020011001',
            'nama_lengkap' => 'Rina Kusumawardani',
            'jabatan' => 'Administrator Akademik',
            'no_hp' => '081234567890',
        ]);
        $this->put('dosen', 'id_dosen', 1, [
            'id_user' => 3,
            'id_prodi' => 1,
            'nidn' => '0415088802',
            'nip' => '198808152015041002',
            'nama_lengkap' => 'Aditya Pratama',
            'gelar_depan' => '',
            'gelar_belakang' => 'S.Kom., M.Kom.',
            'no_hp' => '081298765432',
            'status_aktif' => 'aktif',
        ]);
        $this->put('mahasiswa', 'id_mahasiswa', 2, [
            'id_user' => 4,
            'id_prodi' => 1,
            'id_dosen_wali' => 1,
            'nim' => '2310101002',
            'nama_lengkap' => 'Bima Aditya',
            'angkatan' => 2023,
            'jenis_kelamin' => 'L',
            'alamat' => 'Bandung, Jawa Barat',
            'no_hp' => '081234567892',
            'status_mahasiswa' => 'aktif',
        ]);

        $activeYear = $this->collection('tahun_akademik')->where('is_aktif', true)->first();
        if ($activeYear) {
            $activeYear->tgl_mulai_krs = now()->subDay()->toDateString();
            $activeYear->tgl_selesai_krs = now()->addDays(30)->toDateString();
            $activeYear->save();
        }
    }

    private function put(string $collection, string $key, int $id, array $attributes): void
    {
        $record = $this->collection($collection)->firstOrNew([$key => $id]);
        $record->fill([$key => $id, ...$attributes]);
        $record->save();
    }

    private function collection(string $name): AcademicRecord
    {
        return (new AcademicRecord)->setTable($name);
    }
}
