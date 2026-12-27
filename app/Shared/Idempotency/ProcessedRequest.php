<?php

declare(strict_types=1);

namespace App\Shared\Idempotency;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $user_id
 * @property string $key
 * @property string $fingerprint
 */
#[Fillable(['user_id', 'key', 'fingerprint'])]
class ProcessedRequest extends Model
{
    use MassPrunable;

    public const ?string UPDATED_AT = null;

    /**
     * Longer than the browser keeps a pending submission.
     *
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<', now()->subDays(30));
    }
}
