<?php

namespace App\Imports;

use App\Models\Guru;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\WithChunkReading;

class GuruImport implements ToCollection, WithHeadingRow, SkipsEmptyRows, WithChunkReading
{
    public int $success = 0;
    public int $skipped = 0;

    public function collection(Collection $rows): void
    {
        $emails = $rows->map(fn($r) => trim((string) ($r['email'] ?? '')))->filter()->unique()->values();
        $nips   = $rows->map(fn($r) => trim((string) ($r['nip'] ?? '')))->filter()->unique()->values();

        $existingEmails = $emails->isEmpty() ? collect() : User::whereIn('email', $emails)->pluck('email')->flip();
        $existingNips   = $nips->isEmpty() ? collect() : Guru::whereIn('nip', $nips)->pluck('nip')->flip();

        foreach ($rows as $row) {
            $nip   = trim((string) ($row['nip'] ?? ''));
            $nama  = trim((string) ($row['nama_guru'] ?? ''));
            $email = trim((string) ($row['email'] ?? ''));

            if ($nip === '' || $nama === '' || $email === '') {
                $this->skipped++;
                continue;
            }

            if (isset($existingEmails[$email]) || isset($existingNips[$nip])) {
                $this->skipped++;
                continue;
            }

            $password = trim((string) ($row['password'] ?? 'password')) ?: 'password';

            $user = User::create([
                'name'     => $nama,
                'email'    => $email,
                'password' => Hash::make($password),
            ]);
            $user->forceFill(['role' => 'guru'])->save();

            Guru::create([
                'user_id'    => $user->id,
                'nip'        => $nip,
                'nama_guru'  => $nama,
                'no_telepon' => $row['no_telepon'] ?? null,
                'alamat'     => $row['alamat'] ?? null,
            ]);

            $existingEmails[$email] = true;
            $existingNips[$nip] = true;
            $this->success++;
        }
    }

    public function chunkSize(): int
    {
        return 200;
    }
}
