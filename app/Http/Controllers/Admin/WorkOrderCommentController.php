<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WorkOrder;
use Illuminate\Http\Request;

class WorkOrderCommentController extends Controller
{
    /**
     * Store a comment from an admin. Unlike the worker side there is no
     * assignment check: admins can comment on any work order.
     */
    public function store(Request $request, WorkOrder $workOrder)
    {
        $validated = $request->validate([
            'comment' => 'required|string',
        ]);

        $workOrder->comments()->create([
            'user_id' => auth()->id(),
            'comment' => $validated['comment'],
        ]);

        return back()->with('success', 'Comment added successfully.');
    }
}
