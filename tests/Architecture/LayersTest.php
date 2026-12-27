<?php

declare(strict_types=1);

use App\Http\Controllers\Controller;
use App\Shared\Listing\ListingQuery;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

arch('no debugging left behind')
    ->expect(['dd', 'dump', 'ray', 'var_dump', 'die'])->not->toBeUsed();

arch('env() is only read in config')
    ->expect('env')->not->toBeUsedIn('App');

arch('everything we write is strictly typed')
    ->expect(['App\Modules', 'App\Shared'])->toUseStrictTypes();

arch('controllers do not query, validate or decide: they delegate')
    ->expect('App\Modules\*\Http\Controllers')
    ->toExtend(Controller::class)
    ->toHaveSuffix('Controller')
    ->not->toUse([DB::class, 'Illuminate\Database\Eloquent\Builder', 'Illuminate\Support\Facades\Validator']);

arch('controllers only have resource methods')
    ->expect('App\Modules\*\Http\Controllers')
    ->not->toHavePublicMethodsBesides(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy', '__invoke']);

arch('actions do one thing')
    ->expect('App\Modules\*\Actions')
    ->toBeFinal()->toBeReadonly()->toHaveMethod('handle')
    ->not->toUse(['Illuminate\Http\Request', FormRequest::class, 'Inertia\Inertia']);

arch('data objects cannot change')
    ->expect('App\Modules\*\Data')->toBeFinal()->toBeReadonly();

arch('every table is paginated and filtered on the server')
    ->expect('App\Modules\*\Queries')->toExtend(ListingQuery::class);

arch('requests validate')
    ->expect('App\Modules\*\Http\Requests')->toExtend(FormRequest::class);

arch('shared code does not know the modules')
    ->expect('App\Shared')->not->toUse('App\Modules');
