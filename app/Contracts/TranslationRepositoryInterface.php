<?php

namespace App\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface TranslationRepositoryInterface
{
    /**
     * Get paginated translations with optional filters.
     *
     * @param array<string, mixed> $filters
     * @return LengthAwarePaginator
     */
    public function getPaginated(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    /**
     * Find a translation by ID with relationships.
     *
     * @return \App\Models\Translation|null
     */
    public function findById(int $id): ?\App\Models\Translation;

    /**
     * Create a new translation.
     *
     * @param array<string, mixed> $data
     * @return \App\Models\Translation
     */
    public function create(array $data): \App\Models\Translation;

    /**
     * Update an existing translation.
     *
     * @param array<string, mixed> $data
     * @return \App\Models\Translation
     */
    public function update(int $id, array $data): \App\Models\Translation;

    /**
     * Delete a translation.
     */
    public function delete(int $id): bool;

    /**
     * Search translations by key, content, or tags.
     *
     * @param array<string, mixed> $criteria
     * @return LengthAwarePaginator
     */
    public function search(array $criteria, int $perPage = 20): LengthAwarePaginator;

    /**
     * Export translations for a given locale, optionally filtered by tags/group.
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function export(string $locale, array $filters = []): array;
}
