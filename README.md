# Translation Management Service

A high-performance, API-driven translation management service built with Laravel 13. Designed to manage multilingual translations with support for multiple locales, contextual tagging, and optimized JSON export for frontend applications.

## Table of Contents

- [Features](#features)
- [Architecture & Design Choices](#architecture--design-choices)
- [Setup Instructions](#setup-instructions)
- [API Documentation](#api-documentation)
- [Performance](#performance)
- [Testing](#testing)

---

## Features

- **Multi-locale support** — Store translations for any number of locales (en, fr, es, etc.)
- **Contextual tagging** — Tag translations for context (mobile, desktop, web, etc.)
- **Full CRUD API** — Create, read, update, and delete translations, locales, and tags
- **Search** — Search translations by key, value, locale, group, or tags
- **JSON Export** — Optimized endpoint for frontend consumption (Vue.js, React, etc.)
- **Token-based auth** — Secured via Laravel Sanctum bearer tokens
- **Caching** — Export endpoint cached with automatic invalidation on data changes
- **CDN support** — Cache-Control and CDN-Cache-Control headers on export responses
- **Scalable** — Handles 100k+ records with response times under 500ms
- **Docker** — Full Docker Compose setup with PHP-FPM, Nginx, MySQL, and Redis

---

## Architecture & Design Choices

### SOLID Principles

| Principle | Implementation |
|-----------|---------------|
| **Single Responsibility** | Each class has one purpose: controllers handle HTTP, repository handles data access, models handle relationships, form requests handle validation |
| **Open/Closed** | The `TranslationRepositoryInterface` can be extended with new implementations (e.g., caching decorator, Elasticsearch) without modifying existing code |
| **Liskov Substitution** | The repository interface ensures any implementation can be swapped via the service container |
| **Interface Segregation** | `TranslationRepositoryInterface` defines a focused contract for translation operations |
| **Dependency Inversion** | Controllers depend on the `TranslationRepositoryInterface` abstraction, not the concrete `TranslationRepository` |

### Database Schema

```
locales (id, code, name, timestamps)
    ↓ 1:N
translations (id, locale_id, group, key, value, timestamps)
    ↓ N:M
tag_translation (translation_id, tag_id)
    ↑ N:M
tags (id, name, timestamps)
```

**Key indexes for performance:**
- `locales.code` — unique index for fast locale lookups
- `tags.name` — unique index for tag queries
- `translations(locale_id, group, key)` — composite unique constraint
- `translations(locale_id, group)` — composite index for export queries
- `translations(locale_id, key)` — composite index for search
- `tag_translation(translation_id, tag_id)` — unique composite for pivot

### Performance Optimizations

1. **Caching**: Export endpoint uses Laravel Cache (Redis in production) with automatic invalidation
2. **Chunked queries**: Export uses `chunk()` for memory-efficient processing of large datasets
3. **Eager loading**: All queries use `with()` to prevent N+1 query problems
4. **Optimized indexes**: Composite indexes match common query patterns
5. **Bulk inserts**: Seeder uses raw `DB::table()->insert()` with chunking for 100k+ records
6. **CDN headers**: Export responses include `Cache-Control` and `CDN-Cache-Control` headers

### Security

- Token-based authentication via Laravel Sanctum
- All translation/locale/tag endpoints require authentication
- Form request validation on all inputs
- SQL injection prevention via Eloquent ORM and parameter binding
- CSRF protection disabled for API routes (token-based auth instead)

---

## Setup Instructions

### Option 1: Docker (Recommended)

```bash
# Clone the repository
git clone <repository-url>
cd translation-management-service

# Copy environment file
cp .env.docker .env

# Start containers
docker compose up -d

# Install dependencies (inside container)
docker compose exec app composer install

# Generate application key
docker compose exec app php artisan key:generate

# Run migrations
docker compose exec app php artisan migrate

# Seed with 100k+ records (for performance testing)
docker compose exec app php artisan translations:seed --count=100000

# The API is now available at http://localhost:8000/api
```

### Option 2: Local Development

**Prerequisites:** PHP 8.3+, Composer, SQLite (or MySQL), Redis (optional)

```bash
# Clone the repository
git clone <repository-url>
cd translation-management-service

# Install dependencies
composer install

# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate

# Run migrations
php artisan migrate

# Seed with 100k+ records (optional)
php artisan translations:seed --count=100000

# Start development server
php artisan serve

# The API is now available at http://localhost:8000/api
```

---

## API Documentation

Full OpenAPI 3.0 documentation is available at [`docs/openapi.yaml`](docs/openapi.yaml).

### Quick Start

```bash
# 1. Register a user
curl -X POST http://localhost:8000/api/register \
  -H "Content-Type: application/json" \
  -d '{"name":"Test User","email":"test@example.com","password":"password123","password_confirmation":"password123"}'

# Response includes a token:
# {"message":"User registered successfully.","user":{...},"token":"1|abc123..."}

# 2. Use the token for authenticated requests
TOKEN="1|abc123..."

# Create a locale
curl -X POST http://localhost:8000/api/locales \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"code":"en","name":"English"}'

# Create a tag
curl -X POST http://localhost:8000/api/tags \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"name":"web"}'

# Create a translation
curl -X POST http://localhost:8000/api/translations \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"locale_id":1,"group":"messages","key":"welcome","value":"Welcome!","tags":[1]}'

# Search translations
curl "http://localhost:8000/api/translations/search?key=welcome&locale=en" \
  -H "Authorization: Bearer $TOKEN"

# Export translations for frontend
curl "http://localhost:8000/api/export/en" \
  -H "Authorization: Bearer $TOKEN"
```

### Endpoints Summary

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/register` | Register new user |
| POST | `/api/login` | Login, get token |
| POST | `/api/logout` | Revoke token |
| GET | `/api/locales` | List locales |
| POST | `/api/locales` | Create locale |
| GET | `/api/locales/{id}` | Get locale |
| PUT | `/api/locales/{id}` | Update locale |
| DELETE | `/api/locales/{id}` | Delete locale |
| GET | `/api/tags` | List tags |
| POST | `/api/tags` | Create tag |
| GET | `/api/tags/{id}` | Get tag |
| PUT | `/api/tags/{id}` | Update tag |
| DELETE | `/api/tags/{id}` | Delete tag |
| GET | `/api/translations` | List translations (paginated) |
| POST | `/api/translations` | Create translation |
| GET | `/api/translations/{id}` | Get translation |
| PUT | `/api/translations/{id}` | Update translation |
| DELETE | `/api/translations/{id}` | Delete translation |
| GET | `/api/translations/search` | Search translations |
| GET | `/api/export/{locale}` | Export translations (JSON) |

---

## Performance

### Seeding 100k+ Records

```bash
# Default: 100,000 records
php artisan translations:seed

# Custom count
php artisan translations:seed --count=200000

# Custom chunk size
php artisan translations:seed --count=100000 --chunk=10000
```

### Expected Response Times

| Endpoint | Target | Dataset |
|----------|--------|---------|
| CRUD operations | < 200ms | Any size |
| Search | < 200ms | 100k+ records |
| Export (cached) | < 50ms | 100k+ records |
| Export (uncached) | < 500ms | 100k+ records |

---

## Testing

```bash
# Run all tests
php artisan test

# Run with coverage report
php artisan test --coverage

# Run specific test suites
php artisan test --testsuite=Unit
php artisan test --testsuite=Feature

# Run specific test class
php artisan test --filter=TranslationControllerTest
```

### Test Coverage

The test suite includes **93 tests** covering:

- **Unit tests**: Model relationships, factory validation, repository logic
- **Feature tests**: Authentication, CRUD for all resources, search, export
- **Performance tests**: Response time assertions for critical endpoints
- **Edge cases**: Invalid data, non-existent resources, duplicate constraints

---

## Project Structure

```
app/
├── Console/Commands/
│   └── SeedTranslations.php         # Artisan command for 100k+ records
├── Contracts/
│   └── TranslationRepositoryInterface.php  # Repository contract
├── Http/
│   ├── Controllers/Api/
│   │   ├── AuthController.php        # Authentication (register/login/logout)
│   │   ├── LocaleController.php      # Locale CRUD
│   │   ├── TagController.php         # Tag CRUD
│   │   ├── TranslationController.php # Translation CRUD + search
│   │   └── TranslationExportController.php # JSON export
│   ├── Requests/
│   │   ├── StoreTranslationRequest.php
│   │   └── UpdateTranslationRequest.php
│   └── Resources/
│       ├── LocaleResource.php
│       ├── TagResource.php
│       └── TranslationResource.php
├── Models/
│   ├── Locale.php
│   ├── Tag.php
│   ├── Translation.php
│   └── User.php
├── Providers/
│   └── RepositoryServiceProvider.php  # Interface bindings
└── Repositories/
    └── TranslationRepository.php      # Data access layer

database/
├── factories/
│   ├── LocaleFactory.php
│   ├── TagFactory.php
│   └── TranslationFactory.php
└── migrations/
    ├── ..._create_locales_table.php
    ├── ..._create_tags_table.php
    ├── ..._create_translations_table.php
    └── ..._create_tag_translation_table.php

tests/
├── Feature/
│   ├── AuthControllerTest.php
│   ├── LocaleControllerTest.php
│   ├── TagControllerTest.php
│   ├── TranslationControllerTest.php
│   └── TranslationExportTest.php
└── Unit/
    ├── LocaleModelTest.php
    ├── TagModelTest.php
    ├── TranslationModelTest.php
    └── TranslationRepositoryTest.php

docs/
└── openapi.yaml                       # OpenAPI 3.0 specification

docker/
├── nginx/default.conf
└── php/local.ini

docker-compose.yml
Dockerfile
```
