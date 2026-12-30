<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\District;
use App\Models\City;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Dedoc\Scramble\Attributes\QueryParameter;
use Dedoc\Scramble\Attributes\Response;

class DistrictController extends Controller
{
    /**
     * Menampilkan seluruh data kecamatan.
     *
     * Dapat diakses oleh semua pengguna yang sudah login
     * (Admin, Operator, dan User).
     */
    #[QueryParameter(
        'page',
        description: 'Nomor halaman data kecamatan yang ingin ditampilkan.',
        type: 'int',
        default: 1
    )]
    public function index()
    {
        return District::with('city')
            ->orderBy('code')
            ->paginate(10);
    }

    /**
     * Menampilkan daftar kecamatan berdasarkan kota/kabupaten.
     *
     * Dapat diakses oleh semua pengguna yang sudah login
     * (Admin, Operator, dan User).
     */
    #[QueryParameter(
        'page',
        description: 'Nomor halaman data kecamatan yang ingin ditampilkan.',
        type: 'int',
        default: 1
    )]
    public function byCity(string $city)
    {
        $city = City::findOrFail($city);

        return $city->districts()
            ->orderBy('code')
            ->paginate(10);
    }

    /**
     * Menambahkan data kecamatan baru.
     *
     * Hanya dapat dilakukan oleh Admin dan Operator.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'city_id' => [
                'required',
                'integer',
                Rule::exists('cities', 'id')->whereNull('deleted_at')
            ],
            'code' => 'required|string|max:10|unique:districts,code',
            'name' => 'required|string|max:100',
        ]);

        $district = District::create($validated);

        return response()->json([
            'data' => $district->load('city')
        ], 201);
    }

    /**
     * Menampilkan detail kecamatan berdasarkan ID.
     *
     * Dapat diakses oleh semua pengguna yang sudah login
     * (Admin, Operator, dan User).
     */
    public function show(string $id)
    {
        $district = District::with('city')->findOrFail($id);

        return response()->json([
            'data' => $district
        ]);
    }

    /**
     * Memperbarui data kecamatan berdasarkan ID.
     *
     * Hanya dapat dilakukan oleh Admin dan Operator.
     */
    public function update(Request $request, string $id)
    {
        $district = District::findOrFail($id);

        $required = $request->isMethod('patch')
            ? ['sometimes', 'required']
            : ['required'];

        $validated = $request->validate([
            'city_id' => [
                ...$required,
                'integer',
                Rule::exists('cities', 'id')->whereNull('deleted_at')
            ],
            'code' => [
                ...$required,
                'string',
                'max:10',
                Rule::unique('districts', 'code')->ignore($district->id)
            ],
            'name' => [
                ...$required,
                'string',
                'max:100'
            ],
        ]);

        $district->update($validated);

        return response()->json([
            'data' => $district->load('city')
        ]);
    }

    /**
     * Menghapus data kecamatan berdasarkan ID.
     *
     * Hanya dapat dilakukan oleh Admin dan Operator.
     */
    public function destroy(string $id)
    {
        $district = District::findOrFail($id);

        $district->delete();

        return response()->noContent();
    }

    /**
     * Memulihkan data kecamatan yang telah dihapus.
     *
     * Hanya dapat dilakukan oleh Admin.
     * Pemulihan ditolak dengan HTTP 409 jika kota induk masih terhapus.
     */
    #[Response(404, 'Data kecamatan yang dihapus tidak ditemukan.')]
    #[Response(409, 'Pemulihan ditolak karena kota/kabupaten induk masih terhapus.')]
    public function restore(int $id)
    {
        $district = District::onlyTrashed()->findOrFail($id);

        $city = $district->city()->withTrashed()->first();

        if ($city && $city->trashed()) {
            return response()->json([
                'message' => 'City is deleted.'
            ], 409);
        }

        $district->restore();

        return response()->json([
            'data' => $district->load('city')
        ]);
    }
}
