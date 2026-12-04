<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('audit.view'), 403);

        $q = trim((string) $request->query('q'));

        $activities = Activity::query()
            ->with(['causer', 'subject'])
            ->when($q !== '', fn ($query) => $query->where('description', 'like', "%{$q}%"))
            ->when($request->filled('log_name'), fn ($query) => $query->where('log_name', $request->query('log_name')))
            ->when($request->filled('user_id'), fn ($query) => $query->where('causer_id', $request->query('user_id'))->where('causer_type', User::class))
            ->when($request->filled('from'), fn ($query) => $query->whereDate('created_at', '>=', $request->query('from')))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('created_at', '<=', $request->query('to')))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $stats = [
            'today' => Activity::query()->whereDate('created_at', today())->count(),
            'users' => Activity::query()->whereDate('created_at', '>=', today()->subDays(30))->distinct('causer_id')->count('causer_id'),
            'modules' => Activity::query()->distinct('log_name')->count('log_name'),
            'total' => Activity::query()->count(),
        ];

        $logNames = Activity::query()->whereNotNull('log_name')->distinct()->orderBy('log_name')->pluck('log_name');
        $users = User::query()->orderBy('name')->get(['id', 'name']);

        return view('audit.index', compact('activities', 'stats', 'logNames', 'users', 'q'));
    }
}