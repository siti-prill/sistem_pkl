<?php

namespace App\Imports;

use App\Models\Industri;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\WithChunkReading;

class IndustriImport implements ToCollection, WithHeadingRow, SkipsEmptyRows, WithChunkReading
{
    public int $success = 0;
    public int $skipped = 0;

    public function collection(Collection $rows): void
    {
        $emails = $rows->map(fn($r) => trim((string) ($r['email_login'] ?? '')))->filter()->unique()->values();
        $kodes  = $rows->map(fn($r) => trim((string) ($r['kode_perusahaan'] ?? '')))->filter()->unique()->values();

        $existingEmails = $emails->isEmpty() ? collect() : User::whereIn('email', $emails)->pluck('email')->flip();
        $existingKodes  = $kodes->isEmpty() ? collect() : Industri::whereIn('kode_perusahaan', $kodes)->pluck('kode_perusahaan')->flip();

        foreach ($rows as $row) {
            $kode       = trim((string) ($row['kode_perusahaan'] ?? ''));
            $nama       = trim((string) ($row['nama_perusahaan'] ?? ''));
            $emailLogin = trim((string) ($row['email_login'] ?? ''));

            if ($kode === '' || $nama === '' || $emailLogin === '') {
                $this->skipped++;
                continue;
            }

            if (isset($existingEmails[$emailLogin]) || isset($existingKodes[$kode])) {
                $this->skipped++;
                continue;
            }

            $password = trim((string) ($row['password'] ?? 'password')) ?: 'password';
            $kategori = trim((string) ($row['kategori'] ?? 'Semua')) ?: 'Semua';

            // Pastikan kategori valid agar tidak bentrok dengan validasi form
            if (!in_array($kategori, ['RPL', 'TKJ', 'DKV', 'PSPT', 'Semua'], true)) {
                $kategori = 'Semua';
            }

            $user = User::create([
                'name'     => $nama,
                'email'    => $emailLogin,
                'password' => Hash::make($password),
            ]);
            $user->forceFill(['role' => 'industri'])->save();

            Industri::create([
                'user_id'           => $user->id,
                'kode_perusahaan'   => $kode,
                'nama_perusahaan'   => $nama,
                'lokasi'            => $row['lokasi'] ?? null,
                'alamat'            => $row['alamat'] ?? null,
                'no_telepon'        => $row['no_telepon'] ?? null,
                'email'             => $row['email'] ?? null,
                'bidang_usaha'      => $row['bidang_usaha'] ?? null,
                'kategori'          => $kategori,
                'jurusan'           => $kategori,
                'penanggung_jawab'  => $row['penanggung_jawab'] ?? null,
                'kuota'             => (int) ($row['kuota'] ?? 1),
                'status'            => $row['status'] ?? 'aktif',
            ]);

            $existingEmails[$emailLogin] = true;
            $existingKodes[$kode] = true;
            $this->success++;
        }
    }

    public function chunkSize(): int
    {
        return 200;
    }
}
