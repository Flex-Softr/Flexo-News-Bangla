<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ReorderRecords;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Target of the drag-and-drop lists (public/js/admin.js). */
class ReorderController extends Controller
{
    public function __invoke(Request $request, string $type, ReorderRecords $reorder): JsonResponse
    {
        abort_unless(in_array($type, ReorderRecords::types(), true), 404);

        $data = $request->validate(['ids' => ['required', 'array', 'max:500'], 'ids.*' => ['integer']]);

        $reorder($type, $data['ids']);

        return response()->json(['ok' => true]);
    }
}
