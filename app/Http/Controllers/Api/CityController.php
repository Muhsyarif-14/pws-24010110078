<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Province;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CityController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return City::with('province')
            ->orderBy('code')
            ->paginate(10);
    }

    /**
     * Display cities by province.
     */
    public function byProvince(string $province)
    {
        $province = Province::findOrFail($province);

        return $province->cities()
            ->orderBy('code')
            ->paginate(10);
    }

    /**
     * Store a newly created resource in storage.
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
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $city = City::with('province')->findOrFail($id);

        return response()->json([
            'data' => $city
        ]);
    }

    /**
     * Update the specified resource in storage.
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
     * Remove the specified resource from storage.
     */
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
     * Restore the specified resource.
     */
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
