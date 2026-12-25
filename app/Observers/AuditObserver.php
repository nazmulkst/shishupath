<?php

namespace App\Observers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Records who created, changed or deleted content and staff accounts.
 * Only field names are stored, never values, so no personal data or
 * passwords reach the log. Parents are not staff and are never recorded.
 */
class AuditObserver
{
    private const IGNORED = ['created_at', 'updated_at', 'remember_token'];

    public function created(Model $model): void
    {
        $this->record($model, 'created', array_keys($model->getAttributes()));
    }

    public function updated(Model $model): void
    {
        $this->record($model, 'updated', array_keys($model->getChanges()));
    }

    public function deleted(Model $model): void
    {
        $this->record($model, 'deleted', []);
    }

    /**
     * @param  list<string>  $fields
     */
    private function record(Model $model, string $action, array $fields): void
    {
        if ($model instanceof User && $model->isParent() && $model->getOriginal('role') === null) {
            return;
        }

        $fields = array_values(array_diff($fields, self::IGNORED, [$model->getKeyName()]));

        if ($action === 'updated' && $fields === []) {
            return;
        }

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'auditable_type' => $model->getMorphClass(),
            'auditable_id' => $model->getKey(),
            'changed' => $fields,
        ]);
    }
}
