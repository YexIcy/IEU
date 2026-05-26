<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function courseSections(): HasMany
    {
        return $this->hasMany(CourseSection::class);
    }

    public function academicPeriods(): BelongsToMany
    {
        return $this->belongsToMany(AcademicPeriod::class)
            ->withTimestamps();
    }

    public function programSubjects(): HasMany
    {
        return $this->hasMany(ProgramSubject::class);
    }

    public function programs(): BelongsToMany
    {
        return $this->belongsToMany(Program::class, 'program_subject')
            ->withPivot(['quarter_number', 'is_required', 'sort_order'])
            ->withTimestamps();
    }
}
