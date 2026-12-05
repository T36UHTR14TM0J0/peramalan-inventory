<?php

namespace App\Http\Controllers;

use App\Models\NotificationRead;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    protected NotificationService $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * Endpoint API JSON untuk mengambil notifikasi aktif pengguna secara real-time.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $this->notificationService->getNotificationsForUser($user);

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }

    /**
     * Menandai satu atau beberapa notifikasi sebagai sudah dibaca oleh pengguna.
     */
    public function markAsRead(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'notification_id' => 'nullable|string|max:191',
            'notification_ids' => 'nullable|array',
            'notification_ids.*' => 'string|max:191',
        ]);

        $keys = [];
        if (! empty($validated['notification_id'])) {
            $keys[] = $validated['notification_id'];
        }
        if (! empty($validated['notification_ids'])) {
            $keys = array_merge($keys, $validated['notification_ids']);
        }

        $now = now();
        foreach (array_unique($keys) as $key) {
            NotificationRead::firstOrCreate(
                ['user_id' => $user->id, 'notification_key' => $key],
                ['read_at' => $now]
            );
        }

        $data = $this->notificationService->getNotificationsForUser($user);

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }
}
