<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class School extends Model
{
    use HasFactory;

    protected $fillable = [
        'npsn',
        'name',
        'address',
        'phone',
        'email',
        'logo_path',
        'stamp_path',
        'headmaster_signature_path',
        'headmaster_name',
        'headmaster_nip',
        'timezone',
        'latitude',
        'longitude',
        'geofence_radius_meters',
        'is_active',
        'max_students',
        'storage_quota_mb',
        'used_storage_bytes',
    ];

    /**
     * In-memory per-request memoization of school settings keyed by school_id.
     *
     * @var array<int, array<string, mixed>>
     */
    protected static array $settingsMemo = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
            'geofence_radius_meters' => 'integer',
            'max_students' => 'integer',
            'storage_quota_mb' => 'integer',
            'used_storage_bytes' => 'integer',
        ];
    }

    public function settings(): HasMany
    {
        return $this->hasMany(SchoolSetting::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function academicYears(): HasMany
    {
        return $this->hasMany(AcademicYear::class);
    }

    public function majors(): HasMany
    {
        return $this->hasMany(Major::class);
    }

    public function classes(): HasMany
    {
        return $this->hasMany(SchoolClass::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function teachers(): HasMany
    {
        return $this->hasMany(Teacher::class);
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        if (! array_key_exists($this->id, self::$settingsMemo)) {
            self::$settingsMemo[$this->id] = $this->settings()
                ->pluck('value', 'key')
                ->all();
        }

        if (array_key_exists($key, self::$settingsMemo[$this->id])) {
            return self::$settingsMemo[$this->id][$key];
        }

        return $default ?? config("vokalearn.default_school_settings.{$key}");
    }

    public static function flushSettingsMemo(?int $schoolId = null): void
    {
        if ($schoolId === null) {
            self::$settingsMemo = [];
        } else {
            unset(self::$settingsMemo[$schoolId]);
        }
    }

    public function getLogoUrlAttribute(): ?string
    {
        if (! $this->logo_path) {
            return null;
        }

        return Storage::disk('public')->exists($this->logo_path)
            ? asset('storage/'.$this->logo_path)
            : null;
    }

    public function activeAcademicYear(): ?AcademicYear
    {
        return $this->academicYears()->where('is_active', true)->first();
    }

    public function timezoneAbbreviation(): string
    {
        return match ($this->timezone) {
            'Asia/Makassar' => 'WITA',
            'Asia/Jayapura' => 'WIT',
            default => 'WIB',
        };
    }
}
