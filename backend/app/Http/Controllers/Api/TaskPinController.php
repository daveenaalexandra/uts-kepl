<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TaskPinController extends Controller
{
    private const MAX_PINS = 3;

    public function store(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        return DB::transaction(function () use ($user, $id) {
            // Kunci baris pengguna: dua permintaan pin bersamaan diproses bergantian.
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $task = $user->tasks()->lockForUpdate()->findOrFail($id);

            if ($task->pin()->exists()) {
                return response()->json(['message' => 'Tugas sudah disematkan.', 'data' => $task->pin], 200);
            }

            if ($task->status === 'done') {
                throw ValidationException::withMessages([
                    'pin' => ['Tugas yang sudah selesai tidak dapat disematkan.'],
                ]);
            }

            if ($user->pins()->count() >= self::MAX_PINS) {
                throw ValidationException::withMessages([
                    'pin' => ['Maksimal '.self::MAX_PINS.' tugas dapat disematkan.'],
                ]);
            }

            $pin = $user->pins()->create(['task_id' => $task->id]);

            return response()->json(['message' => 'Tugas disematkan.', 'data' => $pin], 201);
        });
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $task = $request->user()->tasks()->findOrFail($id);
        $task->pin()->delete();

        return response()->json(['message' => 'Pin dilepas.']);
    }
}
