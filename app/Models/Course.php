<?php

namespace App\Models;

use App\Support\BanglaDigits;
use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One curriculum year + class + subject.
 */
#[Fillable(['curriculum_year_id', 'class_id', 'subject_id', 'content_locale'])]
class Course extends Model
{
    /** @use HasFactory<CourseFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<CurriculumYear, $this>
     */
    public function curriculumYear(): BelongsTo
    {
        return $this->belongsTo(CurriculumYear::class);
    }

    /**
     * @return BelongsTo<SchoolClass, $this>
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    /**
     * @return BelongsTo<Subject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /**
     * @return HasMany<Chapter, $this>
     */
    public function chapters(): HasMany
    {
        return $this->hasMany(Chapter::class)->orderBy('position');
    }

    /**
     * The English courses are in units, not chapters.
     */
    public function inUnits(): bool
    {
        return in_array($this->subject->slug, ['english', 'english-grammar'], true);
    }

    /**
     * "অধ্যায় ৩", or "ইউনিট ৩" for a book in units.
     */
    public function chapterNumber(int $position): string
    {
        return __($this->inUnits() ? 'public.unit_number' : 'public.chapter_number', ['number' => BanglaDigits::convert($position)]);
    }
}
