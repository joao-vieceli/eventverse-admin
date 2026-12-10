<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'google_id',
        'avatar_url',
        'cpf',
        'cep',
        'role_id',
    ];

    protected $hidden = [
        'password',
        'google_id',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function roleRelation(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function purchases()
    {
        return $this->hasMany(Purchase::class);
    }

    public function cart()
    {
        return $this->hasOne(Cart::class);
    }

    /** Carrinho único da conta, criado sob demanda. */
    public function cartOrCreate(): Cart
    {
        return $this->cart()->firstOrCreate([]);
    }

    public function isAdmin(): bool
    {
        return $this->getRoleSlug() === 'admin';
    }

    public function hasPermission(string $permissionSlug): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return $this->roleRelation?->hasPermission($permissionSlug) ?? false;
    }

    public function permissionSlugs(): array
    {
        $this->loadMissing('roleRelation.permissions');

        return $this->roleRelation?->permissions
            ?->pluck('slug')
            ->values()
            ->all() ?? [];
    }

    public function toAuthArray(): array
    {
        return [
            ...$this->only(['id', 'name', 'email', 'cpf', 'cep', 'avatar_url']),
            'has_password' => filled($this->password),
            'google_linked' => filled($this->google_id),
            'role' => $this->role_slug,
            'permissions' => $this->permissionSlugs(),
        ];
    }

    public function getRoleSlug(): ?string
    {
        $role = $this->roleRelation;

        return $role?->slug;
    }

    public function getRoleSlugAttribute(): ?string
    {
        return $this->getRoleSlug();
    }
}
