<?php

namespace App\Observers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class AuditObserver
{
    // Kolom yang tidak dimasukkan ke changes
    private const EXCLUDED = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function created(Model $model): void
    {
        $this->catat($model, 'created', $this->semuaKolom($model, true));
    }

    public function updated(Model $model): void
    {
        $changes = [];

        foreach ($model->getChanges() as $kolom => $baru) {
            if (in_array($kolom, self::EXCLUDED, true)) {
                continue;
            }
            $changes[$kolom] = ['old' => $model->getOriginal($kolom), 'new' => $baru];
        }

        // Kosong, misalnya event updated yang muncul saat restore: tidak ditulis
        if ($changes === []) {
            return;
        }

        $this->catat($model, 'updated', $changes);
    }

    public function deleted(Model $model): void
    {
        $this->catat($model, 'deleted', $this->semuaKolom($model, false));
    }

    public function restored(Model $model): void
    {
        $this->catat($model, 'restored', $this->semuaKolom($model, true));
    }

    // created dan restored: old = null. deleted: new = null.
    private function semuaKolom(Model $model, bool $baru): array
    {
        $changes = [];

        foreach ($model->getAttributes() as $kolom => $nilai) {
            if (in_array($kolom, self::EXCLUDED, true)) {
                continue;
            }
            $changes[$kolom] = $baru
                ? ['old' => null, 'new' => $nilai]
                : ['old' => $nilai, 'new' => null];
        }

        return $changes;
    }

    private function catat(Model $model, string $aksi, array $changes): void
    {
        $entitas = strtolower(class_basename($model));

        Log::channel('audit')->info("{$entitas}.{$aksi}", [
            'user_id' => auth('api')->id(),
            'id' => $model->getKey(),
            'changes' => $changes,
        ]);
    }
}