<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_face_embeddings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('model_version')->default('insightface-buffalo_l');
            $table->float('quality_score')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['employee_id', 'is_active']);
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE employee_face_embeddings ADD COLUMN embedding vector(512) NOT NULL');
            DB::statement(
                'CREATE INDEX employee_face_embeddings_embedding_idx '
                .'ON employee_face_embeddings USING hnsw (embedding vector_cosine_ops)'
            );

            return;
        }

        // Fallback untuk database non-PostgreSQL (mis. SQLite saat test).
        Schema::table('employee_face_embeddings', function (Blueprint $table): void {
            $table->json('embedding')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_face_embeddings');
    }
};
