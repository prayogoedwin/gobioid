<?php

namespace App\Models;

use App\Support\GobioRoles;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'theme_preference',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_suspended' => 'boolean',
        ];
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->map(fn (string $name) => Str::of($name)->substr(0, 1))
            ->implode('');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    public function scopeVisibleTo($query, User $actor)
    {
        if (GobioRoles::canSeeSuperAdmin($actor)) {
            return $query;
        }

        return $query->whereDoesntHave('roles', fn ($roles) => $roles->where('name', GobioRoles::SUPER_ADMIN));
    }

    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class);
    }

    public function authorProfile(): HasOne
    {
        return $this->hasOne(AuthorProfile::class);
    }

    public function responsibilityAcceptances(): HasMany
    {
        return $this->hasMany(ResponsibilityAcceptance::class);
    }

    public function channels(): HasMany
    {
        return $this->hasMany(Channel::class);
    }

    /**
     * Kanal pertama penulis. Kanal lain yang telanjur dibuat tetap disimpan, tetapi dibatasi.
     */
    public function primaryChannel(): HasOne
    {
        return $this->hasOne(Channel::class)->oldestOfMany();
    }

    public function authoredStories(): HasManyThrough
    {
        return $this->hasManyThrough(Story::class, Channel::class);
    }

    public function receivedSubscriptions(): HasManyThrough
    {
        return $this->hasManyThrough(Subscription::class, Channel::class);
    }

    /**
     * @return array<string, \Closure>
     */
    public static function publicAuthorCounts(): array
    {
        return [
            'authoredStories as published_stories_count' => fn ($query) => $query
                ->where('stories.status', 'published')
                ->where('channels.status', 'published'),
            'receivedSubscriptions as subscribers_count' => fn ($query) => $query
                ->select(DB::raw('count(distinct subscriptions.user_id)'))
                ->where('subscriptions.ends_at', '>', now()),
        ];
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function balance(): int
    {
        return (int) ($this->wallet?->balance ?? 0);
    }

    public function penName(): string
    {
        return $this->authorProfile?->pen_name ?: $this->name;
    }

    public function hasRole(string $role): bool
    {
        $this->loadMissing('roles');

        return $this->roles->contains('name', $role);
    }

    public function hasAnyRole(string ...$roles): bool
    {
        $this->loadMissing('roles');

        return $this->roles->contains(fn (Role $role) => in_array($role->name, $roles, true));
    }

    public function hasPermission(string $permission): bool
    {
        $this->loadMissing('roles.permissions');

        return $this->roles->contains(
            fn (Role $role) => $role->permissions->contains('name', $permission)
        );
    }

    public function isStaff(): bool
    {
        return $this->hasAnyRole(...GobioRoles::staff());
    }

    public function isWriter(): bool
    {
        return $this->authorProfile?->activated_at !== null;
    }

    public function rank(): int
    {
        $this->loadMissing('roles');

        return (int) $this->roles->max(fn (Role $role) => GobioRoles::rank($role->name));
    }

    public function canManage(User $target): bool
    {
        if ($this->is($target)) {
            return false;
        }

        if ($this->hasRole(GobioRoles::SUPER_ADMIN)) {
            return true;
        }

        return $this->rank() > $target->rank();
    }

    public function canAssignRole(string $role): bool
    {
        if (! array_key_exists($role, GobioRoles::RANK)) {
            return false;
        }

        if ($this->hasRole(GobioRoles::SUPER_ADMIN)) {
            return true;
        }

        return GobioRoles::rank($role) < $this->rank();
    }

    public function assignRole(string|Role $role): void
    {
        if (is_string($role)) {
            $role = Role::where('name', $role)->firstOrFail();
        }

        $this->roles()->syncWithoutDetaching([$role->id]);
    }

    public function removeRole(string|Role $role): void
    {
        if (is_string($role)) {
            $role = Role::where('name', $role)->firstOrFail();
        }

        $this->roles()->detach($role->id);
    }
}
