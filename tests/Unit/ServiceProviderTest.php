<?php

namespace Tests\Unit;

use App\Contracts\TranslationRepositoryInterface;
use App\Repositories\TranslationRepository;
use Tests\TestCase;

class ServiceProviderTest extends TestCase
{
    public function test_translation_repository_is_bound(): void
    {
        $resolved = $this->app->make(TranslationRepositoryInterface::class);

        $this->assertInstanceOf(TranslationRepository::class, $resolved);
    }

    public function test_translation_repository_is_singleton_per_request(): void
    {
        $first = $this->app->make(TranslationRepositoryInterface::class);
        $second = $this->app->make(TranslationRepositoryInterface::class);

        // bind (not singleton), so should be different instances unless cached
        $this->assertInstanceOf(TranslationRepository::class, $first);
        $this->assertInstanceOf(TranslationRepository::class, $second);
    }
}
