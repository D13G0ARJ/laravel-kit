<?php

declare(strict_types=1);

namespace App\Modules\Audit\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Audit\Models\AuditEntry;
use App\Modules\Audit\Queries\AuditListing;
use App\Shared\Listing\ListParams;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

final class AuditLogController extends Controller
{
    public function index(Request $request, AuditListing $listing): Response
    {
        Gate::authorize('viewAny', AuditEntry::class);

        return Inertia::render('audit-log/Index', [
            'table' => $listing->present(ListParams::fromRequest($request)),
        ]);
    }
}
