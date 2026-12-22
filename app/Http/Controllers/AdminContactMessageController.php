<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;

class AdminContactMessageController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->query('filter') === 'unread' ? 'unread' : 'all';

        $messages = ContactMessage::query()
            ->when($filter === 'unread', fn ($query) => $query->where('is_read', false))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $unreadCount = ContactMessage::query()->where('is_read', false)->count();

        return view('admin.messages.index', compact('messages', 'filter', 'unreadCount'));
    }

    public function show(ContactMessage $message)
    {
        return view('admin.messages.show', compact('message'));
    }

    public function markRead(ContactMessage $message, ActivityLogger $logger)
    {
        if (! $message->is_read) {
            $before = $message->getAttributes();
            $message->markAsRead();
            $logger->updated($message, $before, 'تعليم رسالة تواصل كمقروءة');
        }

        return back()->with('success', 'تم تعليم الرسالة كمقروءة.');
    }

    public function markAllRead()
    {
        $updated = ContactMessage::query()
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return back()->with(
            'success',
            $updated > 0
                ? 'تم تعليم ' . $updated . ' رسالة كمقروءة.'
                : 'لا توجد رسائل غير مقروءة حالياً.'
        );
    }

    public function destroy(ContactMessage $message, ActivityLogger $logger)
    {
        $label = 'رسالة تواصل من ' . $message->name;
        $message->delete();

        $logger->deleted($message, $label);

        return redirect()
            ->route('admin.messages.index')
            ->with('success', 'تم حذف الرسالة بنجاح.');
    }
}
