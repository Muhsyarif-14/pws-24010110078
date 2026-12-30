<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Province;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Dedoc\Scramble\Attributes\QueryParameter;
use Dedoc\Scramble\Attributes\Response;

class CityController extends Controller
{
    /**
     * Menampilkan seluruh data kota/kabupaten.
     *
     * Dapat diakses oleh semua pengguna yang sudah login
     * (Admin, Operator, dan User).
     */
    #[QueryParameter(
        'page',
        description: 'Nomor halaman data kota/kabupaten yang ingin ditampilkan.',
        type: 'int',
        default: 1
    )]
    public function index()
    {
        return City::with('province')
            ->orderBy('code')
            ->paginate(10);
    }

    /**
     * Menampilkan daftar kota/kabupaten berdasarkan provinsi.
     *
     * Dapat diakses oleh semua pengguna yang sudah login
     * (Admin, Operator, dan User).
     */
    #[QueryParameter(
        'page',
        description: 'Nomor halaman data kota/kabupaten yang ingin ditampilkan.',
        type: 'int',
        default: 1
    )]
    public function byProvince(string $province)
    {
        $province = Province::findOrFail($province);

        return $province->cities()
            ->orderBy('code')
            ->paginate(10);
    }

    /**
     * Menambahkan data kota/kabupaten baru.
     *
     * Hanya dapat dilakukan oleh Admin dan Operator.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'province_id' => [
                'required',
                'integer',
                Rule::exists('provinces', 'id')->whereNull('deleted_at')
            ],
            'code' => 'required|string|max:10|unique:cities,code',
            'name' => 'required|string|max:100',
        ]);

        $city = City::create($validated);

        return response()->json([
            'data' => $city->load('province')
        ], 201);
    }

    /**
     * Menampilkan detail kota/kabupaten berdasarkan ID.
     *
     * Dapat diakses oleh semua pengguna yang sudah login
     * (Admin, Operator, dan User).
     */
    public function show(string $id)
    {
        $city = City::with('province')->findOrFail($id);

        return response()->json([
            'data' => $city
        ]);
    }

    /**
     * Memperbarui data kota/kabupaten berdasarkan ID.
     *
     * Hanya dapat dilakukan oleh Admin dan Operator.
     */
    public function update(Request $request, string $id)
    {
        $city = City::findOrFail($id);

        $required = $request->isMethod('patch')
            ? ['sometimes', 'required']
            : ['required'];

        $validated = $request->validate([
            'province_id' => [
                ...$required,
                'integer',
                Rule::exists('provinces', 'id')->whereNull('deleted_at')
            ],
            'code' => [
                ...$required,
                'string',
                'max:10',
                Rule::unique('cities', 'code')->ignore($city->id)
            ],
            'name' => [
                ...$required,
                'string',
                'max:100'
            ],
        ]);

        $city->update($validated);

        return response()->json([
            'data' => $city->load('province')
        ]);
    }

    /**
     * Menghapus data kota/kabupaten berdasarkan ID.
     *
     * Hanya dapat dilakukan oleh Admin dan Operator.
     * Penghapusan ditolak dengan HTTP 409 jika kota masih memiliki kecamatan.
     */
    #[Response(409, 'Penghapusan ditolak karena kota/kabupaten masih memiliki kecamatan.')]
    public function destroy(string $id)
    {
        $city = City::findOrFail($id);

        if ($city->districts()->exists()) {
            return response()->json([
                'message' => 'City still has districts.'
            ], 409);
        }

        $city->delete();

        return response()->noContent();
    }

    /**
     * Memulihkan data kota/kabupaten yang telah dihapus.
     *
     * Hanya dapat dilakukan oleh Admin.
     * Pemulihan ditolak dengan HTTP 409 jika provinsi induk masih terhapus.
     */
    #[Response(404, 'Data kota/kabupaten yang dihapus tidak ditemukan.')]
    #[Response(409, 'Pemulihan ditolak karena provinsi induk masih terhapus.')]
    public function restore(int $id)
    {
        $city = City::onlyTrashed()->findOrFail($id);

        $province = $city->province()->withTrashed()->first();

        if ($province && $province->trashed()) {
            return response()->json([
                'message' => 'Province is deleted.'
            ], 409);
        }

        $city->restore();

        return response()->json([
            'data' => $city->load('province')
        ]);
    }
}
