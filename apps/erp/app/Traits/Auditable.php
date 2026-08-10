<?php

namespace App\Traits;

use App\Services\AuditLogService;
use Illuminate\Support\Facades\App;

trait Auditable
{
    public static function bootAuditable()
    {
        static::created(function ($model) {
            $model->logAction('CREATE', null, $model->getAttributes());
        });

        static::updated(function ($model) {
            $oldData = array_intersect_key($model->getOriginal(), $model->getDirty());
            $newData = $model->getDirty();
            $model->logAction('UPDATE', $oldData, $newData);
        });

        static::deleted(function ($model) {
            $model->logAction('DELETE', $model->getAttributes(), null);
        });
    }

    protected function logAction(string $action, ?array $old, ?array $new)
    {
        $auditService = App::make(AuditLogService::class);
        $auditService->log($action, $this->getTable(), $old, $new);
    }
}
