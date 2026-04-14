<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LocaleResource;
use App\Models\Locale;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LocaleController extends Controller
{
    /**
     * Display a listing of locales.
     */
    public function index(): AnonymousResourceCollection
    {
        return LocaleResource::collection(Locale::all());
    }

    /**
     * Store a newly created locale.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:10', 'unique:locales,code'],
            'name' => ['required', 'string', 'max:100'],
        ]);

        $locale = Locale::create($validated);

        return (new LocaleResource($locale))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified locale.
     */
    public function show(Locale $locale): LocaleResource
    {
        return new LocaleResource($locale);
    }

    /**
     * Update the specified locale.
     */
    public function update(Request $request, Locale $locale): LocaleResource
    {
        $validated = $request->validate([
            'code' => ['sometimes', 'string', 'max:10', 'unique:locales,code,' . $locale->id],
            'name' => ['sometimes', 'string', 'max:100'],
        ]);

        $locale->update($validated);

        return new LocaleResource($locale);
    }

    /**
     * Remove the specified locale.
     */
    public function destroy(Locale $locale): JsonResponse
    {
        $locale->delete();

        return response()->json(['message' => 'Locale deleted successfully.']);
    }
}
