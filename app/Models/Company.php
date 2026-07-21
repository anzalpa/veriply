<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable(['organisation_id', 'name', 'working_days'])]
final class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory;

    /**
     * Default working days for a new company: Monday to Saturday, as
     * ISO-8601 weekday numbers.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'working_days' => '[1, 2, 3, 4, 5, 6]',
    ];

    /**
     * The organisation this company belongs to.
     *
     * @return BelongsTo<Organisation, $this>
     */
    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    /**
     * The core veneer species this company uses, ordered by usage.
     *
     * @return HasMany<Species, $this>
     */
    public function species(): HasMany
    {
        return $this->hasMany(Species::class)->orderBy('position');
    }

    /**
     * The licenses belonging to this company.
     *
     * @return HasMany<License, $this>
     */
    public function licenses(): HasMany
    {
        return $this->hasMany(License::class);
    }

    /**
     * The consignees (delivery recipients) of this company.
     *
     * @return MorphMany<Consignee, $this>
     */
    public function consignees(): MorphMany
    {
        return $this->morphMany(Consignee::class, 'owner');
    }

    /**
     * The suppliers of this company.
     *
     * @return MorphMany<Supplier, $this>
     */
    public function suppliers(): MorphMany
    {
        return $this->morphMany(Supplier::class, 'owner');
    }

    /**
     * Remove the company's consignees and suppliers when it is deleted,
     * since the polymorphic owner has no database-level cascade.
     */
    protected static function booted(): void
    {
        self::deleting(function (Company $company): void {
            $company->consignees()->delete();
            $company->suppliers()->delete();
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'working_days' => 'array',
        ];
    }
}
