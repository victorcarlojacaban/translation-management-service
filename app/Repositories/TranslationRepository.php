<?php

namespace App\Repositories;

use App\Contracts\TranslationRepositoryInterface;
use App\Models\Locale;
use App\Models\Translation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TranslationRepository implements TranslationRepositoryInterface
{
    /**
     * Cache TTL in seconds (1 hour).
     */
    private const CACHE_TTL = 3600;

    /**
     * Cache key prefix for exports.
     */
    private const EXPORT_CACHE_PREFIX = 'translations_export_';

    /**
     * {@inheritDoc}
     */
    public function getPaginated(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = Translation::query()
            ->with(['locale', 'tags'])
            ->select('translations.*');

        $this->applyFilters($query, $filters);

        return $query->orderBy('translations.id', 'desc')->paginate($perPage);
    }

    /**
     * {@inheritDoc}
     */
    public function findById(int $id): ?Translation
    {
        return Translation::with(['locale', 'tags'])->find($id);
    }

    /**
     * {@inheritDoc}
     */
    public function create(array $data): Translation
    {
        return DB::transaction(function () use ($data): Translation {
            $translation = Translation::create([
                'locale_id' => $data['locale_id'],
                'group' => $data['group'] ?? 'general',
                'key' => $data['key'],
                'value' => $data['value'],
            ]);

            if (!empty($data['tags'])) {
                $translation->tags()->sync($data['tags']);
            }

            $this->clearExportCache($translation->locale_id);

            return $translation->load(['locale', 'tags']);
        });
    }

    /**
     * {@inheritDoc}
     */
    public function update(int $id, array $data): Translation
    {
        return DB::transaction(function () use ($id, $data): Translation {
            $translation = Translation::findOrFail($id);

            $oldLocaleId = $translation->locale_id;

            $translation->update(array_filter([
                'locale_id' => $data['locale_id'] ?? null,
                'group' => $data['group'] ?? null,
                'key' => $data['key'] ?? null,
                'value' => $data['value'] ?? null,
            ], fn ($value) => $value !== null));

            if (isset($data['tags'])) {
                $translation->tags()->sync($data['tags']);
            }

            // Clear cache for both old and new locale if changed
            $this->clearExportCache($oldLocaleId);
            if (isset($data['locale_id']) && $data['locale_id'] !== $oldLocaleId) {
                $this->clearExportCache($data['locale_id']);
            }

            return $translation->load(['locale', 'tags']);
        });
    }

    /**
     * {@inheritDoc}
     */
    public function delete(int $id): bool
    {
        $translation = Translation::findOrFail($id);
        $localeId = $translation->locale_id;

        $translation->tags()->detach();
        $result = $translation->delete();

        $this->clearExportCache($localeId);

        return $result;
    }

    /**
     * {@inheritDoc}
     */
    public function search(array $criteria, int $perPage = 20): LengthAwarePaginator
    {
        $query = Translation::query()
            ->with(['locale', 'tags'])
            ->select('translations.*');

        if (!empty($criteria['key'])) {
            $query->where('translations.key', 'like', '%' . $criteria['key'] . '%');
        }

        if (!empty($criteria['value'])) {
            $query->where('translations.value', 'like', '%' . $criteria['value'] . '%');
        }

        if (!empty($criteria['locale'])) {
            $query->whereHas('locale', function (Builder $q) use ($criteria): void {
                $q->where('code', $criteria['locale']);
            });
        }

        if (!empty($criteria['group'])) {
            $query->where('translations.group', $criteria['group']);
        }

        if (!empty($criteria['tags'])) {
            $tags = is_array($criteria['tags']) ? $criteria['tags'] : explode(',', $criteria['tags']);
            $query->whereHas('tags', function (Builder $q) use ($tags): void {
                $q->whereIn('tags.name', $tags);
            });
        }

        return $query->orderBy('translations.id', 'desc')->paginate($perPage);
    }

    /**
     * {@inheritDoc}
     */
    public function export(string $locale, array $filters = []): array
    {
        $cacheKey = $this->getExportCacheKey($locale, $filters);

        // Track this cache key so we can clear it on updates
        $this->trackExportCacheKey($locale, $cacheKey);

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($locale, $filters): array {
            $query = Translation::query()
                ->join('locales', 'translations.locale_id', '=', 'locales.id')
                ->where('locales.code', $locale)
                ->select('translations.group', 'translations.key', 'translations.value');

            if (!empty($filters['group'])) {
                $query->where('translations.group', $filters['group']);
            }

            if (!empty($filters['tags'])) {
                $tags = is_array($filters['tags']) ? $filters['tags'] : explode(',', $filters['tags']);
                $query->whereHas('tags', function (Builder $q) use ($tags): void {
                    $q->whereIn('tags.name', $tags);
                });
            }

            // Use chunking for memory efficiency with large datasets
            $result = [];
            $query->orderBy('translations.group')
                ->orderBy('translations.key')
                ->chunk(1000, function ($translations) use (&$result): void {
                    foreach ($translations as $translation) {
                        $result[$translation->group][$translation->key] = $translation->value;
                    }
                });

            return $result;
        });
    }

    /**
     * Apply common filters to a query builder.
     *
     * @param Builder<Translation> $query
     * @param array<string, mixed> $filters
     */
    private function applyFilters(Builder $query, array $filters): void
    {
        if (!empty($filters['locale_id'])) {
            $query->where('translations.locale_id', $filters['locale_id']);
        }

        if (!empty($filters['group'])) {
            $query->where('translations.group', $filters['group']);
        }

        if (!empty($filters['tag'])) {
            $query->whereHas('tags', function (Builder $q) use ($filters): void {
                $q->where('tags.name', $filters['tag']);
            });
        }
    }

    /**
     * Clear export cache for a locale.
     */
    private function clearExportCache(int $localeId): void
    {
        $locale = Locale::find($localeId);
        if ($locale) {
            $this->clearExportCacheForLocale($locale->code);
        }
    }

    /**
     * Clear all export cache entries for a locale.
     *
     * Since cache keys include filter hashes, we track known keys
     * and also clear the common no-filter key.
     */
    private function clearExportCacheForLocale(string $localeCode): void
    {
        // Clear the no-filter export (most common)
        $noFilterKey = $this->getExportCacheKey($localeCode, []);
        Cache::forget($noFilterKey);

        // Also clear tracked cache keys for this locale
        $trackedKeysKey = 'export_cache_keys_' . $localeCode;
        $trackedKeys = Cache::get($trackedKeysKey, []);
        foreach ($trackedKeys as $key) {
            Cache::forget($key);
        }
        Cache::forget($trackedKeysKey);
    }

    /**
     * Generate a cache key for export queries.
     *
     * @param array<string, mixed> $filters
     */
    private function getExportCacheKey(string $locale, array $filters): string
    {
        $filterHash = md5(serialize($filters));
        return self::EXPORT_CACHE_PREFIX . $locale . '_' . $filterHash;
    }

    /**
     * Track a cache key so it can be cleared on updates.
     */
    private function trackExportCacheKey(string $locale, string $cacheKey): void
    {
        $trackedKeysKey = 'export_cache_keys_' . $locale;
        $keys = Cache::get($trackedKeysKey, []);
        if (!in_array($cacheKey, $keys, true)) {
            $keys[] = $cacheKey;
            Cache::put($trackedKeysKey, $keys, self::CACHE_TTL);
        }
    }
}
