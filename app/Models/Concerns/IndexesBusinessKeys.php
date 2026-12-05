<?php

namespace App\Models\Concerns;

use App\Support\Admin\BusinessKeys;

/**
 * Пази индекса „един бизнес, едно място“ (business_keys) в крак със записа: домейни и телефони се преизчисляват
 * само при създаване или когато някое от полетата им се е променило. Масови обновявания през toBase() го пропускат.
 */
trait IndexesBusinessKeys
{
    public static function bootIndexesBusinessKeys(): void
    {
        static::saved(function ($model) {
            if ($model->wasRecentlyCreated || $model->wasChanged(BusinessKeys::columns($model))) {
                BusinessKeys::reindex($model);
            }
        });
        static::deleted(fn ($model) => BusinessKeys::forget($model));
    }
}
