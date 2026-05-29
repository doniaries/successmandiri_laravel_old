<?php

namespace App\Models;

use Filament\Panel;
use App\Models\Perusahaan;
use Illuminate\Notifications\Notifiable;
use Filament\Models\Contracts\FilamentUser;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Filament\Models\Contracts\HasTenants;
use Filament\Models\Contracts\HasDefaultTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Traits\HasRoles;

use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements FilamentUser, HasTenants, HasDefaultTenant
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    protected $fillable = [
        'name',
        'email',
        'password',
        'perusahaan_id',
        'is_active',
        'photo',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_active' => 'boolean',
    ];

    /**
     * Akses ke panel Filament.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && $this->email;
    }

    /**
     * Relasi BelongsTo (untuk backward compatibility & kolom perusahaan_id default).
     */
    public function perusahaan(): BelongsTo
    {
        return $this->belongsTo(Perusahaan::class, 'perusahaan_id');
    }

    /**
     * Relasi BelongsToMany (digunakan Filament HasTenants).
     */
    public function perusahaans(): BelongsToMany
    {
        return $this->belongsToMany(Perusahaan::class, 'perusahaan_user');
    }

    protected static array $roleCache = [];
    protected static ?bool $hasRolesTable = null;

    /**
     * Cek apakah user adalah admin atau super_admin (akses global).
     */
    public function isAdminOrSuperAdmin(): bool
    {
        if ($this->email === 'superadmin@gmail.com' || $this->email === 'yondra@gmail.com') {
            return true;
        }

        $cacheKey = "admin_or_superadmin_{$this->id}";
        if (isset(static::$roleCache[$cacheKey])) {
            return static::$roleCache[$cacheKey];
        }

        if (static::$hasRolesTable === null) {
            static::$hasRolesTable = \Illuminate\Support\Facades\Schema::hasTable('model_has_roles');
        }

        if (!static::$hasRolesTable) {
            return false;
        }

        return static::$roleCache[$cacheKey] = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_has_roles.model_id', $this->id)
            ->where('model_has_roles.model_type', static::class)
            ->whereIn('roles.name', ['super_admin', 'admin', 'pimpinan'])
            ->exists();
    }

    /**
     * Cek super_admin saja.
     */
    public function isSuperAdmin(): bool
    {
        if ($this->email === 'superadmin@gmail.com') {
            return true;
        }

        $cacheKey = "superadmin_{$this->id}";
        if (isset(static::$roleCache[$cacheKey])) {
            return static::$roleCache[$cacheKey];
        }

        if (static::$hasRolesTable === null) {
            static::$hasRolesTable = \Illuminate\Support\Facades\Schema::hasTable('model_has_roles');
        }

        if (!static::$hasRolesTable) {
            return false;
        }

        return static::$roleCache[$cacheKey] = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_has_roles.model_id', $this->id)
            ->where('model_has_roles.model_type', static::class)
            ->where('roles.name', 'super_admin')
            ->exists();
    }

    /**
     * Filament: daftar tenant yang bisa diakses.
     */
    public function getTenants(Panel $panel): Collection
    {
        // Cache the list of all companies for admin or super admin users to prevent N+1 queries.
        static $allCompanies = null;
        if ($this->isAdminOrSuperAdmin()) {
            if ($allCompanies === null) {
                $allCompanies = Perusahaan::withoutGlobalScopes()->get();
            }
            return $allCompanies;
        }

        return $this->perusahaans;
    }

    /**
     * Default tenant yang pertama kali terbuka (Perusahaan ID 3 - Koperasi)
     */
    public function getDefaultTenant(Panel $panel): ?Model
    {
        $defaultTenant = Perusahaan::find(3);
        
        // Jika user punya akses ke Koperasi (atau jika dia Admin), buka Koperasi duluan
        if ($defaultTenant && $this->canAccessTenant($defaultTenant)) {
            return $defaultTenant;
        }

        return $this->getTenants($panel)->first();
    }

    /**
     * Filament: apakah user boleh akses tenant tertentu.
     */
    public function canAccessTenant(Model $tenant): bool
    {
        if ($this->isAdminOrSuperAdmin()) {
            return true;
        }

        return $this->perusahaans()->where('perusahaan_user.perusahaan_id', '=', $tenant->getKey(), 'and')->exists();
    }

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

/*
        static::saving(function (User $user) {
            // Jika admin/superadmin, kosongkan perusahaan_id
            if ($user->isAdminOrSuperAdmin()) {
                $user->perusahaan_id = null;
            }
        });
*/

        static::saved(function (User $user) {
            // Jika perusahaan_id diisi, pastikan terhubung di pivot perusahaan_user
            if ($user->perusahaan_id) {
                $exists = DB::table('perusahaan_user')
                    ->where('user_id', $user->id)
                    ->where('perusahaan_id', $user->perusahaan_id)
                    ->exists();
                if (!$exists) {
                    DB::table('perusahaan_user')->insert([
                        'user_id' => $user->id,
                        'perusahaan_id' => $user->perusahaan_id,
                    ]);
                }
            }

            // Sinkronkan perusahaan_id dengan item pertama di pivot jika bukan admin/superadmin dan perusahaan_id kosong/tidak valid
            if (!$user->isAdminOrSuperAdmin() && $user->perusahaans()->exists()) {
                $hasAccess = $user->perusahaans()->where('perusahaan_id', '=', $user->perusahaan_id, 'and')->exists();
                
                if (is_null($user->perusahaan_id) || !$hasAccess) {
                    $firstPerusahaanId = $user->perusahaans()->first()->id;
                    DB::table('users')
                        ->where('id', '=', $user->id, 'and')
                        ->update(['perusahaan_id' => $firstPerusahaanId]);
                }
            }
        });
    }
    public function scopeActive(\Illuminate\Database\Eloquent\Builder $query)
    {
        return $query->where('is_active', '=', true, 'and');
    }

    /**
     * Override default notifications relationship to isolate notifications by company tenant.
     * Admin/SuperAdmin/Pimpinan see all notifications, while others (e.g. Kasir) are isolated to their active tenant.
     */
    public function notifications(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        $query = $this->morphMany(\Illuminate\Notifications\DatabaseNotification::class, 'notifiable')
            ->latest();

        // Admin, Super Admin, and Pimpinan can see all notifications globally across all companies
        if ($this->isAdminOrSuperAdmin()) {
            return $query;
        }

        // Other roles (e.g., Kasir) only see notifications for their active tenant (company)
        $tenant = \Filament\Facades\Filament::getTenant();

        return $query->when($tenant, function ($q) use ($tenant) {
            $q->where(function ($sub) use ($tenant) {
                $sub->where('data->perusahaan_id', $tenant->id)
                    ->orWhere('data->viewData->perusahaan_id', $tenant->id)
                    ->orWhere(function ($sq) {
                        $sq->whereNull('data->perusahaan_id')
                           ->whereNull('data->viewData->perusahaan_id');
                    })
                    ->orWhere('data->perusahaan_id', '')
                    ->orWhere('data->viewData->perusahaan_id', '');
            });
        });
    }
}
