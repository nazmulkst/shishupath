<?php

namespace App\Filament\Widgets;

use App\Enums\LessonStatus;
use App\Models\Chapter;
use App\Models\Lesson;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ContentStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $lessons = Lesson::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            Stat::make(__('admin.stats.chapters'), Chapter::count()),
            Stat::make(__('admin.stats.draft'), (int) ($lessons[LessonStatus::Draft->value] ?? 0)),
            Stat::make(__('admin.stats.in_review'), (int) ($lessons[LessonStatus::InReview->value] ?? 0)),
            Stat::make(__('admin.stats.published'), (int) ($lessons[LessonStatus::Published->value] ?? 0)),
        ];
    }
}
