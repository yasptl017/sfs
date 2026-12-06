<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'username',
        'role',
        'division_id',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    public const ROLE_ADMIN = 'admin';
    public const ROLE_DIVISION = 'division';
    public const ROLE_RANGE = 'range';
    public const ROLE_ACF = 'acf';   // Assistant Conservator of Forests: verifies the vouchers of the ranges assigned to it
    public const ROLE_SCANNER = 'scanner';   // clerk who only scans vouchers received at the Division

    public function division(): BelongsTo
    {
        return $this->belongsTo(User::class, 'division_id');
    }

    public function ranges(): HasMany
    {
        return $this->hasMany(User::class, 'division_id')->where('role', self::ROLE_RANGE);
    }

    /**
     * The units that hold allotments and enter vouchers: the Division office itself (shown as "Division", first) and its ranges.
     * Division's own vouchers are stored under the division login, so every report that lists or scopes by range must use this.
     *
     * @return \Illuminate\Support\Collection<int, object{id: int, name: string}>
     */
    public function units(): \Illuminate\Support\Collection
    {
        $units = $this->ranges()->orderBy('name')->get(['id', 'name'])->map(fn ($r) => (object) ['id' => $r->id, 'name' => $r->name]);

        return $this->isDivision() ? $units->prepend((object) ['id' => $this->id, 'name' => 'Division']) : $units;
    }

    /** @return \Illuminate\Support\Collection<int, int> */
    public function unitIds(): \Illuminate\Support\Collection
    {
        return $this->units()->pluck('id');
    }

    public function officeProfile(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(OfficeProfile::class);
    }

    public function getOrCreateOfficeProfile(): OfficeProfile
    {
        return $this->officeProfile()->firstOrCreate(
            ['user_id' => $this->id],
            [
                'office_name' => $this->name,
                'office_name_gujarati' => $this->isRange() ? 'પરિક્ષેત્ર વન કચેરી' : 'સામાજિક વનીકરણ વિભાગ',
                'officer_designation' => $this->isRange() ? 'Range Forest Officer' : 'Deputy Conservator of Forests',
                'officer_designation_gujarati' => $this->isRange() ? 'પરિક્ષેત્ર વન અધિકારી' : 'નાયબ વન સંરક્ષક',
            ]
        );
    }

    public function isDivision(): bool
    {
        return $this->role === 'division';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isAcf(): bool
    {
        return $this->role === self::ROLE_ACF;
    }

    /** The ranges an ACF verifies. */
    public function acfRanges(): HasMany
    {
        return $this->hasMany(User::class, 'acf_user_id');
    }

    public function isScanner(): bool
    {
        return $this->role === self::ROLE_SCANNER;
    }

    public function isRange(): bool
    {
        return $this->role === 'range';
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
        ];
    }
}
