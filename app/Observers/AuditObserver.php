<?php

namespace App\Observers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class AuditObserver
{
    /**
     * Mencatat aktivitas pembuatan data.
     */
    public function created(Model $model): void
    {
        $this->writeLog($model, 'created', $model->getAttributes());
    }

    /**
     * Mencatat perubahan data.
     */
    public function updated(Model $model): void
    {
        $changes = $this->filterChanges($model->getChanges());

        if (empty($changes)) {
            return;
        }

        $oldAttributes = [];

        foreach ($changes as $key => $value) {
            $oldAttributes[$key] = $model->getOriginal($key);
        }

        $this->writeLog(
            $model,
            'updated',
            $changes,
            $oldAttributes
        );
    }

    /**
     * Mencatat penghapusan data.
     */
    public function deleted(Model $model): void
    {
        $this->writeLog(
            $model,
            'deleted',
            $model->getAttributes(),
            null,
            true
        );
    }

    /**
     * Mencatat pemulihan data.
     */
    public function restored(Model $model): void
    {
        $this->writeLog($model, 'restored', $model->getAttributes());
    }

    /**
     * Menulis audit log dalam format JSON.
     */
    private function writeLog(
        Model $model,
        string $action,
        array $attributes,
        ?array $oldAttributes = null,
        bool $deleted = false
    ): void {
        $entity = strtolower(class_basename($model));

        $changes = [];

        foreach ($this->filterChanges($attributes) as $key => $value) {
            $changes[$key] = [
                'old' => $deleted
                    ? $value
                    : ($oldAttributes[$key] ?? null),
                'new' => $deleted ? null : $value,
            ];
        }

        Log::channel('audit')->info(
            $entity . '.' . $action,
            [
                'user_id' => Auth::guard('api')->id(),
                'id' => $model->getKey(),
                'changes' => $changes,
            ]
        );
    }

    /**
     * Menghapus kolom yang tidak perlu dicatat.
     */
    private function filterChanges(array $attributes): array
    {
        return array_diff_key($attributes, array_flip([
            'id',
            'created_at',
            'updated_at',
            'deleted_at',
        ]));
    }
}
