<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Throwable;

class AdminActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $actionLabels = ActivityLog::actionLabels();
        $subjectTypes = ActivityLog::subjectTypes();

        $action = array_key_exists((string) $request->action, $actionLabels) ? $request->action : null;
        $type = array_key_exists((string) $request->type, $subjectTypes) ? $request->type : null;
        $userId = $request->integer('user') ?: null;
        $search = trim((string) $request->q);
        $from = $this->validDate($request->from);
        $to = $this->validDate($request->to);

        $query = ActivityLog::with('user')->latest('id');

        if ($action) {
            $query->where('action', $action);
        }

        if ($type) {
            $query->where('subject_type', $subjectTypes[$type]['class']);
        }

        if ($userId) {
            $query->where('user_id', $userId);
        }

        if ($search !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';

            $query->where(function ($q) use ($like) {
                $q->where('subject_label', 'like', $like)
                    ->orWhere('ip_address', 'like', $like)
                    ->orWhereHas('user', function ($user) use ($like) {
                        $user->where('name', 'like', $like)->orWhere('email', 'like', $like);
                    });
            });
        }

        if ($from) {
            $query->whereDate('created_at', '>=', $from);
        }

        if ($to) {
            $query->whereDate('created_at', '<=', $to);
        }

        $logs = $query->paginate(20)->withQueryString();

        $admins = User::where('role', 'admin')->orderBy('name')->get(['id', 'name']);

        $counts = [
            'total' => ActivityLog::count(),
            'today' => ActivityLog::whereDate('created_at', today())->count(),
            'deleted' => ActivityLog::where('action', 'deleted')->count(),
        ];

        return view('admin.activity.index', compact(
            'logs',
            'actionLabels',
            'subjectTypes',
            'action',
            'type',
            'userId',
            'search',
            'from',
            'to',
            'admins',
            'counts'
        ));
    }

    private function validDate(?string $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (Throwable) {
            return null;
        }
    }
}
