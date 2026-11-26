<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Actor extends SheetModel
{
    public const TYPES = ['Buyer', 'Producer', 'Earlier Lead'];

    public const ID_PREFIXES = ['Buyer' => 'B', 'Producer' => 'P', 'Earlier Lead' => 'E'];

    public const BICOL_PROVINCES = ['Albay', 'Camarines Norte', 'Camarines Sur', 'Catanduanes', 'Masbate', 'Sorsogon'];

    public const PROVINCES = [...self::BICOL_PROVINCES, 'Outside Bicol'];

    public const STAGES = ['Reported Lead', 'Discussion Held', 'Field Verified', 'Sample Tested', 'Projected'];

    protected $casts = [
        'latitude' => 'float', 'longitude' => 'float', 'area_ha' => 'float',
        'est_volume_mt' => 'float', 'is_priority' => 'boolean', 'synced_at' => 'datetime',
    ];

    public function getRouteKeyName(): string
    {
        return 'record_id';
    }

    public function verifications(): HasMany
    {
        return $this->hasMany(KiiVerification::class);
    }

    public function activeVerification(): HasOne
    {
        return $this->hasOne(KiiVerification::class)
            ->ofMany(['id' => 'max'], fn (Builder $query) => $query->whereNull('revoked_at'));
    }

    public function location(): string
    {
        $parts = [$this->barangay, $this->municipality, $this->province === 'Outside Bicol' ? null : $this->province];

        return implode(', ', array_filter($parts)) ?: $this->province;
    }

    /** Shared by the masterlist page and the CSV export, so both show the same rows. */
    public function scopeFiltered(Builder $query, array $filters): void
    {
        foreach (['type', 'province', 'evidence_stage'] as $column) {
            $query->when($filters[$column] ?? null, fn (Builder $q, $value) => $q->where($column, $value));
        }

        $query->when(trim((string) ($filters['search'] ?? '')), function (Builder $q, string $search) {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $q->where(function (Builder $q) use ($like) {
                foreach (['record_id', 'organization', 'contact_person', 'province', 'municipality', 'barangay', 'variety', 'note'] as $column) {
                    $q->orWhere($column, 'like', $like);
                }
            });
        });
    }
}
