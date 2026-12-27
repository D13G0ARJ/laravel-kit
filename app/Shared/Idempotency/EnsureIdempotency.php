<?php

declare(strict_types=1);

namespace App\Shared\Idempotency;

use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs a submission at most once. The key is stored in the same transaction as
 * the work, so a retry after a lost response cannot create a second record and
 * a failed attempt leaves the key free to be used again.
 */
final class EnsureIdempotency
{
    public const string KEY_HEADER = 'Idempotency-Key';

    /** Sent by the offline queue, which needs a status and not a page. */
    public const string SYNC_HEADER = 'X-Offline-Sync';

    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header(self::KEY_HEADER);

        if ($request->isMethodSafe() || $key === null || $request->user() === null) {
            return $next($request);
        }

        abort_unless(Str::isUuid($key), 400, 'Invalid idempotency key.');

        return $this->runOnce($request, $next, $key);
    }

    private function runOnce(Request $request, Closure $next, string $key): Response
    {
        DB::beginTransaction();

        try {
            $this->claim($request, $key);
        } catch (UniqueConstraintViolationException) {
            DB::rollBack();

            return $this->replay($request, $key);
        }

        $response = $next($request);

        if ($this->failed($response)) {
            DB::rollBack();

            return $response;
        }

        DB::commit();

        return $this->isSync($request) ? response()->noContent() : $response;
    }

    private function claim(Request $request, string $key): void
    {
        ProcessedRequest::query()->create([
            'user_id' => $request->user()?->getAuthIdentifier(),
            'key' => $key,
            'fingerprint' => $this->fingerprint($request),
        ]);
    }

    private function replay(Request $request, string $key): Response
    {
        $known = ProcessedRequest::query()
            ->where('user_id', $request->user()?->getAuthIdentifier())
            ->where('key', $key)
            ->value('fingerprint');

        // Same key, other content: pretending it was saved would lose the edit.
        abort_unless($known === $this->fingerprint($request), 409, 'This form was already saved with other content.');

        if ($this->isSync($request)) {
            return response()->noContent();
        }

        Inertia::flash('toast', ['type' => 'info', 'message' => 'Ya se había guardado; no se duplicó.']);

        return back(303);
    }

    private function fingerprint(Request $request): string
    {
        return hash('sha256', $request->method().'|'.$request->path().'|'.json_encode($request->input()));
    }

    private function failed(Response $response): bool
    {
        // A validation error is a redirect: the exception is what gives it away.
        return $response->getStatusCode() >= 400 || ($response->exception ?? null) !== null;
    }

    private function isSync(Request $request): bool
    {
        return $request->hasHeader(self::SYNC_HEADER);
    }
}
