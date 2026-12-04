<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\EmployeeFaceEmbeddingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeFaceEmbedding extends Model
{
    /** @use HasFactory<EmployeeFaceEmbeddingFactory> */
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'embedding',
        'model_version',
        'quality_score',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'embedding' => 'array',
            'quality_score' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
