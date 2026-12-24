<?php

namespace App\Filament\Resources\Lessons\Pages;

use App\Actions\Lessons\SaveLesson;
use App\Filament\Resources\Lessons\LessonResource;
use App\Models\User;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreateLesson extends CreateRecord
{
    protected static string $resource = LessonResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        /** @var User $user */
        $user = auth()->user();

        try {
            return app(SaveLesson::class)->handle($user, null, $data, array_values($data['content_blocks'] ?? []));
        } catch (ValidationException $e) {
            Notification::make()->title($e->validator->errors()->first())->danger()->send();

            throw new Halt;
        }
    }
}
