<?php

namespace App\Http\View\Composers;

use App\Services\NotificationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NotificationComposer
{
    protected NotificationService $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    public function compose(View $view): void
    {
        $user = Auth::user();
        $notifications = $this->notificationService->getNotificationsForUser($user);

        $view->with('notificationData', $notifications);
    }
}
