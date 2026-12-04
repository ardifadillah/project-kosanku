<?php

namespace App\Http\Controllers;

use App\Models\Informasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InformasiController extends Controller
{
    public function index(): View
    {
        $informasis = Informasi::with('user')
            ->latest()
            ->paginate(10);

        $totalInformasi = Informasi::count();
        $totalTerbit = Informasi::where('is_published', true)->count();
        $totalDraft = Informasi::where('is_published', false)->count();

        return view('admin.informasi.index', compact(
            'informasis',
            'totalInformasi',
            'totalTerbit',
            'totalDraft'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);
        $data['user_id'] = auth()->id();
        $data['is_published'] = $request->boolean('is_published');

        if ($data['is_published'] && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        Informasi::create($data);

        return redirect()
            ->route('admin.informasi.index')
            ->with('success', 'Informasi berhasil ditambahkan.');
    }

    public function update(Request $request, Informasi $informasi): RedirectResponse
    {
        $data = $this->validasi($request);
        $data['is_published'] = $request->boolean('is_published');

        if ($data['is_published'] && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        if (! $data['is_published']) {
            $data['published_at'] = null;
        }

        $informasi->update($data);

        return redirect()
            ->route('admin.informasi.index')
            ->with('success', 'Informasi berhasil diperbarui.');
    }

    public function destroy(Informasi $informasi): RedirectResponse
    {
        $informasi->delete();

        return redirect()
            ->route('admin.informasi.index')
            ->with('success', 'Informasi berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validasi(Request $request): array
    {
        return $request->validate([
            'judul' => 'required|string|max:255',
            'kategori' => 'nullable|string|max:100',
            'isi' => 'required|string',
            'published_at' => 'nullable|date',
        ]);
    }
}
