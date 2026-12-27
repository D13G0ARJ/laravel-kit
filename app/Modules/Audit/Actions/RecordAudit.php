<?php

declare(strict_types=1);

namespace App\Modules\Audit\Actions;

use App\Modules\Audit\Models\AuditEntry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Call it inside the same transaction as the change it describes.
 */
final readonly class RecordAudit
{
    /**
     * @param  array<string, mixed>  $details  Never passwords, tokens or personal data.
     */
    public function handle(string $action, Model $subject, array $details = []): AuditEntry
    {
        return AuditEntry::query()->create([
            'user_id' => Auth::id(),
            'action' => $action,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'details' => $details,
        ]);
    }
}
