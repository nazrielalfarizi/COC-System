<?php

namespace App\Http\Controllers;

use App\Models\CocNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $items = $request->user()->cocNotifications()->paginate(20);
        return view('notifications.index', compact('items'));
    }

    public function open(Request $request, CocNotification $notification)
    {
        abort_unless($notification->user_id === $request->user()->id, 403);
        $notification->update(['read_at' => $notification->read_at ?? now()]);
        return redirect($notification->url ?? route('notifications.index'));
    }

    public function readAll(Request $request)
    {
        $request->user()->cocNotifications()->whereNull('read_at')->update(['read_at' => now()]);
        return back();
    }
}
