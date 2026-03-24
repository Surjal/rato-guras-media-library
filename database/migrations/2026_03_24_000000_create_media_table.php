<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create(config('media-library.table_name', 'media'), function (Blueprint $table): void {
            $table->id();
            $table->string('file_name');
            $table->string('original_name')->nullable();
            $table->string('file_path');
            $table->string('thumbnail_path')->nullable();
            $table->string('disk')->default(config('media-library.disk', 'public'));
            $table->string('directory')->nullable();
            $table->string('mime_type')->nullable();
            $table->string('extension', 20)->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->string('type', 30)->nullable();
            $table->string('collection', 100)->nullable();
            $table->string('title')->nullable();
            $table->string('alt_text')->nullable();
            $table->json('metadata')->nullable();
            $table->nullableMorphs('model');
            $table->softDeletes();
            $table->timestamps();

            $table->index(['type', 'collection']);
            $table->index(['disk', 'directory']);
            $table->index(['mime_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('media-library.table_name', 'media'));
    }
};
