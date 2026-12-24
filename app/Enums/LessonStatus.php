<?php

namespace App\Enums;

enum LessonStatus: string
{
    case Draft = 'draft';
    case InReview = 'in_review';
    case Published = 'published';
}
