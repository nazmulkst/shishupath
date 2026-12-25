<?php

namespace App\Filament\Resources\Lessons\Pages;

use App\Actions\Lessons\PublishLesson;
use App\Actions\Lessons\RequestLessonChanges;
use App\Actions\Lessons\SaveLesson;
use App\Actions\Lessons\SubmitLessonForReview;
use App\Actions\Lessons\UnpublishLesson;
use App\Enums\BlockType;
use App\Filament\Resources\Lessons\LessonResource;
use App\Models\Lesson;
use App\Models\LessonBlock;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * @property Lesson $record
 */
class EditLesson extends EditRecord
{
    protected static string $resource = LessonResource::class;

    /** Lesson::revision() as this page last showed it. */
    public ?string $seenRevision = null;

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $this->seenRevision = $this->record->revision();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')
                ->label(__('admin.lessons.preview'))
                ->color('gray')
                ->url(fn (): string => route('filament.admin.lessons.preview', $this->record))
                ->openUrlInNewTab(),
            Action::make('submit')
                ->label(__('admin.lessons.submit'))
                ->visible(fn (): bool => $this->user()->can('submit', $this->record))
                ->requiresConfirmation()
                ->action(fn () => $this->runWorkflow(fn () => app(SubmitLessonForReview::class)->handle($this->user(), $this->record))),
            Action::make('requestChanges')
                ->label(__('admin.lessons.request_changes'))
                ->color('warning')
                ->visible(fn (): bool => $this->user()->can('requestChanges', $this->record))
                ->schema([Textarea::make('note')->label(__('admin.lessons.note'))->required()])
                ->action(fn (array $data) => $this->runWorkflow(fn () => app(RequestLessonChanges::class)->handle($this->user(), $this->record, (string) $data['note']))),
            Action::make('publish')
                ->label(__('admin.lessons.publish'))
                ->color('success')
                ->visible(fn (): bool => $this->user()->can('publish', $this->record))
                ->requiresConfirmation()
                ->schema(fn (): array => $this->hasAudioLines() ? [
                    Checkbox::make('audio_checked')->label(__('admin.lessons.audio_checked'))->accepted(),
                ] : [])
                ->action(fn (array $data) => $this->runWorkflow(fn () => app(PublishLesson::class)->handle(
                    $this->user(),
                    $this->record,
                    audioChecked: (bool) ($data['audio_checked'] ?? false),
                    seen: (string) $this->seenRevision,
                ))),
            Action::make('unpublish')
                ->label(__('admin.lessons.unpublish'))
                ->color('danger')
                ->visible(fn (): bool => $this->user()->can('unpublish', $this->record))
                ->requiresConfirmation()
                ->action(fn () => $this->runWorkflow(fn () => app(UnpublishLesson::class)->handle($this->user(), $this->record))),
            LessonResource::deleteAction(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['content_blocks'] = $this->record->blocks()->get()
            ->map(fn (LessonBlock $block): array => ['type' => $block->type->value, 'data' => $block->content])
            ->all();

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Lesson $record */
        try {
            $saved = app(SaveLesson::class)->handle($this->user(), $record, $data, array_values($data['content_blocks'] ?? []));
            $this->seenRevision = $saved->revision();

            return $saved;
        } catch (ValidationException $e) {
            Notification::make()->title($e->validator->errors()->first())->danger()->send();

            throw new Halt;
        }
    }

    private function runWorkflow(callable $step): void
    {
        try {
            $step();
        } catch (ValidationException $e) {
            Notification::make()->title($e->validator->errors()->first())->danger()->send();

            return;
        }

        Notification::make()->title(__('admin.lessons.done'))->success()->send();
        $this->record->refresh();
        $this->refreshFormData(['status']);
    }

    private function hasAudioLines(): bool
    {
        return $this->record->blocks()->where('type', BlockType::Audio)->exists();
    }

    private function user(): User
    {
        /** @var User */
        return auth()->user();
    }
}
