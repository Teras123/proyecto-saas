<?php

declare(strict_types=1);

namespace App\Models\Tenant;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\Tenant\UserRole;
use App\Exceptions\EmailOccupiedException;
use App\Models\Central\Tenant;
use Exception;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Stancl\Tenancy\Database\Concerns\TenantConnection;

/**
 * @property UserRole $role Not mass assignable: assign it explicitly (owner-only operation).
 */
class User extends Authenticatable implements FilamentUser, PasskeyUser
{
    use HasFactory;
    use Notifiable;
    use PasskeyAuthenticatable;
    use TenantConnection;
    use TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * Matches the column default so that freshly created models report the right role.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => 'cashier',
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
     * The accessors to append to the model's array form.
     *
     * @var list<string>
     */
    protected $appends = [
        'is_owner',
    ];

    public static function booted()
    {
        static::updating(function (self $user) {
            if ($user->isOwner()) {
                $tenant = tenant();

                if (Tenant::withPending()->where('email', $user->email)->where('id', '!=', $tenant->id)->exists()) {
                    throw new EmailOccupiedException;
                }

                // We update the tenant's email when the admin user's email is updated
                // so that the tenant can find his account even after email change.
                $tenant->update($user->only(['email']));
            }
        });

        static::deleting(function (self $user) {
            if ($user->isOwner()) {
                throw new Exception('Tenant owner cannot be deleted.');
            }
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
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    /**
     * Whether the user has the given role. The owner's abilities come from Gate::before,
     * not from this method (see App\Auth\TenantGates).
     */
    public function hasRole(UserRole $role): bool
    {
        return $this->role === $role;
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    /**
     * This is the "organization" owner.
     */
    public function isOwner(): bool
    {
        // The owner is the tenant's admin, see Tenant::getAdmin().
        // Feel free to change this logic.
        if (tenant()) {
            return $this->is(tenant()->getAdmin());
        }

        return false;
    }

    public function getIsOwnerAttribute()
    {
        return $this->isOwner();
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isOwner();
    }
}
