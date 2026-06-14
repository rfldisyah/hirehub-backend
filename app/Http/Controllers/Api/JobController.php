<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJobRequest;
use App\Http\Requests\UpdateJobRequest;
use App\Models\Job;
use Illuminate\Http\Request;

class JobController extends Controller
{
    /**
     * Display a listing of jobs with filters and search
     */
    public function index(Request $request)
    {
        $query = Job::with(['company'])
            ->published();

        // Search
        if ($request->has('search')) {
            $query->search($request->search);
        }

        // Filters
        $query->filter($request->only([
            'location',
            'job_type',
            'category',
            'salary_min',
            'salary_max'
        ]));

        $jobs = $query->latest()
            ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $jobs,
        ]);
    }

    /**
     * Store a newly created job
     */
    public function store(StoreJobRequest $request)
    {
        $validated = $request->validated();

        // Get company_id from authenticated user's company
        $company = $request->user()->company;

        if (!$company) {
            return response()->json([
                'success' => false,
                'message' => 'You must have a company profile to create jobs',
            ], 403);
        }

        $validated['company_id'] = $company->id;

        $job = Job::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Job created successfully',
            'data' => $job->load('company'),
        ], 201);
    }

    /**
     * Display the specified job
     */
    public function show(Job $job)
    {
        return response()->json([
            'success' => true,
            'data' => $job->load(['company', 'applications.user']),
        ]);
    }

    /**
     * Update the specified job
     */
    public function update(UpdateJobRequest $request, Job $job)
    {
        // Check if user owns this job
        if ($job->company->user_id !== $request->user()->id && !$request->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $job->update($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Job updated successfully',
            'data' => $job->load('company'),
        ]);
    }

    /**
     * Remove the specified job
     */
    public function destroy(Request $request, Job $job)
    {
        // Check if user owns this job
        if ($job->company->user_id !== $request->user()->id && !$request->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $job->delete();

        return response()->json([
            'success' => true,
            'message' => 'Job deleted successfully',
        ]);
    }

    /**
     * Get jobs for authenticated recruiter
     */
    public function myJobs(Request $request)
    {
        $company = $request->user()->company;

        if (!$company) {
            return response()->json([
                'success' => true,
                'data' => [],
            ]);
        }

        $jobs = Job::where('company_id', $company->id)
            ->with(['applications'])
            ->withCount('applications')
            ->latest()
            ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $jobs,
        ]);
    }
}
