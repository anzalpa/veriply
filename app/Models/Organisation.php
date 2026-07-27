<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ChipColor;
use Illuminate\Database\Eloquent\Model;
use Database\Factories\OrganisationFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

#[Fillable(['name', 'color'])]
final class Organisation extends Model
{
    /** @use HasFactory<OrganisationFactory> */
    use HasFactory;

    /**
     * The companies belonging to this organisation.
     *
     * @return HasMany<Company, $this>
     */
    public function companies(): HasMany
    {
        return $this->hasMany(Company::class);
    }

    /**
     * The licenses of all companies in this organisation.
     *
     * @return HasManyThrough<License, Company, $this>
     */
    public function licenses(): HasManyThrough
    {
        return $this->hasManyThrough(License::class, Company::class);
    }

    /**
     * The users belonging to this organisation.
     *
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * The consignees (delivery recipients) shared across the organisation.
     *
     * @return MorphMany<Consignee, $this>
     */
    public function consignees(): MorphMany
    {
        return $this->morphMany(Consignee::class, 'owner');
    }

    /**
     * The suppliers shared across the organisation.
     *
     * @return MorphMany<Supplier, $this>
     */
    public function suppliers(): MorphMany
    {
        return $this->morphMany(Supplier::class, 'owner');
    }

    /**
     * Remove the organisation's own consignees and suppliers (and those of
     * its companies, which are deleted by the database cascade) before it is
     * deleted.
     */
    protected static function booted(): void
    {
        self::deleting(function (Organisation $organisation): void {
            $organisation->consignees()->delete();
            $organisation->suppliers()->delete();
            $organisation->companies->each->delete();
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
            'color' => ChipColor::class,
        ];
    }
}
