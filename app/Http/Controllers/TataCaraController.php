<?php

namespace App\Http\Controllers;

use App\Models\TataCara;
use Illuminate\Http\Request;

class TataCaraController extends Controller
{
    // Semua yang login bisa lihat
    public function index()
    {
        $tataCaras = TataCara::latest()->get();
        return view('tata-cara.index', compact('tataCaras'));
    }

    // CUMA ADMIN — paste link
    public function store(Request $request)
    {
        $request->validate([
            'nama_file'  => 'required|string|max:255',
            'link_drive' => 'required|url',
        ], [
            'nama_file.required'  => 'Nama file wajib diisi!',
            'link_drive.required' => 'Link Drive wajib diisi!',
            'link_drive.url'      => 'Link-nya harus valid, contoh https://drive.google.com/...',
        ]);

        TataCara::create($request->only('nama_file', 'link_drive'));

        return back()->with('success', 'File tata cara berhasil ditambahkan!');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'nama_file'  => 'required|string|max:255',
            'link_drive' => 'required|url',
        ]);

        TataCara::findOrFail($id)->update($request->only('nama_file', 'link_drive'));
        return back()->with('success', 'File tata cara berhasil diupdate!');
    }

    public function destroy($id)
    {
        TataCara::findOrFail($id)->delete();
        return back()->with('success', 'File tata cara berhasil dihapus!');
    }
}
