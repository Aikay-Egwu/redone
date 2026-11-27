<?php

namespace App\Models;

use Database\Factories\OrganisationFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * The multi-tenant boundary: projects, their teams and the members that
 * may see them all hang off an organisation.
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property int $owner_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $owner
 * @property-read Collection<int, User> $members
 * @property-read Collection<int, Project> $projects
 * @property-read Collection<int, Invitation> $invitations
 */
class Organisation extends Model
{
    /** @use HasFactory<OrganisationFactory> */
    use HasFactory;

    protected $fillable = ['name', 'slug', 'description', 'owner_id'];

    /**
     * Build a URL-safe slug that is unlikely to collide.
     *
     * Shared by the create action and the factory so both always produce
     * the same shape (`acme-product-studio-x9f2a`).
     */
    public static function uniqueSlug(string $name): string
    {
        return Str::slug($name).'-'.Str::lower(Str::random(5));
    }

    /**
     * The user that owns the organisation.
     *
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * Members of the organisation, each with an organisation-wide role.
     *
     * @return BelongsToMany<User, $this>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * Projects owned by the organisation.
     *
     * @return HasMany<Project, $this>
     */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    /**
     * Invitations that target this organisation.
     *
     * @return MorphMany<Invitation, $this>
     */
    public function invitations(): MorphMany
    {
        return $this->morphMany(Invitation::class, 'invitable');
    }

    /**
     * Outbound automation endpoints configured by organisation admins.
     *
     * @return HasMany<Webhook, $this>
     */
    public function webhooks(): HasMany
    {
        return $this->hasMany(Webhook::class);
    }

    /**
     * Whether the user is the owner or holds an owner/admin member role.
     */
    public function hasAdmin(User $user): bool
    {
        return $this->owner_id === $user->id
            || $this->members()
                ->where('users.id', $user->id)
                ->wherePivotIn('role', ['owner', 'admin'])
                ->exists();
    }
}
