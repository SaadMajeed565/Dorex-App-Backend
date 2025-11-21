<?php

namespace App\Http\Controllers;

use App\Http\Requests\Complaint\ComplaintRequest;
use App\Http\Resources\Complaint\ComplaintResource;
use App\Models\Complaint;
use App\Services\ComplaintService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class ComplaintController extends Controller
{
    protected ComplaintService $complaintService;

    public function __construct(ComplaintService $complaintService)
    {
        $this->complaintService = $complaintService;
    }

    /**
     * Display a listing of complaints.
     */
    public function index(): JsonResponse
    {
        $complaints = Complaint::with(['customer.user', 'assignedEmployee.user'])
            ->latest()
            ->get();

        return response()->json([
            'status' => true,
            'complaints' => ComplaintResource::collection($complaints),
        ]);
    }

    /**
     * Store a newly created complaint.
     */
    public function store(ComplaintRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $complaint = DB::transaction(function () use ($validated) {
            return $this->complaintService->create($validated);
        });

        return response()->json([
            'status' => true,
            'message' => 'Complaint created successfully',
            'complaint' => new ComplaintResource($complaint->load(['customer.user', 'assignedEmployee.user'])),
        ], 201);
    }

    /**
     * Display the specified complaint.
     */
    public function show($id): JsonResponse
    {
        $complaint = Complaint::findOrFail($id);
        $complaint->load(['customer.user', 'assignedEmployee.user']);

        return response()->json([
            'status' => true,
            'message' => 'Complaint retrieved successfully',
            'complaint' => new ComplaintResource($complaint),
        ]);
    }

    /**
     * Update the specified complaint.
     */
    public function update(ComplaintRequest $request, $id): JsonResponse
    {
        $complaint = Complaint::findOrFail($id);
        $validated = $request->validated();

        $complaint = DB::transaction(function () use ($complaint, $validated) {
            return $this->complaintService->update($complaint, $validated);
        });

        return response()->json([
            'status' => true,
            'message' => 'Complaint updated successfully',
            'complaint' => new ComplaintResource($complaint->load(['customer.user', 'assignedEmployee.user'])),
        ]);
    }

    /**
     * Remove the specified complaint from storage.
     */
    public function destroy($id): JsonResponse
    {
        $complaint = Complaint::findOrFail($id);
        DB::transaction(function () use ($complaint) {
            $this->complaintService->delete($complaint);
        });

        return response()->json([
            'status' => true,
            'message' => 'Complaint deleted successfully',
        ]);
    }
}
