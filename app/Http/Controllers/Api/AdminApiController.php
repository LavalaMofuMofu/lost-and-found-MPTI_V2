<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\FoundItem;
use App\Services\RetentionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminApiController extends Controller
{
    public function dashboard(RetentionService $retention): JsonResponse
    {
        return response()->json(['data' => $retention->stats()]);
    }

    public function expiring(RetentionService $retention): JsonResponse
    {
        return response()->json(['data' => $retention->expiring()->map(fn (FoundItem $i) => [
            'code' => $i->code, 'title' => $i->title, 'drop_point' => $i->dropPoint->name, 'status' => $i->status, 'expires_at' => $i->expires_at->toIso8601String(),
        ])]);
    }

    public function dispose(Request $request, FoundItem $item, RetentionService $retention): JsonResponse
    {
        $data = $request->validate(['method' => ['required', 'in:dimusnahkan,dihibahkan'], 'notes' => ['nullable', 'string', 'max:500']]);
        $d = $retention->dispose($item, $data['method'], $data['notes'] ?? null, $request->user());

        return response()->json(['data' => ['code' => $item->code, 'method' => $d->method, 'disposed_at' => $d->disposed_at->toIso8601String()]], 201);
    }

    public function auditLogs(): JsonResponse
    {
        $page = AuditLog::with('user')->latest('id')->paginate(50);

        return response()->json([
            'data' => collect($page->items())->map(fn (AuditLog $l) => ['user' => $l->user?->name, 'action' => $l->action, 'entity' => $l->entity_type, 'entity_id' => $l->entity_id, 'ip' => $l->ip_address, 'at' => $l->created_at->toIso8601String()]),
            'meta' => ['page' => $page->currentPage(), 'per_page' => $page->perPage(), 'total' => $page->total()],
        ]);
    }
}
