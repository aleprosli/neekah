<?php

namespace App\Http\Controllers\Lindung\Panel;

use App\Http\Controllers\Controller;
use App\Models\Lindung\AuditLog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;

/**
 * The Lindung audit trail, newest first. Read-only: there is no route that
 * changes or removes an entry, and the model refuses it too.
 */
class AuditLogController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', AuditLog::class);

        return view('lindung.panel.audit.index', [
            'columns' => [
                ['key' => 'when', 'label' => __('lindung.panel.audit.when')],
                ['key' => 'who', 'label' => __('lindung.panel.audit.who')],
                ['key' => 'action', 'label' => __('lindung.panel.audit.action')],
                ['key' => 'record', 'label' => __('lindung.panel.audit.record')],
                ['key' => 'changes', 'label' => __('lindung.panel.audit.changes')],
            ],
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', AuditLog::class);

        $logs = AuditLog::query()
            ->with('user')
            ->when($request->string('search')->trim()->toString(), function ($query, string $keyword): void {
                $like = '%'.$keyword.'%';
                $query->where(fn ($query) => $query->where('action', 'like', $like)
                    ->orWhereHas('user', fn ($user) => $user->where('name', 'like', $like)->orWhere('email', 'like', $like)));
            })
            ->orderByDesc('id')
            ->paginate(min($request->integer('per_page', 25), 100));

        return response()->json([
            'data' => $logs->getCollection()->map(fn (AuditLog $log): array => [
                'id' => $log->id,
                'when' => $log->created_at->translatedFormat('j M Y, g:i:s A'),
                'who' => $log->user?->name ?? __('lindung.panel.audit.system'),
                'action' => Lang::has('lindung.audit_actions.'.$log->action) ? __('lindung.audit_actions.'.$log->action) : $log->action,
                'record' => $log->record_type ? $log->record_type.' #'.$log->record_id : '—',
                'changes' => self::describe($log),
            ])->all(),
            'meta' => [
                'total' => $logs->total(),
                'per_page' => $logs->perPage(),
                'current_page' => $logs->currentPage(),
                'last_page' => $logs->lastPage(),
            ],
        ]);
    }

    private static function describe(AuditLog $log): string
    {
        $line = fn (?array $values): string => collect($values ?? [])
            ->map(fn (mixed $value, string $key): string => $key.': '.(is_scalar($value) ? (string) $value : json_encode($value)))
            ->implode(', ');

        return trim(implode(' → ', array_filter([$line($log->old_values), $line($log->new_values)]))) ?: '—';
    }
}
