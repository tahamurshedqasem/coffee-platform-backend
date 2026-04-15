<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Farm;
use App\Models\Batch;
use App\Models\IrrigationRecord;
use App\Models\AIPrediction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ReportController extends Controller
{
    public function __construct()
    {
        // $this->middleware('auth:sanctum');
        // $this->middleware('admin')->except(['farmerReport']);
    }

    /**
     * Generate main dashboard report
     */
    public function generate(Request $request)
    {
        $type = $request->get('type', 'summary');
        $format = $request->get('format', 'json');
        $startDate = $request->get('start_date', now()->subDays(30));
        $endDate = $request->get('end_date', now());

        switch ($type) {
            case 'summary':
                $data = $this->generateSummaryReport($startDate, $endDate);
                break;
            case 'farmers':
                $data = $this->generateFarmersReport($startDate, $endDate);
                break;
            case 'production':
                $data = $this->generateProductionReport($startDate, $endDate);
                break;
            case 'irrigation':
                $data = $this->generateIrrigationReport($startDate, $endDate);
                break;
            case 'quality':
                $data = $this->generateQualityReport($startDate, $endDate);
                break;
            case 'blockchain':
                $data = $this->generateBlockchainReport($startDate, $endDate);
                break;
            default:
                $data = $this->generateSummaryReport($startDate, $endDate);
        }

        if ($format === 'json') {
            return response()->json([
                'success' => true,
                'data' => $data,
                'metadata' => [
                    'generated_at' => now(),
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'report_type' => $type
                ]
            ]);
        }

        if ($format === 'csv') {
            return $this->exportToCSV($data, $type);
        }

        if ($format === 'pdf') {
            return $this->exportToPDF($data, $type);
        }

        return response()->json($data);
    }

    /**
     * Generate summary report
     */
    private function generateSummaryReport($startDate, $endDate)
    {
        // User statistics
        $totalUsers = User::count();
        $totalFarmers = User::where('role', 'farmer')->count();
        $totalConsumers = User::where('role', 'consumer')->count();
        $newUsers = User::whereBetween('created_at', [$startDate, $endDate])->count();
        
        // Farm statistics
        $totalFarms = Farm::count();
        $activeFarms = Farm::where('status', 'active')->count();
        $pendingFarms = Farm::where('status', 'pending')->count();
        $totalFarmArea = Farm::sum('size');
        $totalCoffeeTrees = Farm::sum('trees_count');
        $newFarms = Farm::whereBetween('created_at', [$startDate, $endDate])->count();
        
        // Batch statistics
        $totalBatches = Batch::count();
        $completedBatches = Batch::where('status', 'completed')->count();
        $activeBatches = Batch::where('status', 'active')->count();
        $totalProduction = Batch::sum('quantity');
        $avgQuality = Batch::avg('quality_score') ?? 0;
        $newBatches = Batch::whereBetween('created_at', [$startDate, $endDate])->count();
        
        // Irrigation statistics
        $totalWaterUsed = IrrigationRecord::sum('water_amount');
        $totalIrrigationEvents = IrrigationRecord::count();
        $avgWaterPerEvent = $totalIrrigationEvents > 0 ? $totalWaterUsed / $totalIrrigationEvents : 0;
        $waterSaved = $this->calculateWaterSaved($startDate, $endDate);
        
        // Blockchain statistics
        $blockchainVerifiedBatches = Batch::where('blockchain_verified', true)->count();
        
        // AI statistics
        $aiPredictions = AIPrediction::count();
        $aiHighConfidence = AIPrediction::where('confidence', '>=', 80)->count();
        
        // Revenue calculation (example)
        $totalRevenue = $this->calculateRevenue($startDate, $endDate);
        
        return [
            'summary' => [
                'period' => [
                    'start' => $startDate,
                    'end' => $endDate
                ],
                'total_revenue' => $totalRevenue,
                'water_saved' => $waterSaved,
            ],
            'users' => [
                'total' => $totalUsers,
                'farmers' => $totalFarmers,
                'consumers' => $totalConsumers,
                'new_users' => $newUsers,
                'growth_rate' => $this->calculateGrowthRate($newUsers, $totalUsers),
            ],
            'farms' => [
                'total' => $totalFarms,
                'active' => $activeFarms,
                'pending' => $pendingFarms,
                'new_farms' => $newFarms,
                'total_area' => round($totalFarmArea, 2),
                'total_trees' => $totalCoffeeTrees,
            ],
            'production' => [
                'total_batches' => $totalBatches,
                'completed_batches' => $completedBatches,
                'active_batches' => $activeBatches,
                'new_batches' => $newBatches,
                'total_production_kg' => round($totalProduction, 2),
                'average_quality' => round($avgQuality, 2),
            ],
            'irrigation' => [
                'total_water_used_liters' => round($totalWaterUsed, 2),
                'total_irrigation_events' => $totalIrrigationEvents,
                'average_water_per_event' => round($avgWaterPerEvent, 2),
                'water_saved_liters' => round($waterSaved, 2),
                'efficiency_rate' => $this->calculateEfficiencyRate($waterSaved, $totalWaterUsed),
            ],
            'blockchain' => [
                'verified_batches' => $blockchainVerifiedBatches,
                'verification_rate' => $totalBatches > 0 ? round(($blockchainVerifiedBatches / $totalBatches) * 100, 2) : 0,
            ],
            'ai' => [
                'total_predictions' => $aiPredictions,
                'high_confidence_predictions' => $aiHighConfidence,
                'accuracy_rate' => $this->calculateAIAccuracy(),
            ],
        ];
    }

    /**
     * Generate farmers report
     */
    private function generateFarmersReport($startDate, $endDate)
    {
        $farmers = User::where('role', 'farmer')
            ->with(['farms', 'farms.batches', 'farms.irrigationRecords'])
            ->get();

        $report = [];
        
        foreach ($farmers as $farmer) {
            $farmerData = [
                'id' => $farmer->id,
                'name' => $farmer->name,
                'email' => $farmer->email,
                'phone' => $farmer->phone,
                'location' => $farmer->farms->first()->location ?? 'N/A',
                'joined_date' => $farmer->created_at,
                'status' => $farmer->status,
                'wallet_address' => $farmer->wallet_address,
                'statistics' => [
                    'total_farms' => $farmer->farms->count(),
                    'total_batches' => $farmer->farms->sum(function($farm) {
                        return $farm->batches->count();
                    }),
                    'total_production' => $farmer->farms->sum(function($farm) {
                        return $farm->batches->sum('quantity');
                    }),
                    'average_quality' => $farmer->farms->avg(function($farm) {
                        return $farm->batches->avg('quality_score');
                    }) ?? 0,
                    'total_water_used' => $farmer->farms->sum(function($farm) {
                        return $farm->irrigationRecords->sum('water_amount');
                    }),
                    'total_irrigation_events' => $farmer->farms->sum(function($farm) {
                        return $farm->irrigationRecords->count();
                    }),
                ]
            ];
            
            $report[] = $farmerData;
        }
        
        return [
            'total_farmers' => count($report),
            'active_farmers' => $farmers->where('status', 'active')->count(),
            'farmers' => $report
        ];
    }

    /**
     * Generate production report
     */
    private function generateProductionReport($startDate, $endDate)
    {
        // Monthly production data
        $monthlyProduction = Batch::select(
                DB::raw('YEAR(harvest_date) as year'),
                DB::raw('MONTH(harvest_date) as month'),
                DB::raw('SUM(quantity) as total_quantity'),
                DB::raw('AVG(quality_score) as avg_quality'),
                DB::raw('COUNT(*) as batch_count')
            )
            ->whereBetween('harvest_date', [$startDate, $endDate])
            ->groupBy('year', 'month')
            ->orderBy('year', 'asc')
            ->orderBy('month', 'asc')
            ->get();

        // Top products
        $topProducts = Batch::select('name', DB::raw('SUM(quantity) as total_quantity'), 'quality_score')
            ->groupBy('name', 'quality_score')
            ->orderBy('total_quantity', 'desc')
            ->limit(10)
            ->get();

        // Quality distribution
        $qualityDistribution = [
            'premium' => Batch::where('quality_score', '>=', 90)->count(),
            'specialty' => Batch::whereBetween('quality_score', [80, 89])->count(),
            'standard' => Batch::whereBetween('quality_score', [70, 79])->count(),
            'commercial' => Batch::where('quality_score', '<', 70)->count(),
        ];

        // Processing methods distribution
        $processingMethods = Batch::select('process_method', DB::raw('COUNT(*) as count'))
            ->groupBy('process_method')
            ->get();

        return [
            'period' => [
                'start' => $startDate,
                'end' => $endDate
            ],
            'monthly_production' => $monthlyProduction,
            'top_products' => $topProducts,
            'quality_distribution' => $qualityDistribution,
            'processing_methods' => $processingMethods,
            'total_production' => Batch::whereBetween('harvest_date', [$startDate, $endDate])->sum('quantity'),
            'total_batches' => Batch::whereBetween('harvest_date', [$startDate, $endDate])->count(),
        ];
    }

    /**
     * Generate irrigation report
     */
    private function generateIrrigationReport($startDate, $endDate)
    {
        // Daily irrigation summary
        $dailyIrrigation = IrrigationRecord::select(
                DB::raw('DATE(applied_at) as date'),
                DB::raw('SUM(water_amount) as total_water'),
                DB::raw('AVG(soil_moisture) as avg_soil_moisture'),
                DB::raw('AVG(temperature) as avg_temperature'),
                DB::raw('AVG(humidity) as avg_humidity'),
                DB::raw('COUNT(*) as event_count')
            )
            ->whereBetween('applied_at', [$startDate, $endDate])
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->get();

        // Irrigation by farm
        $irrigationByFarm = Farm::select('farms.name', DB::raw('SUM(irrigation_records.water_amount) as total_water'))
            ->leftJoin('irrigation_records', 'farms.id', '=', 'irrigation_records.farm_id')
            ->whereBetween('irrigation_records.applied_at', [$startDate, $endDate])
            ->groupBy('farms.id', 'farms.name')
            ->orderBy('total_water', 'desc')
            ->limit(10)
            ->get();

        // Water efficiency
        $totalWaterUsed = IrrigationRecord::whereBetween('applied_at', [$startDate, $endDate])->sum('water_amount');
        $totalEvents = IrrigationRecord::whereBetween('applied_at', [$startDate, $endDate])->count();
        $waterSaved = $this->calculateWaterSaved($startDate, $endDate);
        
        // Best irrigation times
        $bestTimes = IrrigationRecord::select(
                DB::raw('HOUR(applied_at) as hour'),
                DB::raw('AVG(soil_moisture) as avg_soil_moisture'),
                DB::raw('COUNT(*) as frequency')
            )
            ->whereBetween('applied_at', [$startDate, $endDate])
            ->groupBy('hour')
            ->orderBy('avg_soil_moisture', 'desc')
            ->limit(5)
            ->get();

        return [
            'summary' => [
                'total_water_used' => round($totalWaterUsed, 2),
                'total_irrigation_events' => $totalEvents,
                'average_water_per_event' => $totalEvents > 0 ? round($totalWaterUsed / $totalEvents, 2) : 0,
                'water_saved' => round($waterSaved, 2),
                'efficiency_rate' => $this->calculateEfficiencyRate($waterSaved, $totalWaterUsed),
            ],
            'daily_irrigation' => $dailyIrrigation,
            'irrigation_by_farm' => $irrigationByFarm,
            'best_irrigation_times' => $bestTimes,
        ];
    }

    /**
     * Generate quality report
     */
    private function generateQualityReport($startDate, $endDate)
    {
        // Quality trends over time
        $qualityTrends = Batch::select(
                DB::raw('DATE(harvest_date) as date'),
                DB::raw('AVG(quality_score) as avg_quality'),
                DB::raw('COUNT(*) as batch_count')
            )
            ->whereBetween('harvest_date', [$startDate, $endDate])
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->get();

        // Quality by region
        $qualityByRegion = Farm::select('farms.region', DB::raw('AVG(batches.quality_score) as avg_quality'))
            ->leftJoin('batches', 'farms.id', '=', 'batches.farm_id')
            ->whereBetween('batches.harvest_date', [$startDate, $endDate])
            ->groupBy('farms.region')
            ->orderBy('avg_quality', 'desc')
            ->get();

        // Quality by processing method
        $qualityByProcess = Batch::select('process_method', DB::raw('AVG(quality_score) as avg_quality'), DB::raw('COUNT(*) as count'))
            ->whereBetween('harvest_date', [$startDate, $endDate])
            ->groupBy('process_method')
            ->orderBy('avg_quality', 'desc')
            ->get();

        // Top quality batches
        $topQualityBatches = Batch::select('name', 'quality_score', 'process_method', 'quantity')
            ->whereBetween('harvest_date', [$startDate, $endDate])
            ->orderBy('quality_score', 'desc')
            ->limit(10)
            ->get();

        return [
            'summary' => [
                'average_quality' => round(Batch::whereBetween('harvest_date', [$startDate, $endDate])->avg('quality_score') ?? 0, 2),
                'highest_quality' => Batch::whereBetween('harvest_date', [$startDate, $endDate])->max('quality_score') ?? 0,
                'premium_batches' => Batch::where('quality_score', '>=', 90)->whereBetween('harvest_date', [$startDate, $endDate])->count(),
                'specialty_batches' => Batch::whereBetween('quality_score', [80, 89])->whereBetween('harvest_date', [$startDate, $endDate])->count(),
            ],
            'quality_trends' => $qualityTrends,
            'quality_by_region' => $qualityByRegion,
            'quality_by_process' => $qualityByProcess,
            'top_quality_batches' => $topQualityBatches,
        ];
    }

    /**
     * Generate blockchain report
     */
    private function generateBlockchainReport($startDate, $endDate)
    {
        $verifiedBatches = Batch::where('blockchain_verified', true)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();

        return [
            'summary' => [
                'total_verified_batches' => $verifiedBatches->count(),
                'total_batches' => Batch::whereBetween('created_at', [$startDate, $endDate])->count(),
                'verification_rate' => $this->calculateVerificationRate($startDate, $endDate),
                'unique_farmers' => $verifiedBatches->pluck('farm_id')->unique()->count(),
            ],
            'verified_batches' => $verifiedBatches->map(function($batch) {
                return [
                    'id' => $batch->id,
                    'name' => $batch->name,
                    'farm_name' => $batch->farm->name ?? 'N/A',
                    'blockchain_hash' => $batch->blockchain_hash,
                    'verified_at' => $batch->updated_at,
                    'quantity' => $batch->quantity,
                    'quality_score' => $batch->quality_score,
                ];
            }),
            'monthly_verifications' => $this->getMonthlyVerifications($startDate, $endDate),
        ];
    }

    /**
     * Generate farmer-specific report
     */
    public function farmerReport(Request $request, $farmerId = null)
    {
        $user = $request->user();
        
        // If no farmerId provided, use authenticated user
        if (!$farmerId) {
            $farmerId = $user->id;
        }
        
        // Check authorization
        if ($user->role !== 'admin' && $user->id != $farmerId) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        
        $farmer = User::with(['farms', 'farms.batches', 'farms.irrigationRecords'])
            ->find($farmerId);
            
        if (!$farmer || $farmer->role !== 'farmer') {
            return response()->json(['message' => 'Farmer not found'], 404);
        }
        
        $report = [
            'farmer_info' => [
                'id' => $farmer->id,
                'name' => $farmer->name,
                'email' => $farmer->email,
                'phone' => $farmer->phone,
                'joined_date' => $farmer->created_at,
                'wallet_address' => $farmer->wallet_address,
            ],
            'farms' => [],
            'total_statistics' => [
                'total_farms' => $farmer->farms->count(),
                'total_batches' => 0,
                'total_production' => 0,
                'average_quality' => 0,
                'total_water_used' => 0,
                'total_irrigation_events' => 0,
            ]
        ];
        
        $allQualities = [];
        
        foreach ($farmer->farms as $farm) {
            $farmData = [
                'id' => $farm->id,
                'name' => $farm->name,
                'location' => $farm->location,
                'size' => $farm->size,
                'trees_count' => $farm->trees_count,
                'coffee_variety' => $farm->coffee_variety,
                'status' => $farm->status,
                'statistics' => [
                    'total_batches' => $farm->batches->count(),
                    'total_production' => $farm->batches->sum('quantity'),
                    'average_quality' => $farm->batches->avg('quality_score') ?? 0,
                    'total_water_used' => $farm->irrigationRecords->sum('water_amount'),
                    'total_irrigation_events' => $farm->irrigationRecords->count(),
                ],
                'recent_batches' => $farm->batches()->latest()->limit(5)->get(),
                'recent_irrigation' => $farm->irrigationRecords()->latest()->limit(5)->get(),
            ];
            
            $report['farms'][] = $farmData;
            
            // Update totals
            $report['total_statistics']['total_batches'] += $farmData['statistics']['total_batches'];
            $report['total_statistics']['total_production'] += $farmData['statistics']['total_production'];
            $report['total_statistics']['total_water_used'] += $farmData['statistics']['total_water_used'];
            $report['total_statistics']['total_irrigation_events'] += $farmData['statistics']['total_irrigation_events'];
            
            if ($farmData['statistics']['average_quality'] > 0) {
                $allQualities[] = $farmData['statistics']['average_quality'];
            }
        }
        
        $report['total_statistics']['average_quality'] = !empty($allQualities) 
            ? round(array_sum($allQualities) / count($allQualities), 2) 
            : 0;
            
        return response()->json([
            'success' => true,
            'data' => $report,
            'generated_at' => now()
        ]);
    }

    /**
     * Export report to CSV
     */
    private function exportToCSV($data, $type)
    {
        $filename = "report_{$type}_" . now()->format('Y-m-d_His') . ".csv";
        $handle = fopen('php://temp', 'w+');
        
        // Add headers based on report type
        switch ($type) {
            case 'farmers':
                fputcsv($handle, ['Farmer Name', 'Email', 'Location', 'Total Farms', 'Total Batches', 'Total Production', 'Average Quality', 'Status']);
                foreach ($data['farmers'] as $farmer) {
                    fputcsv($handle, [
                        $farmer['name'],
                        $farmer['email'],
                        $farmer['location'],
                        $farmer['statistics']['total_farms'],
                        $farmer['statistics']['total_batches'],
                        $farmer['statistics']['total_production'],
                        $farmer['statistics']['average_quality'],
                        $farmer['status']
                    ]);
                }
                break;
                
            case 'production':
                fputcsv($handle, ['Product Name', 'Total Quantity (kg)', 'Quality Score']);
                foreach ($data['top_products'] as $product) {
                    fputcsv($handle, [
                        $product['name'],
                        $product['total_quantity'],
                        $product['quality_score']
                    ]);
                }
                break;
                
            default:
                fputcsv($handle, ['Metric', 'Value']);
                $this->arrayToCSV($handle, $data);
        }
        
        rewind($handle);
        $csvContent = stream_get_contents($handle);
        fclose($handle);
        
        return response($csvContent, 200)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', "attachment; filename={$filename}");
    }
    
    /**
     * Export to PDF (requires barryvdh/laravel-dompdf)
     */
    private function exportToPDF($data, $type)
    {
        // This requires: composer require barryvdh/laravel-dompdf
        $pdf = app('dompdf.wrapper');
        $html = view('reports.' . $type, ['data' => $data])->render();
        $pdf->loadHTML($html);
        
        return $pdf->download("report_{$type}_" . now()->format('Y-m-d_His') . ".pdf");
    }
    
    /**
     * Helper: Calculate water saved
     */
    private function calculateWaterSaved($startDate, $endDate)
    {
        // Get AI recommended amounts vs actual usage
        $predictions = AIPrediction::where('prediction_type', 'irrigation')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();
            
        $saved = 0;
        foreach ($predictions as $prediction) {
            $recommended = $prediction->output_data['water_amount'] ?? 0;
            $actual = $prediction->input_data['actual_water_used'] ?? $recommended;
            if ($actual < $recommended) {
                $saved += ($recommended - $actual);
            }
        }
        
        return $saved;
    }
    
    /**
     * Helper: Calculate growth rate
     */
    private function calculateGrowthRate($new, $total)
    {
        $previous = $total - $new;
        if ($previous <= 0) return 100;
        return round(($new / $previous) * 100, 2);
    }
    
    /**
     * Helper: Calculate efficiency rate
     */
    private function calculateEfficiencyRate($saved, $total)
    {
        if ($total <= 0) return 0;
        return round(($saved / ($total + $saved)) * 100, 2);
    }
    
    /**
     * Helper: Calculate AI accuracy
     */
    private function calculateAIAccuracy()
    {
        $predictions = AIPrediction::whereNotNull('feedback_score')->get();
        if ($predictions->isEmpty()) return 0;
        
        $totalAccuracy = $predictions->sum('feedback_score');
        return round($totalAccuracy / $predictions->count(), 2);
    }
    
    /**
     * Helper: Calculate verification rate
     */
    private function calculateVerificationRate($startDate, $endDate)
    {
        $totalBatches = Batch::whereBetween('created_at', [$startDate, $endDate])->count();
        $verifiedBatches = Batch::where('blockchain_verified', true)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->count();
            
        if ($totalBatches <= 0) return 0;
        return round(($verifiedBatches / $totalBatches) * 100, 2);
    }
    
    /**
     * Helper: Get monthly verifications
     */
    private function getMonthlyVerifications($startDate, $endDate)
    {
        return Batch::select(
                DB::raw('YEAR(created_at) as year'),
                DB::raw('MONTH(created_at) as month'),
                DB::raw('COUNT(*) as total'),
                DB::raw('SUM(CASE WHEN blockchain_verified = 1 THEN 1 ELSE 0 END) as verified')
            )
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy('year', 'month')
            ->orderBy('year', 'asc')
            ->orderBy('month', 'asc')
            ->get()
            ->map(function($item) {
                $item->verification_rate = $item->total > 0 
                    ? round(($item->verified / $item->total) * 100, 2) 
                    : 0;
                return $item;
            });
    }
    
    /**
     * Helper: Convert array to CSV
     */
    private function arrayToCSV($handle, $array, $prefix = '')
    {
        foreach ($array as $key => $value) {
            if (is_array($value)) {
                $this->arrayToCSV($handle, $value, $prefix . $key . '.');
            } else {
                fputcsv($handle, [$prefix . $key, $value]);
            }
        }
    }
    
    /**
     * Calculate total revenue
     */
    private function calculateRevenue($startDate, $endDate)
    {
        // Example calculation based on batch production
        $totalProduction = Batch::whereBetween('harvest_date', [$startDate, $endDate])->sum('quantity');
        $avgPricePerKg = 35; // SAR per kg (example)
        
        return round($totalProduction * $avgPricePerKg, 2);
    }
}