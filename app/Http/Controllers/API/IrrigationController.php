<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\IrrigationRecord;
use App\Models\Farm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;

class IrrigationController extends Controller
{
    public function __construct()
    {
        // $this->middleware('auth:sanctum');
    }

    // Get irrigation records
    public function index(Request $request)
    {
        $user = $request->user();
        
        $query = IrrigationRecord::with('farm');
        
        if ($user->role === 'farmer') {
            $query->whereHas('farm', function($q) use ($user) {
                $q->where('user_id', $user->id);
            });
        }
        
        if ($request->has('farm_id')) {
            $query->where('farm_id', $request->farm_id);
        }
        
        if ($request->has('start_date')) {
            $query->whereDate('applied_at', '>=', $request->start_date);
        }
        
        if ($request->has('end_date')) {
            $query->whereDate('applied_at', '<=', $request->end_date);
        }
        
        $records = $query->orderBy('applied_at', 'desc')->paginate(20);
        
        return response()->json([
            'success' => true,
            'data' => $records,
        ]);
    }

    // Get AI irrigation recommendation
    public function getRecommendation(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'farm_id' => 'required|exists:farms,id',
            'soil_moisture' => 'required|numeric|min:0|max:100',
            'temperature' => 'required|numeric',
            'humidity' => 'required|numeric|min:0|max:100',
        ]);
        
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }
        
        // Simple AI logic (can be replaced with actual ML model)
        $soilMoisture = $request->soil_moisture;
        $temperature = $request->temperature;
        $humidity = $request->humidity;
        
        // Calculate water amount based on conditions
        $waterAmount = 200; // base amount in liters
        
        if ($soilMoisture < 30) {
            $waterAmount = 350;
            $reason = "Critical soil moisture level detected. Immediate irrigation required.";
        } elseif ($soilMoisture < 50) {
            $waterAmount = 250;
            $reason = "Soil moisture below optimal level. Recommended irrigation to maintain health.";
        } elseif ($soilMoisture < 70) {
            $waterAmount = 150;
            $reason = "Soil moisture at acceptable level. Light irrigation recommended.";
        } else {
            $waterAmount = 50;
            $reason = "Soil moisture optimal. Minimal irrigation needed.";
        }
        
        // Adjust for temperature
        if ($temperature > 35) {
            $waterAmount += 50;
            $reason .= " High temperature detected. Increasing water amount.";
        } elseif ($temperature < 20) {
            $waterAmount -= 30;
            $reason .= " Cool temperature detected. Reducing water amount.";
        }
        
        // Adjust for humidity
        if ($humidity < 40) {
            $waterAmount += 40;
            $reason .= " Low humidity. Supplemental water recommended.";
        } elseif ($humidity > 80) {
            $waterAmount -= 20;
            $reason .= " High humidity. Reducing irrigation.";
        }
        
        // Determine best time
        $currentHour = date('H');
        if ($currentHour < 6 || $currentHour > 18) {
            $bestTime = "Now (early morning recommended)";
        } else {
            $bestTime = "Tomorrow at 6:00 AM";
        }
        
        // Calculate confidence
        $confidence = min(98, round(70 + ($soilMoisture > 30 ? 10 : 0) + ($temperature > 20 ? 5 : 0)));
        
        $recommendation = [
            'water_amount' => max(50, min(500, $waterAmount)),
            'duration' => round($waterAmount / 5), // 5 liters per minute approx
            'best_time' => $bestTime,
            'confidence' => $confidence,
            'reason' => $reason,
            'soil_moisture' => $soilMoisture,
            'temperature' => $temperature,
            'humidity' => $humidity,
        ];
        
        // Store prediction
        $farm = Farm::find($request->farm_id);
        $farm->aiPredictions()->create([
            'prediction_type' => 'irrigation',
            'input_data' => $request->only(['soil_moisture', 'temperature', 'humidity']),
            'output_data' => $recommendation,
            'confidence' => $confidence,
            'model_version' => 'v1.0',
        ]);
        
        return response()->json([
            'success' => true,
            'data' => $recommendation,
        ]);
    }

    // Log irrigation application
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'farm_id' => 'required|exists:farms,id',
            'water_amount' => 'required|numeric|min:0',
            'duration' => 'required|integer|min:0',
            'soil_moisture' => 'required|numeric|min:0|max:100',
            'temperature' => 'required|numeric',
            'humidity' => 'required|numeric|min:0|max:100',
            'recommendation_id' => 'nullable|string',
        ]);
        
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }
        
        $record = IrrigationRecord::create([
            'farm_id' => $request->farm_id,
            'user_id' => $request->user()->id,
            'water_amount' => $request->water_amount,
            'duration' => $request->duration,
            'soil_moisture' => $request->soil_moisture,
            'temperature' => $request->temperature,
            'humidity' => $request->humidity,
            'recommendation_id' => $request->recommendation_id,
            'applied_at' => now(),
        ]);
        
        return response()->json([
            'success' => true,
            'message' => 'Irrigation recorded successfully',
            'data' => $record,
        ], 201);
    }

    // Get irrigation statistics
    public function stats(Request $request)
    {
        $user = $request->user();
        
        $query = IrrigationRecord::query();
        
        if ($user->role === 'farmer') {
            $query->whereHas('farm', function($q) use ($user) {
                $q->where('user_id', $user->id);
            });
        }
        
        if ($request->has('farm_id')) {
            $query->where('farm_id', $request->farm_id);
        }
        
        $totalWater = $query->sum('water_amount');
        $totalEvents = $query->count();
        $avgWaterPerEvent = $totalEvents > 0 ? $totalWater / $totalEvents : 0;
        
        // Get last 7 days water usage
        $last7Days = $query->where('applied_at', '>=', now()->subDays(7))
            ->selectRaw('DATE(applied_at) as date, SUM(water_amount) as total')
            ->groupBy('date')
            ->orderBy('date')
            ->get();
        
        return response()->json([
            'success' => true,
            'data' => [
                'total_water_used' => $totalWater,
                'total_irrigation_events' => $totalEvents,
                'average_water_per_event' => round($avgWaterPerEvent, 2),
                'last_7_days' => $last7Days,
            ],
        ]);
    }
}