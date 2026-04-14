<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('locale_id')->constrained('locales')->onDelete('cascade');
            $table->string('group', 100)->default('general'); // logical grouping
            $table->string('key', 255);                        // translation key
            $table->text('value');                              // translated content
            $table->timestamps();

            // Unique constraint: one translation per key per locale per group
            $table->unique(['locale_id', 'group', 'key'], 'translations_locale_group_key_unique');

            // Performance indexes
            $table->index('key');
            $table->index('group');
            $table->index(['locale_id', 'group']);
            $table->index(['locale_id', 'key']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('translations');
    }
};
