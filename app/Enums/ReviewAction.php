<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ReviewAction: string implements HasLabel
{
    case Submitted = 'submitted';
    case ChangesRequested = 'changes_requested';
    case Published = 'published';
    case SelfPublishOverride = 'self_publish_override';
    case Unpublished = 'unpublished';

    public function getLabel(): string
    {
        return __('admin.review_actions.'.$this->value);
    }
}
