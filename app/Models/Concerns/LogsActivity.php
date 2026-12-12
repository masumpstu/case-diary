<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;

trait LogsActivity
{
    public static function bootLogsActivity(): void
    {
        foreach (['created', 'updated', 'deleted'] as $event) {
            static::$event(function ($model) use ($event) {
                if ($event === 'updated' && ! $model->wasChanged()) {
                    return;
                }
                ActivityLog::record($event, $model, $model->activityLabel());
            });
        }
    }

    public function activityLabel(): string
    {
        return class_basename($this).' #'.$this->getKey();
    }
}
