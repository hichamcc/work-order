<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TruckInspection;
use App\Models\TruckInspectionRecord;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\MaponService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TruckInspectionController extends Controller
{
    /**
     * Trucks, defaulting to the ones flagged as needing inspection.
     *
     * The truck list is the same one the oil service page uses, so a truck can
     * be flagged whether or not it has an oil alert against it.
     */
    public function index(Request $request, MaponService $mapon)
    {
        $filter = $request->input('filter', 'needs_inspection');
        $search = $request->input('search');

        $flagged = TruckInspection::with(['workOrder.assignedTo', 'flaggedBy'])
            ->get()
            ->keyBy('truck_number');

        // Every Mapon truck is listed, with its inspection row when it has one.
        $rows = collect($mapon->unitsForSelect())
            ->map(function (array $unit) use ($flagged) {
                $inspection = $flagged->get($unit['number']);

                return [
                    'truck_number' => $unit['number'],
                    'label' => $unit['label'],
                    'inspection' => $inspection,
                    'needs_inspection' => (bool) $inspection?->needs_inspection,
                ];
            });

        if ($filter === 'needs_inspection') {
            $rows = $rows->filter(fn (array $row) => $row['needs_inspection']);
        }

        if ($search) {
            $rows = $rows->filter(
                fn (array $row) => stripos($row['truck_number'], $search) !== false
                    || stripos((string) $row['label'], $search) !== false
            );
        }

        $rows = $rows->sortByDesc('needs_inspection')->values();

        $counts = [
            'needs_inspection' => TruckInspection::needingInspection()->count(),
            'all' => count($mapon->unitsForSelect()),
        ];

        $page = max(1, (int) $request->input('page', 1));
        $perPage = 25;

        $trucks = new \Illuminate\Pagination\LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $workers = User::whereHas('role', function ($q) {
            $q->where('slug', 'worker');
        })->orderBy('name')->get();

        $countries = TruckInspection::COUNTRIES;

        return view('admin.truck-inspections.index', compact('trucks', 'filter', 'counts', 'workers', 'countries'));
    }

    /**
     * Flag a truck as needing inspection, with the country and date.
     */
    public function flag(Request $request)
    {
        $validated = $request->validate([
            'truck_number' => ['required', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:64'],
            'inspection_date' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        TruckInspection::updateOrCreate(
            ['truck_number' => $validated['truck_number']],
            [
                'needs_inspection' => true,
                'country' => $validated['country'] ?? null,
                'inspection_date' => $validated['inspection_date'] ?? null,
                'note' => $validated['note'] ?? null,
                'flagged_at' => now(),
                'flagged_by' => auth()->id(),
            ]
        );

        return back()->with('success', "{$validated['truck_number']} marked as needing inspection.");
    }

    /**
     * Raise a work order for a flagged truck.
     */
    public function assign(Request $request, TruckInspection $inspection)
    {
        $validated = $request->validate([
            'assigned_to' => ['required', 'exists:users,id'],
            'due_date' => ['nullable', 'date'],
        ]);

        if ($inspection->work_order_id) {
            return back()->with('error', 'This truck already has a work order.');
        }

        $details = collect([
            $inspection->country_name ? 'Country: '.$inspection->country_name : null,
            $inspection->inspection_date ? 'Date: '.$inspection->inspection_date->format('d.m.Y') : null,
            $inspection->note,
        ])->filter()->implode("\n");

        try {
            DB::beginTransaction();

            $workOrder = WorkOrder::create([
                'title' => 'TRUCK INSPECTION - '.$inspection->truck_number,
                'description' => trim("Inspection for truck {$inspection->truck_number}.\n".$details),
                'assigned_to' => $validated['assigned_to'],
                'created_by' => auth()->id(),
                'status' => 'new',
                'priority' => 'medium',
                'due_date' => $validated['due_date'] ?? null,
                'asset_type' => 'truck',
                'truck_number' => $inspection->truck_number,
            ]);

            $inspection->update(['work_order_id' => $workOrder->id]);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->with('error', 'Could not create the work order: '.$e->getMessage());
        }

        return back()->with('success', "Work order #{$workOrder->id} created for {$inspection->truck_number}.");
    }

    /**
     * Record the inspection and take the truck off the list.
     */
    public function complete(Request $request, TruckInspection $inspection)
    {
        $validated = $request->validate([
            'country' => ['nullable', 'string', 'max:64'],
            'inspection_date' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $user = auth()->user();
        $isAssignedWorker = $inspection->work_order_id
            && $inspection->workOrder
            && $inspection->workOrder->assigned_to === $user->id;

        if (! $user->isAdmin() && ! $isAssignedWorker) {
            abort(403, 'You cannot complete this inspection.');
        }

        try {
            DB::beginTransaction();

            TruckInspectionRecord::create([
                'truck_number' => $inspection->truck_number,
                'country' => $validated['country'] ?? $inspection->country,
                'inspection_date' => $validated['inspection_date'] ?? $inspection->inspection_date,
                'note' => $validated['note'] ?? $inspection->note,
                'work_order_id' => $inspection->work_order_id,
                'recorded_by' => $user->id,
                'inspected_at' => now(),
            ]);

            // Cleared for the next cycle, keeping only when it was last done.
            $inspection->update([
                'needs_inspection' => false,
                'country' => null,
                'inspection_date' => null,
                'note' => null,
                'flagged_at' => null,
                'flagged_by' => null,
                'work_order_id' => null,
                'last_inspected_at' => now(),
            ]);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->with('error', 'Could not record the inspection: '.$e->getMessage());
        }

        return back()->with('success', "{$inspection->truck_number} marked as inspected.");
    }

    /**
     * Inspection history, optionally narrowed to one truck.
     */
    public function history(Request $request)
    {
        $query = TruckInspectionRecord::with(['workOrder', 'recordedBy']);

        if ($request->filled('truck_number')) {
            $query->where('truck_number', $request->truck_number);
        }

        $records = $query->orderByDesc('inspected_at')->paginate(25)->withQueryString();

        $truckNumbers = TruckInspectionRecord::query()
            ->distinct()
            ->orderBy('truck_number')
            ->pluck('truck_number');

        return view('admin.truck-inspections.history', compact('records', 'truckNumbers'));
    }
}
