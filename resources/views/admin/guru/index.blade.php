@extends('layouts.app')

@section('title', 'Data Guru')

@section('content')
    <div class="animate-fadeIn">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 dark:text-white">
                    <i class="fas fa-chalkboard-teacher mr-2 text-indigo-500"></i> Data Guru
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Kelola data guru pembimbing PKL</p>
            </div>

            <div class="flex items-center gap-2 mt-3 sm:mt-0">
                <form action="{{ route('admin.guru.import') }}" method="POST" enctype="multipart/form-data"
                    class="flex items-center gap-2">
                    @csrf
                    <input type="file" name="file" accept=".xlsx,.xls,.csv" required class="form-input text-sm">
                    <button type="submit" class="btn-info whitespace-nowrap"><i class="fas fa-file-import mr-1"></i>
                        Import</button>
                </form>
                <a href="{{ route('admin.import.template', 'guru') }}" class="btn-danger whitespace-nowrap"><i
                        class="fas fa-download mr-1"></i> Template</a>
                <a href="{{ route('admin.guru.create') }}" class="btn-primary">
                    <i class="fas fa-plus mr-2"></i> Tambah Guru
                </a>
            </div>
        </div>

        <!-- Search & Filter -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-4 mb-6">
            <form method="GET" action="{{ route('admin.guru.index') }}" class="flex flex-col sm:flex-row gap-6">
                <div class="flex-1">
                    <div class="relative">
                        <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                        <input type="text" name="search" value="{{ is_array(request('search')) ? '' : request('search') }}"
                            placeholder="Cari nama guru, NIP, atau email..." class="form-input pl-10">
                    </div>
                </div>
                <button type="submit" class="btn-primary whitespace-nowrap">
                    <i class="fas fa-search mr-1"></i> Cari
                </button>

                @if (request('search'))
                    <a href="{{ route('admin.guru.index') }}" class="btn-danger whitespace-nowrap">
                        <i class="fas fa-times mr-2"></i> Reset
                    </a>
                @endif
            </form>
        </div>

        <!-- Table -->
        <form id="bulk-delete-form" action="{{ route('admin.guru.bulk-destroy') }}" method="POST"
            onsubmit="return confirm('Hapus data guru yang dipilih? Data yang punya penempatan PKL akan dilewati.');">
            @csrf
            @method('DELETE')
        </form>

        <div class="table-container">
            <div class="p-4 border-b border-gray-200 dark:border-gray-700 flex flex-wrap items-center justify-between gap-3">
                <div class="text-sm text-gray-500 dark:text-gray-400">
                    Pilih data lalu klik <span class="font-semibold">Hapus Terpilih</span> untuk menghapus sekaligus.
                </div>
                <button type="submit" form="bulk-delete-form" class="btn-danger">
                    <i class="fas fa-trash mr-2"></i> Hapus Terpilih
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="table-header text-center" style="width: 44px;">
                                <input type="checkbox" id="select-all-guru" class="rounded border-gray-300">
                            </th>
                            <th class="table-header">No</th>
                            <th class="table-header">NIP</th>
                            <th class="table-header">Nama Guru</th>
                            <th class="table-header">Email</th>
                            <th class="table-header">No Telepon</th>
                            <th class="table-header text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse($gurus as $index => $guru)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                                <td class="table-cell text-center">
                                    <input type="checkbox" name="ids[]" value="{{ $guru->id }}" form="bulk-delete-form"
                                        class="row-check-guru rounded border-gray-300">
                                </td>
                                <td class="table-cell">{{ $gurus->firstItem() + $index }}</td>
                                <td class="table-cell font-medium">{{ $guru->nip }}</td>
                                <td class="table-cell">{{ $guru->nama_guru }}</td>
                                <td class="table-cell">{{ $guru->user->email }}</td>
                                <td class="table-cell">{{ $guru->no_telepon ?? '-' }}</td>
                                <td class="table-cell text-center">
                                    <div class="flex justify-center gap-2">
                                        <a href="{{ route('admin.guru.show', $guru) }}" class="btn-info btn-sm">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="{{ route('admin.guru.edit', $guru) }}" class="btn-warning btn-sm">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form action="{{ route('admin.guru.destroy', $guru) }}" method="POST"
                                            class="inline" onsubmit="return confirmDelete(event)">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-danger btn-sm">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-8 text-gray-500 dark:text-gray-400">
                                    <i class="fas fa-inbox text-4xl mb-2 block"></i>
                                    Tidak ada data guru
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-4 border-t border-gray-200 dark:border-gray-700">
                {{ $gurus->withQueryString()->links() }}
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const selectAll = document.getElementById('select-all-guru');
            const checks = () => Array.from(document.querySelectorAll('.row-check-guru'));
            if (!selectAll) return;
            selectAll.addEventListener('change', function () {
                checks().forEach(cb => cb.checked = selectAll.checked);
            });
            checks().forEach(cb => cb.addEventListener('change', function () {
                const items = checks();
                selectAll.checked = items.length > 0 && items.every(i => i.checked);
            }));
        });
    </script>
@endsection
