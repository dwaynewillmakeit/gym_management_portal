<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Models\Concerns\HasAuditColumns;
use App\Support\Assessments\Metrics;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One dated set of body measurements for a client (units in Metrics).
 * Replaces the client's initial measurement columns and progress_reports.
 */
class BodyAssessment extends Model
{
    use HasFactory, SoftDeletes, HasAuditColumns;

    public const SOURCE_CLIENT_INITIAL = 'client_initial';
    public const SOURCE_PROGRESS_REPORT = 'progress_report';

    protected function casts(): array
    {
        $casts = [
            'assessed_on' => DateOnly::class,
            'is_initial' => 'boolean',
            'legacy_unparsed' => 'array',
        ];
        foreach (Metrics::keys() as $key) {
            $casts[$key] = 'decimal:2';
        }

        return $casts;
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function isLegacy(): bool
    {
        return $this->legacy_source !== null;
    }

    /** Measurement values keyed by metric, as strings ("180.50") or null. */
    public function values(): array
    {
        $values = [];
        foreach (Metrics::keys() as $key) {
            $values[$key] = $this->getAttribute($key);
        }

        return $values;
    }
}
