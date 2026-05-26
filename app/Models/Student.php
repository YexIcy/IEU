<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    protected function fullName(): Attribute
    {
        return Attribute::make(
            get: fn ($value, array $attributes) => $attributes['full_name']
                ?? trim(($attributes['first_name'] ?? '').' '.($attributes['last_name'] ?? '')),
        );
    }

    protected function studentId(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->matricula,
        );
    }

    public function groupMemberships(): HasMany
    {
        return $this->hasMany(GroupMembership::class);
    }

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class, 'group_memberships')
            ->withPivot(['joined_at', 'status'])
            ->withTimestamps();
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function courseSections(): BelongsToMany
    {
        return $this->belongsToMany(CourseSection::class, 'enrollments')
            ->withPivot(['status', 'enrollment_source', 'enrolled_at'])
            ->withTimestamps();
    }
}
