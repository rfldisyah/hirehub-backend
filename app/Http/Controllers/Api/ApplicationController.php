<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreApplicationRequest;
use App\Http\Requests\UpdateApplicationStatusRequest;
use App\Models\Application;
use App\Models\Job;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ApplicationController extends Controller
{
    /**
     * Display a listing of applications
     */
    public function index(Request $request)
    {
        $query = Application::with(['job.company', 'user']);

        // If user is recruiter, show applications for their jobs
        if ($request->user()->isRecruiter()) {
            $company = $request->user()->company;
            if ($company) {
                $jobIds = $company->jobs()->pluck('id');
                $query->whereIn('job_id', $jobIds);
            }
        }

        // If user is applicant, show only their applications
        if ($request->user()->isApplicant()) {
            $query->where('user_id', $request->user()->id);
        }

        // Filter by status
        if ($request->has('status')) {
            $query->byStatus($request->status);
        }

        // Filter by job
        if ($request->has('job_id')) {
            $query->forJob($request->job_id);
        }

        $applications = $query->latest()
            ->paginate($request->get('per_page', 20));

        return response()->json([
            'success' => true,
            'data' => $applications,
        ]);
    }

    /**
     * Store a newly created application
     */
    public function store(StoreApplicationRequest $request)
    {
        $validated = $request->validated();

        // Check if user already applied to this job
        $existingApplication = Application::where('job_id', $validated['job_id'])
            ->where('user_id', $request->user()->id)
            ->first();

        if ($existingApplication) {
            return response()->json([
                'success' => false,
                'message' => 'You have already applied to this job',
            ], 422);
        }

        // Upload resume
        $resumeFile = $request->file('resume');
        $fileName = Str::uuid() . '.pdf';
        $path = $resumeFile->storeAs('resumes', $fileName, 'private');

        $application = Application::create([
            'job_id' => $validated['job_id'],
            'user_id' => $request->user()->id,
            'resume_url' => $path,
            'status' => 'applied',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Application submitted successfully',
            'data' => $application->load(['job.company']),
        ], 201);
    }

    /**
     * Display the specified application
     */
    public function show(Application $application)
    {
        return response()->json([
            'success' => true,
            'data' => $application->load(['job.company', 'user']),
        ]);
    }

    /**
     * Update application status (for Kanban Board)
     */
    public function update(UpdateApplicationStatusRequest $request, Application $application)
    {
        // Check if recruiter owns this job
        $company = $request->user()->company;
        
        if (!$company || $application->job->company_id !== $company->id) {
            if (!$request->user()->isAdmin()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized',
                ], 403);
            }
        }

        $application->update([
            'status' => $request->status,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Application status updated successfully',
            'data' => $application->load(['job', 'user']),
        ]);
    }

    /**
     * Remove the specified application
     */
    public function destroy(Request $request, Application $application)
    {
        // Only applicant can delete their own application or admin
        if ($application->user_id !== $request->user()->id && !$request->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        // Delete resume file
        if (Storage::disk('private')->exists($application->resume_url)) {
            Storage::disk('private')->delete($application->resume_url);
        }

        $application->delete();

        return response()->json([
            'success' => true,
            'message' => 'Application deleted successfully',
        ]);
    }

    /**
     * Download resume
     */
    public function downloadResume(Request $request, Application $application)
    {
        // Check authorization
        $user = $request->user();
        $isRecruiter = $user->isRecruiter() && $user->company && $application->job->company_id === $user->company->id;
        $isOwner = $application->user_id === $user->id;
        $isAdmin = $user->isAdmin();

        if (!$isRecruiter && !$isOwner && !$isAdmin) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        if (!Storage::disk('private')->exists($application->resume_url)) {
            return response()->json([
                'success' => false,
                'message' => 'Resume file not found',
            ], 404);
        }

        return Storage::disk('private')->download(
            $application->resume_url,
            $application->user->name . '_resume.pdf'
        );
    }

    /**
     * Get applications grouped by status (for Kanban Board)
     */
    public function kanbanBoard(Request $request, Job $job)
    {
        // Check if recruiter owns this job
        $company = $request->user()->company;
        
        if (!$company || $job->company_id !== $company->id) {
            if (!$request->user()->isAdmin()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized',
                ], 403);
            }
        }

        $statuses = ['applied', 'screening', 'interview', 'offered', 'rejected'];
        $kanban = [];

        foreach ($statuses as $status) {
            $kanban[$status] = Application::with(['user'])
                ->where('job_id', $job->id)
                ->where('status', $status)
                ->latest()
                ->get();
        }

        return response()->json([
            'success' => true,
            'data' => $kanban,
        ]);
    }
}
