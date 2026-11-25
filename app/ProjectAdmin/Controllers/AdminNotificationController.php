<?php

namespace App\ProjectAdmin\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AdminNotification;
use App\ProjectAdmin\Resources\AdminNotificationResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AdminNotificationController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | List Notifications
    |--------------------------------------------------------------------------
    */

    public function index(
        Request $request
    ): AnonymousResourceCollection {

        $adminId =
            auth('admin-api')->id();

        $notifications =
            AdminNotification::query()

                ->where(
                    'admin_user_id',
                    $adminId
                )

                ->when(
                    $request->status === 'unread',
                    fn ($query) =>
                        $query->whereNull(
                            'read_at'
                        )
                )

                ->when(
                    $request->status === 'read',
                    fn ($query) =>
                        $query->whereNotNull(
                            'read_at'
                        )
                )

                ->latest(
                    'created_at'
                )

                ->paginate(
                    min(
                        max(
                            (int) $request->input(
                                'per_page',
                                20
                            ),
                            1
                        ),
                        100
                    )
                );

        return AdminNotificationResource::collection(
            $notifications
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Unread Count
    |--------------------------------------------------------------------------
    */

    public function unreadCount(): JsonResponse
    {
        $count =
            AdminNotification::query()

                ->where(
                    'admin_user_id',
                    auth('admin-api')->id()
                )

                ->whereNull(
                    'read_at'
                )

                ->count();

        return response()->json([
            'unread_count' => $count,
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | Mark One As Read
    |--------------------------------------------------------------------------
    */

    public function markAsRead(
        int $id
    ): JsonResponse {

        $notification =
            AdminNotification::query()

                ->where(
                    'admin_user_id',
                    auth('admin-api')->id()
                )

                ->where(
                    'id',
                    $id
                )

                ->firstOrFail();

        if ($notification->read_at === null) {

            $notification->update([
                'read_at' => now(),
            ]);
        }

        return response()->json([
            'message' =>
                'Notification marked as read.',

            'data' =>
                new AdminNotificationResource(
                    $notification->fresh()
                ),
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | Mark All As Read
    |--------------------------------------------------------------------------
    */

    public function markAllAsRead(): JsonResponse
    {
        $updated =
            AdminNotification::query()

                ->where(
                    'admin_user_id',
                    auth('admin-api')->id()
                )

                ->whereNull(
                    'read_at'
                )

                ->update([
                    'read_at' => now(),
                ]);

        return response()->json([
            'message' =>
                'All notifications marked as read.',

            'updated_count' =>
                $updated,
        ]);
    }
}