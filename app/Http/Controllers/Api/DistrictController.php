<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\District;
use App\Models\City;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DistrictController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return District::with('city')
            ->orderBy('code')
            ->paginate(10);
    }

    /**
     * Display districts by city.
     */
    public function byCity(string $city)
    {
        $city = City::findOrFail($city);

        return $city->districts()
            ->orderBy('code')
            ->paginate(10);
    }

    /**
     * Store a newly created resource in storage.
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
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $district = District::with('city')->findOrFail($id);

        return response()->json([
            'data' => $district
        ]);
    }

    /**
     * Update the specified resource in storage.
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
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $district = District::findOrFail($id);

        $district->delete();

        return response()->noContent();
    }

    /**
     * Restore the specified resource.
     */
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
