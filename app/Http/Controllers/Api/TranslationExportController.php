<?php

namespace App\Http\Controllers\Api;

use App\Contracts\TranslationRepositoryInterface;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TranslationExportController extends Controller
{
    public function __construct(
        private readonly TranslationRepositoryInterface $repository
    ) {
    }

    /**
     * Export translations for a given locale.
     *
     * Returns a flat JSON structure suitable for frontend consumption.
     * Results are cached for performance and invalidated on any translation change.
     */
    public function export(Request $request, string $locale): JsonResponse
    {
        $filters = $request->only(['group', 'tags']);

        $translations = $this->repository->export($locale, $filters);

        return response()->json([
            'locale' => $locale,
            'data' => $translations,
        ])->header('Cache-Control', 'public, max-age=60, s-maxage=300')
          ->header('CDN-Cache-Control', 'public, max-age=300');
    }
}
