<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ItemController extends Controller
{
    /**
     * GET /api/items?q=&status=&kategori=
     */
    public function index(Request $request): JsonResponse
    {
        $query = Barang::query();

        if (($q = trim((string) $request->query('q'))) !== '') {
            $query->where(function ($builder) use ($q): void {
                $builder->where('nama', 'like', "%{$q}%")
                    ->orWhere('kategori', 'like', "%{$q}%")
                    ->orWhere('lokasi', 'like', "%{$q}%")
                    ->orWhere('deskripsi', 'like', "%{$q}%");
            });
        }

        foreach (['status', 'kategori'] as $field) {
            if (($value = trim((string) $request->query($field))) !== '') {
                $query->where($field, $value);
            }
        }

        return response()->json([
            'data' => $query->latest('tanggal')->latest('id')->get()
                ->map(fn (Barang $barang): array => $this->present($barang))
                ->values(),
        ]);
    }

    /**
     * GET /api/items/{id}
     */
    public function show(int $id): JsonResponse
    {
        return response()->json(['data' => $this->present(Barang::findOrFail($id))]);
    }

    /**
     * POST /api/items — JSON atau multipart/form-data (FormData) dengan field foto.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatedData($request);

        if ($request->hasFile('foto')) {
            $validated['foto'] = $request->file('foto')->store('barang', 'public');
        }

        $barang = Barang::create($validated);

        return response()->json(['data' => $this->present($barang)], 201);
    }

    /**
     * PUT /api/items/{id} — dari FormData gunakan POST + field _method=PUT.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $barang = Barang::findOrFail($id);
        $validated = $this->validatedData($request);

        if ($request->hasFile('foto')) {
            $this->deletePhoto($barang);
            $validated['foto'] = $request->file('foto')->store('barang', 'public');
        }

        $barang->update($validated);

        return response()->json(['data' => $this->present($barang->refresh())]);
    }

    /**
     * DELETE /api/items/{id}
     */
    public function destroy(int $id): JsonResponse
    {
        $barang = Barang::findOrFail($id);
        $this->deletePhoto($barang);
        $barang->delete();

        return response()->json(['message' => 'Laporan barang berhasil dihapus.']);
    }

    private function deletePhoto(Barang $barang): void
    {
        if ($barang->foto && ! str_starts_with($barang->foto, 'data:image/')) {
            Storage::disk('public')->delete($barang->foto);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Barang $barang): array
    {
        $foto = $barang->foto;

        return [
            ...$barang->only([
                'id', 'nama', 'kategori', 'lokasi', 'jam', 'deskripsi', 'status',
                'nama_pelapor', 'telepon', 'penyimpanan', 'foto',
            ]),
            'tanggal' => $barang->tanggal?->toDateString(),
            'foto_url' => $foto === null
                ? null
                : (str_starts_with($foto, 'data:image/') ? $foto : url('storage/'.$foto)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'kategori' => ['required', 'string', 'max:100'],
            'lokasi' => ['required', 'string', 'max:255'],
            'tanggal' => ['required', 'date'],
            'jam' => ['nullable', 'date_format:H:i'],
            'deskripsi' => ['required', 'string', 'max:5000'],
            'status' => ['required', 'in:Hilang,Ditemukan'],
            'nama_pelapor' => ['required', 'string', 'max:255'],
            'telepon' => ['required', 'string', 'regex:/^(?:\+?62|0)8[0-9]{7,12}$/'],
            'penyimpanan' => ['nullable', 'string', 'max:255'],
            'foto' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:5120'],
        ]);
    }
}
