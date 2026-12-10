<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Purchase;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json([
            'data' => [
                'events' => [
                    'total' => Event::count(),
                    'published' => Event::where('status', 'published')->count(),
                    'live' => Event::where('status', 'live')->count(),
                ],
                'users' => [
                    'total' => User::count(),
                ],
                'purchases' => [
                    'total' => Purchase::count(),
                    'paid' => Purchase::where('status', 'paid')->count(),
                    'pending' => Purchase::where('status', 'pending')->count(),
                ],
                'revenue' => [
                    'paid_total' => (float) Purchase::where('status', 'paid')->sum('total_amount'),
                ],
                'tickets' => [
                    'total' => Ticket::count(),
                    'checked_in' => Ticket::whereNotNull('used_at')->count(),
                ],
            ],
        ]);
    }
}
