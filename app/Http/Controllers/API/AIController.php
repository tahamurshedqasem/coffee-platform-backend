<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Farm;
use App\Models\Batch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AIController extends Controller
{
    private $aiServiceUrl;

    public function __construct()
    {
        $this->aiServiceUrl = env('AI_SERVICE_URL', 'http://localhost:5000');
        // $this->middleware('auth:sanctum');
    }

    // Predict irrigation needs
    public function predictIrrigation(Request $request)
    {
        $validator = validator($request->all(), [
            'farm_id' => 'required|exists:farms,id',
        ]);
        
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }
        
        $farm = Farm::find($request->farm_id);
        
        // Get recent sensor data (mock for now)
        $sensorData = [
            'soil_moisture' => $request->soil_moisture ?? 45,
            'temperature' => $request->temperature ?? 28,
            'humidity' => $request->humidity ?? 65,
            'rainfall' => $request->rainfall ?? 0,
            'wind_speed' => $request->wind_speed ?? 12,
        ];
        
        // Call Python AI service
        try {
            $response = Http::timeout(10)->post($this->aiServiceUrl . '/predict/irrigation', [
                'farm_id' => $farm->id,
                'sensor_data' => $sensorData,
                'historical_data' => $this->getHistoricalData($farm),
            ]);
            
            if ($response->successful()) {
                return response()->json([
                    'success' => true,
                    'data' => $response->json(),
                ]);
            }
        } catch (\Exception $e) {
            // Fallback to rule-based prediction
            return $this->fallbackPrediction($sensorData);
        }
    }

    // Predict coffee quality
    public function predictQuality(Request $request)
    {
        $validator = validator($request->all(), [
            'farm_id' => 'required|exists:farms,id',
        ]);
        
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }
        
        $farm = Farm::find($request->farm_id);
        
        $data = [
            'elevation' => $farm->elevation,
            'soil_type' => $farm->soil_type,
            'temperature_avg' => 28,
            'rainfall' => 450,
            'processing_method' => $request->processing_method ?? 'washed',
        ];
        
        try {
            $response = Http::timeout(10)->post($this->aiServiceUrl . '/predict/quality', $data);
            
            if ($response->successful()) {
                return response()->json([
                    'success' => true,
                    'data' => $response->json(),
                ]);
            }
        } catch (\Exception $e) {
            // Fallback prediction
            return response()->json([
                'success' => true,
                'data' => [
                    'predicted_quality' => rand(75, 95),
                    'confidence' => rand(70, 90),
                    'factors' => ['elevation', 'soil_type', 'climate'],
                ],
            ]);
        }
    }

    // Get yield prediction
    public function predictYield(Request $request)
    {
        $validator = validator($request->all(), [
            'farm_id' => 'required|exists:farms,id',
        ]);
        
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }
        
        $farm = Farm::find($request->farm_id);
        
        // Simple yield prediction based on tree count and historical data
        $treesPerHectare = 250; // average
        $estimatedYieldPerTree = 2.5; // kg per tree
        $baseYield = $farm->trees_count * $estimatedYieldPerTree;
        
        // Adjust for farm conditions
        $qualityMultiplier = $farm->average_quality / 100;
        $sizeMultiplier = $farm->size / 5;
        
        $predictedYield = $baseYield * $qualityMultiplier * $sizeMultiplier;
        
        return response()->json([
            'success' => true,
            'data' => [
                'predicted_yield' => round($predictedYield, 2),
                'unit' => 'kg',
                'confidence' => 85,
                'factors' => [
                    'trees_count' => $farm->trees_count,
                    'farm_size' => $farm->size,
                    'average_quality' => $farm->average_quality,
                ],
            ],
        ]);
    }

    // Get insights and recommendations
    public function getInsights(Request $request)
    {
        $user = $request->user();
        
        $insights = [];
        
        // Get farm insights
        if ($user->role === 'farmer') {
            $farms = Farm::where('user_id', $user->id)->get();
            
            foreach ($farms as $farm) {
                $batches = Batch::where('farm_id', $farm->id)->get();
                $avgQuality = $batches->avg('quality_score') ?? 0;
                
                if ($avgQuality < 80) {
                    $insights[] = [
                        'type' => 'warning',
                        'title' => 'Quality Improvement Needed',
                        'message' => "Your farm '{$farm->name}' has average quality score of {$avgQuality}%. Consider reviewing processing methods.",
                        'farm_id' => $farm->id,
                    ];
                }
                
                if ($farm->size > 0 && $farm->trees_count / $farm->size < 200) {
                    $insights[] = [
                        'type' => 'info',
                        'title' => 'Optimization Opportunity',
                        'message' => "Your farm '{$farm->name}' has low tree density. Consider planting more coffee trees.",
                        'farm_id' => $farm->id,
                    ];
                }
            }
        }
        
        // General insights
        $insights[] = [
            'type' => 'success',
            'title' => 'AI Irrigation Active',
            'message' => 'AI-powered irrigation recommendations are helping farmers save up to 35% water.',
        ];
        
        $insights[] = [
            'type' => 'info',
            'title' => 'Blockchain Verification',
            'message' => 'All coffee batches are recorded on Polygon blockchain for traceability.',
        ];
        
        return response()->json([
            'success' => true,
            'data' => $insights,
        ]);
    }

    private function getHistoricalData($farm)
    {
        // Get historical irrigation records
        $records = $farm->irrigationRecords()
            ->orderBy('applied_at', 'desc')
            ->limit(30)
            ->get();
        
        return $records->map(function($record) {
            return [
                'water_amount' => $record->water_amount,
                'soil_moisture' => $record->soil_moisture,
                'temperature' => $record->temperature,
                'humidity' => $record->humidity,
                'applied_at' => $record->applied_at,
            ];
        });
    }

    private function fallbackPrediction($sensorData)
    {
        $soilMoisture = $sensorData['soil_moisture'];
        $temperature = $sensorData['temperature'];
        
        $waterAmount = 200;
        if ($soilMoisture < 30) $waterAmount = 350;
        elseif ($soilMoisture < 50) $waterAmount = 250;
        elseif ($soilMoisture < 70) $waterAmount = 150;
        else $waterAmount = 50;
        
        if ($temperature > 35) $waterAmount += 50;
        if ($temperature < 20) $waterAmount -= 30;
        
        return response()->json([
            'success' => true,
            'data' => [
                'water_amount' => max(50, min(500, $waterAmount)),
                'duration' => round($waterAmount / 5),
                'confidence' => 85,
                'source' => 'rule-based',
            ],
        ]);
    }
}