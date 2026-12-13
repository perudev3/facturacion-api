<?php

namespace App\Models;

use App\Enums\Environment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\Access\Authorizable;
use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Auth\Authenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Empresa emisora. Es "tokenable": los sistemas externos (POS, ERP, apps móviles)
 * se autentican con un token de empresa y solo ven sus propios comprobantes.
 */
class Company extends Model implements AuthenticatableContract, AuthorizableContract
{
    use Authenticatable, Authorizable, HasApiTokens, SoftDeletes;

    protected $fillable = [
        'ruc', 'razon_social', 'nombre_comercial', 'ubigeo', 'departamento', 'provincia',
        'distrito', 'urbanizacion', 'direccion', 'telefono', 'email', 'environment',
        'sol_user', 'sol_pass', 'gre_client_id', 'gre_client_secret', 'active',
    ];

    protected $hidden = ['sol_pass', 'certificate', 'gre_client_secret', 'password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'environment' => Environment::class,
            'sol_pass' => 'encrypted',
            'certificate' => 'encrypted',
            'gre_client_secret' => 'encrypted',
            'certificate_expires_at' => 'datetime',
            'active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    public function series(): HasMany
    {
        return $this->hasMany(Series::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function despatches(): HasMany
    {
        return $this->hasMany(Despatch::class);
    }

    public function summaries(): HasMany
    {
        return $this->hasMany(Summary::class);
    }

    public function voideds(): HasMany
    {
        return $this->hasMany(Voided::class);
    }

    public function isProduction(): bool
    {
        return $this->environment === Environment::PRODUCTION;
    }

    public function hasCertificate(): bool
    {
        return ! empty($this->getAttributes()['certificate'] ?? null);
    }

    /** Usuario SOL completo: RUC + usuario secundario (en beta: MODDATOS). */
    public function solUser(): string
    {
        return $this->isProduction() ? (string) $this->sol_user : 'MODDATOS';
    }

    public function solPass(): string
    {
        return $this->isProduction() ? (string) $this->sol_pass : 'moddatos';
    }

    public function mainBranch(): ?Branch
    {
        return $this->branches()->orderBy('code')->first();
    }
}
