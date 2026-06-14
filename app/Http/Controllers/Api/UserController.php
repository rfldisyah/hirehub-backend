<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    /**
     * Display a listing of users (Admin only)
     */
    public function index(Request $request)
    {
        if (!$request->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $query = User::with('company');

        // Filter by role
        if ($request->has('role')) {
            $query->where('role', $request->role);
        }

        $users = $query->latest()
            ->paginate($request->get('per_page', 20));

        return response()->json([
            'success' => true,
            'data' => $users,
        ]);
    }

    /**
     * Update user profile
     */
    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,' . $user->id,
            'current_password' => 'required_with:new_password',
            'new_password' => 'sometimes|string|min:8|confirmed',
        ]);

        // Update password if provided
        if ($request->has('new_password')) {
            if (!Hash::check($request->current_password, $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Current password is incorrect',
                ], 422);
            }

            $validated['password'] = Hash::make($request->new_password);
            unset($validated['current_password'], $validated['new_password'], $validated['new_password_confirmation']);
        }

        $user->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully',
            'data' => $user,
        ]);
    }

    /**
     * Get dashboard statistics
     */
    public function statistics(Request $request)
    {
        $user = $request->user();
        $stats = [];

        if ($user->isAdmin()) {
            $stats = [
                'total_users' => User::count(),
                'total_recruiters' => User::where('role', 'recruiter')->count(),
                'total_applicants' => User::where('role', 'applicant')->count(),
                'total_jobs' => \App\Models\Job::count(),
                'total_applications' => \App\Models\Application::count(),
                'total_companies' => \App\Models\Company::count(),
            ];
        } elseif ($user->isRecruiter()) {
            $company = $user->company;
            if ($company) {
                $stats = [
                    'total_jobs' => $company->jobs()->count(),
                    'active_jobs' => $company->jobs()->where('status', 'published')->count(),
                    'total_applications' => \App\Models\Application::whereIn('job_id', $company->jobs()->pluck('id'))->count(),
                    'pending_review' => \App\Models\Application::whereIn('job_id', $company->jobs()->pluck('id'))->where('status', 'applied')->count(),
                ];
            }
        } elseif ($user->isApplicant()) {
            $stats = [
                'total_applications' => $user->applications()->count(),
                'applied' => $user->applications()->where('status', 'applied')->count(),
                'screening' => $user->applications()->where('status', 'screening')->count(),
                'interview' => $user->applications()->where('status', 'interview')->count(),
                'offered' => $user->applications()->where('status', 'offered')->count(),
            ];
        }

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }
}
