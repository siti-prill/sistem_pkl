<?php

namespace App\Imports;

use App\Models\Siswa;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\WithChunkReading;

class SiswaImport implements ToCollection, WithHeadingRow, SkipsEmptyRows, WithChunkReading
{
    public int $success = 0;
    public int $skipped = 0;

    public function collection(Collection $rows): void
    {
        $emails = $rows->map(fn($r) => trim((string) ($r['email'] ?? '')))->filter()->unique()->values();
        $nises  = $rows->map(fn($r) => trim((string) ($r['nis'] ?? '')))->filter()->unique()->values();

        $existingEmails = $emails->isEmpty() ? collect() : User::whereIn('email', $emails)->pluck('email')->flip();
        $existingNis    = $nises->isEmpty() ? collect() : Siswa::whereIn('nis', $nises)->pluck('nis')->flip();

        foreach ($rows as $row) {
            $nis   = trim((string) ($row['nis'] ?? ''));
            $nama  = trim((string) ($row['nama_siswa'] ?? ''));
            $email = trim((string) ($row['email'] ?? ''));

            if ($nis === '' || $nama === '' || $email === '') {
                $this->skipped++;
                continue;
            }

            if (isset($existingEmails[$email]) || isset($existingNis[$nis])) {
                $this->skipped++;
                continue;
            }

            $password = trim((string) ($row['password'] ?? 'password')) ?: 'password';

            $user = User::create([
                'name'     => $nama,
                'email'    => $email,
                'password' => Hash::make($password),
            ]);
            $user->forceFill(['role' => 'siswa'])->save();

            Siswa::create([
                'user_id'    => $user->id,
                'nis'        => $nis,
                'nama_siswa' => $nama,
                'jurusan'    => $row['jurusan'] ?? 'XII RPL',
                'no_telepon' => $row['no_telepon'] ?? null,
                'alamat'     => $row['alamat'] ?? null,
            ]);

            $existingEmails[$email] = true;
            $existingNis[$nis] = true;
            $this->success++;
        }
    }

    public function chunkSize(): int
    {
        return 200;
    }
}
