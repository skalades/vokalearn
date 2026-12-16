<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'school_id',
        'name',
        'email',
        'password',
        'role',
        'phone_wa',
        'avatar_path',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function teacher(): HasOne
    {
        return $this->hasOne(Teacher::class);
    }

    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    public function children(): HasMany
    {
        return $this->hasMany(Student::class, 'parent_user_id');
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super-admin';
    }

    protected ?bool $isHomeroomCache = null;

    protected ?bool $isKajurCache = null;

    public function hasRole(string|array $roles): bool
    {
        $roles = (array) $roles;

        if (in_array($this->role, $roles, true)) {
            return true;
        }

        // Allow teachers assigned as homeroom/kajur to exercise those contextual roles too.
        if ($this->teacher) {
            if (in_array('wali-kelas', $roles, true)) {
                $this->isHomeroomCache ??= $this->teacher->homeroomClasses()->exists();
                if ($this->isHomeroomCache) {
                    return true;
                }
            }
            if (in_array('kepala-jurusan', $roles, true)) {
                $this->isKajurCache ??= $this->teacher->headedMajors()->exists();
                if ($this->isKajurCache) {
                    return true;
                }
            }
            if (in_array('guru-mapel', $roles, true) && in_array($this->role, ['wali-kelas', 'kepala-jurusan', 'guru-piket'], true)) {
                return true;
            }
        }

        return false;
    }

    public function roleLabel(): string
    {
        return config("vokalearn.roles.{$this->role}", ucfirst(str_replace('-', ' ', $this->role)));
    }

    public function dashboardRouteName(): string
    {
        return match ($this->role) {
            'super-admin' => 'super-admin.dashboard',
            'admin-sekolah' => 'admin.dashboard',
            'kepala-sekolah' => 'principal.dashboard',
            'kepala-jurusan' => 'kajur.dashboard',
            'wali-kelas' => 'homeroom.dashboard',
            'guru-piket' => 'piket.dashboard',
            'guru-mapel' => 'teacher.dashboard',
            'siswa' => 'student.home',
            'orang-tua' => 'parent.dashboard',
            default => 'login',
        };
    }
}
