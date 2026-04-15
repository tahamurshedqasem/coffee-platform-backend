<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Farm;
use App\Models\Batch;
use App\Models\IrrigationRecord;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    // public function __construct()
    // {
    //     $this->middleware('auth:sanctum');
    //     $this->middleware('admin');
    // }

    public function dashboardStats()
    {
        $stats = [
            'total_users' => User::count(),
            'total_farmers' => User::where('role', 'farmer')->count(),
            'total_consumers' => User::where('role', 'consumer')->count(),
            'total_farms' => Farm::count(),
            'total_batches' => Batch::count(),
            'total_water_saved' => IrrigationRecord::sum('water_amount'),
            'active_users' => User::where('status', 'active')->count(),
            'pending_approvals' => Farm::where('status', 'pending')->count(),
        ];
        
        // Get recent activity
        $recentActivity = [
            'recent_users' => User::latest()->limit(5)->get(),
            'recent_batches' => Batch::with('farm')->latest()->limit(5)->get(),
            'recent_irrigation' => IrrigationRecord::with('farm')->latest()->limit(5)->get(),
        ];
        
        return response()->json([
            'success' => true,
            'data' => $stats,
            'activity' => $recentActivity,
        ]);
    }

    public function users(Request $request)
    {
        $query = User::query();
        
        if ($request->has('role')) {
            $query->where('role', $request->role);
        }
        
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }
        
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }
        
        $users = $query->with('farms')->paginate(20);
        
        return response()->json([
            'success' => true,
            'data' => $users,
        ]);
    }

    public function updateUserStatus(Request $request, $id)
    {
        $user = User::find($id);
        
        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }
        
        $request->validate([
            'status' => 'required|in:active,pending,suspended',
        ]);
        
        $user->update(['status' => $request->status]);
        
        return response()->json([
            'success' => true,
            'message' => 'User status updated',
            'data' => $user,
        ]);
    }

    public function deleteUser($id)
    {
        $user = User::find($id);
        
        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }
        
        $user->delete();
        
        return response()->json([
            'success' => true,
            'message' => 'User deleted successfully',
        ]);
    }
}