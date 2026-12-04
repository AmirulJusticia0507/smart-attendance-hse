<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('safety_violations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cctv_camera_id')->nullable()->constrained()->nullOnDelete();
            $table->string('track_id')->nullable();
            $table->string('violation_type');
            $table->float('confidence')->nullable();
            $table->timestamp('detected_at');
            $table->string('evidence_path');
            $table->string('status')->default('open');
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['violation_type', 'detected_at']);
            $table->index(['cctv_camera_id', 'detected_at']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('safety_violations');
    }
};
