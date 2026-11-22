<?php

namespace App\Http\Controllers;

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
}
