<?php

namespace App\Http\Controllers;

use App\Models\RekeningAdmin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RekeningAdminController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_bank' => 'required|string|max:100',
            'nomor_rekening' => 'required|string|max:50',
            'atas_nama' => 'required|string|max:100',
        ]);

        RekeningAdmin::create([
            ...$data,
            'is_active' => true,
        ]);

        return redirect()
            ->route('admin.pembayaran.index')
            ->with('success', 'Rekening tujuan berhasil ditambahkan.');
    }

    public function update(Request $request, RekeningAdmin $rekeningAdmin): RedirectResponse
    {
        $data = $request->validate([
            'nama_bank' => 'required|string|max:100',
            'nomor_rekening' => 'required|string|max:50',
            'atas_nama' => 'required|string|max:100',
            'is_active' => 'nullable|boolean',
        ]);

        $rekeningAdmin->update([
            'nama_bank' => $data['nama_bank'],
            'nomor_rekening' => $data['nomor_rekening'],
            'atas_nama' => $data['atas_nama'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.pembayaran.index')
            ->with('success', 'Rekening tujuan berhasil diperbarui.');
    }

    public function destroy(RekeningAdmin $rekeningAdmin): RedirectResponse
    {
        $rekeningAdmin->delete();

        return redirect()
            ->route('admin.pembayaran.index')
            ->with('success', 'Rekening tujuan berhasil dihapus.');
    }
}
