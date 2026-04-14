<?php

namespace App\Http\Controllers\Api;

use App\Contracts\TranslationRepositoryInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTranslationRequest;
use App\Http\Requests\UpdateTranslationRequest;
use App\Http\Resources\TranslationResource;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TranslationController extends Controller
{
    public function __construct(
        private readonly TranslationRepositoryInterface $repository
    ) {
    }

    /**
     * Display a listing of translations.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->only(['locale_id', 'group', 'tag']);
        $perPage = min((int) $request->get('per_page', 20), 100);

        $translations = $this->repository->getPaginated($filters, $perPage);

        return TranslationResource::collection($translations);
    }

    /**
     * Store a newly created translation.
     */
    public function store(StoreTranslationRequest $request): JsonResponse
    {
        try {
            $translation = $this->repository->create($request->validated());

            return (new TranslationResource($translation))
                ->response()
                ->setStatusCode(201);
        } catch (UniqueConstraintViolationException) {
            return response()->json([
                'message' => 'A translation with this locale, group, and key already exists.',
            ], 409);
        }
    }

    /**
     * Display the specified translation.
     */
    public function show(int $id): TranslationResource|JsonResponse
    {
        $translation = $this->repository->findById($id);

        if (!$translation) {
            return response()->json(['message' => 'Translation not found.'], 404);
        }

        return new TranslationResource($translation);
    }

    /**
     * Update the specified translation.
     */
    public function update(UpdateTranslationRequest $request, int $id): TranslationResource|JsonResponse
    {
        try {
            $translation = $this->repository->update($id, $request->validated());

            return new TranslationResource($translation);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            return response()->json(['message' => 'Translation not found.'], 404);
        }
    }

    /**
     * Remove the specified translation.
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $this->repository->delete($id);

            return response()->json(['message' => 'Translation deleted successfully.']);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            return response()->json(['message' => 'Translation not found.'], 404);
        }
    }

    /**
     * Search translations by key, content, locale, group, or tags.
     */
    public function search(Request $request): AnonymousResourceCollection
    {
        $criteria = $request->only(['key', 'value', 'locale', 'group', 'tags']);
        $perPage = min((int) $request->get('per_page', 20), 100);

        $translations = $this->repository->search($criteria, $perPage);

        return TranslationResource::collection($translations);
    }
}
