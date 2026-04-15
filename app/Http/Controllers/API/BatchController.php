<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Batch;
use App\Models\Farm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class BatchController extends Controller
{
    public function __construct()
    {
        // $this->middleware('auth:sanctum');
    }

    // Get all batches
    public function index(Request $request)
    {
        $user = $request->user();
        
        $query = Batch::with('farm');
        
        if ($user->role === 'farmer') {
            $query->whereHas('farm', function($q) use ($user) {
                $q->where('user_id', $user->id);
            });
        }
        
        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }
        
        // Filter by farm
        if ($request->has('farm_id')) {
            $query->where('farm_id', $request->farm_id);
        }
        
        $batches = $query->orderBy('created_at', 'desc')->paginate(20);
        
        return response()->json([
            'success' => true,
            'data' => $batches,
        ]);
    }

    // Get single batch
    public function show($id)
    {
        $batch = Batch::with('farm')->find($id);
        
        if (!$batch) {
            return response()->json(['message' => 'Batch not found'], 404);
        }
        
        return response()->json([
            'success' => true,
            'data' => $batch,
        ]);
    }

    // Create batch
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'farm_id' => 'required|exists:farms,id',
            'name' => 'required|string|max:255',
            'quantity' => 'required|numeric|min:0',
            'process_method' => 'required|string',
            'harvest_date' => 'required|date',
            'quality_score' => 'nullable|numeric|min:0|max:100',
            'roast_level' => 'nullable|string',
            'notes' => 'nullable|string',
            'tasting_notes' => 'nullable|array',
        ]);
        
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }
        
        // Check if farm belongs to user
        $farm = Farm::find($request->farm_id);
        $user = $request->user();
        
        if ($user->role !== 'admin' && $farm->user_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        
        // Generate QR code data
        $batchId = Str::random(10);
        
        $batch = Batch::create([
            'farm_id' => $request->farm_id,
            'name' => $request->name,
            'quantity' => $request->quantity,
            'quality_score' => $request->quality_score ?? 0,
            'process_method' => $request->process_method,
            'harvest_date' => $request->harvest_date,
            'roast_level' => $request->roast_level,
            'notes' => $request->notes,
            'tasting_notes' => $request->tasting_notes,
            'qr_code' => $batchId,
            'status' => 'active',
        ]);
        
        return response()->json([
            'success' => true,
            'message' => 'Batch created successfully',
            'data' => $batch,
        ], 201);
    }

    // Update batch
    public function update(Request $request, $id)
    {
        $batch = Batch::find($id);
        
        if (!$batch) {
            return response()->json(['message' => 'Batch not found'], 404);
        }
        
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'quantity' => 'sometimes|numeric|min:0',
            'quality_score' => 'sometimes|numeric|min:0|max:100',
            'process_method' => 'sometimes|string',
            'roast_level' => 'nullable|string',
            'notes' => 'nullable|string',
            'tasting_notes' => 'nullable|array',
            'status' => 'sometimes|in:pending,active,completed,archived',
        ]);
        
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }
        
        $batch->update($request->all());
        
        return response()->json([
            'success' => true,
            'message' => 'Batch updated successfully',
            'data' => $batch,
        ]);
    }

    // Delete batch
    public function destroy($id)
    {
        $batch = Batch::find($id);
        
        if (!$batch) {
            return response()->json(['message' => 'Batch not found'], 404);
        }
        
        $batch->delete();
        
        return response()->json([
            'success' => true,
            'message' => 'Batch deleted successfully'
        ]);
    }

    // Verify batch via QR code
    public function verify($qrCode)
    {
        $batch = Batch::where('qr_code', $qrCode)->with('farm.user')->first();
        
        if (!$batch) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid QR code'
            ], 404);
        }
        
        return response()->json([
            'success' => true,
            'data' => [
                'id' => $batch->id,
                'name' => $batch->name,
                'farm_name' => $batch->farm->name,
                'farm_location' => $batch->farm->location,
                'farmer_name' => $batch->farm->user->name,
                'quantity' => $batch->quantity,
                'quality_score' => $batch->quality_score,
                'quality_label' => $batch->quality_label,
                'process_method' => $batch->process_method,
                'harvest_date' => $batch->harvest_date,
                'roast_level' => $batch->roast_level,
                'tasting_notes' => $batch->tasting_notes,
                'blockchain_verified' => $batch->blockchain_verified,
                'blockchain_hash' => $batch->blockchain_hash,
                'created_at' => $batch->created_at,
            ]
        ]);
    }

    // Update blockchain verification
    public function updateBlockchain(Request $request, $id)
    {
        $batch = Batch::find($id);
        
        if (!$batch) {
            return response()->json(['message' => 'Batch not found'], 404);
        }
        
        $validator = Validator::make($request->all(), [
            'blockchain_hash' => 'required|string',
        ]);
        
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }
        
        $batch->update([
            'blockchain_hash' => $request->blockchain_hash,
            'blockchain_verified' => true,
        ]);
        
        return response()->json([
            'success' => true,
            'message' => 'Blockchain verification updated',
            'data' => $batch,
        ]);
    }
}