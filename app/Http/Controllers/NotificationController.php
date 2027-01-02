<?php
namespace App\Http\Controllers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;
class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('notifications.index', [
            'notifications' => $request->user()->notifications()->paginate(20),
        ]);
    }
    public function read(Request $request, DatabaseNotification $notification): RedirectResponse
    {
        $this->authorize('update', $notification);
        $notification->markAsRead();
        $route = $notification->data['action_route'] ?? null;
        $params = $notification->data['action_params'] ?? [];
        // Action routes from later stages (requests/orders) fall back safely.
        if ($route && Route::has($route)) {
            try { return redirect()->route($route, $params); } catch (\Throwable) { /* fall through */ }
        }
        return redirect()->route('notifications.index');
    }
    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();
        return back()->with('status', __('notifications.all_read'));
    }
}
