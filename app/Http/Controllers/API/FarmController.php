<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Farm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class FarmController extends Controller
{
    public function __construct()
    {
        // $this->middleware('auth:sanctum');
    }

    // Get all farms for authenticated user (farmers see their farms, admins see all)
    public function index(Request $request)
    {
        $user = $request->user();
        
        if ($user->role === 'admin') {
            $farms = Farm::with('user')->get();
        } else {
            $farms = Farm::where('user_id', $user->id)->with('user')->get();
        }

        return response()->json([
            'success' => true,
            'data' => $farms,
        ]);
    }

    // Get single farm
    public function show($id)
    {
        $farm = Farm::with(['user', 'batches', 'irrigationRecords'])->find($id);

        if (!$farm) {
            return response()->json([
                'success' => false,
                'message' => 'Farm not found'
            ], 404);
        }

        // Check authorization
        $user = auth()->user();
        if ($user->role !== 'admin' && $farm->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $farm,
        ]);
    }

    // Create farm
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'location' => 'required|string',
            'region' => 'required|string',
            'size' => 'required|numeric|min:0',
            'coffee_variety' => 'required|string',
            'elevation' => 'nullable|integer',
            'soil_type' => 'nullable|string',
            'description' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $farm = Farm::create([
            'user_id' => $request->user()->id,
            'name' => $request->name,
            'location' => $request->location,
            'region' => $request->region,
            'size' => $request->size,
            'coffee_variety' => $request->coffee_variety,
            'elevation' => $request->elevation,
            'soil_type' => $request->soil_type,
            'description' => $request->description,
            'trees_count' => $request->trees_count ?? 0,
            'status' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Farm created successfully',
            'data' => $farm,
        ], 201);
    }

    // Update farm
    public function update(Request $request, $id)
    {
        $farm = Farm::find($id);

        if (!$farm) {
            return response()->json(['message' => 'Farm not found'], 404);
        }

        // Check authorization
        $user = auth()->user();
        if ($user->role !== 'admin' && $farm->user_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'location' => 'sometimes|string',
            'size' => 'sometimes|numeric|min:0',
            'trees_count' => 'nullable|integer',
            'coffee_variety' => 'sometimes|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $farm->update($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Farm updated successfully',
            'data' => $farm,
        ]);
    }

    // Delete farm
    public function destroy($id)
    {
        $farm = Farm::find($id);

        if (!$farm) {
            return response()->json(['message' => 'Farm not found'], 404);
        }

        // Check authorization
        $user = auth()->user();
        if ($user->role !== 'admin' && $farm->user_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $farm->delete();

        return response()->json([
            'success' => true,
            'message' => 'Farm deleted successfully'
        ]);
    }

    // Get farm statistics
    public function stats($id)
    {
        $farm = Farm::with(['batches', 'irrigationRecords'])->find($id);

        if (!$farm) {
            return response()->json(['message' => 'Farm not found'], 404);
        }

        $stats = [
            'total_batches' => $farm->batches->count(),
            'total_production' => $farm->batches->sum('quantity'),
            'average_quality' => round($farm->batches->avg('quality_score'), 2),
            'total_water_used' => $farm->irrigationRecords->sum('water_amount'),
            'total_irrigation_events' => $farm->irrigationRecords->count(),
            'farm_health' => $this->calculateFarmHealth($farm),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    private function calculateFarmHealth($farm)
    {
        // Simple health calculation based on batches and quality
        $batchCount = $farm->batches->count();
        $avgQuality = $farm->batches->avg('quality_score');
        
        if ($batchCount === 0) return 0;
        
        return round(($avgQuality / 100) * 100, 2);
    }
}