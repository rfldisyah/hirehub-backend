<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CompanyController extends Controller
{
    /**
     * Display a listing of companies
     */
    public function index(Request $request)
    {
        $companies = Company::withCount('jobs')
            ->latest()
            ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $companies,
        ]);
    }

    /**
     * Store a newly created company
     */
    public function store(Request $request)
    {
        // Check if user is recruiter
        if (!$request->user()->isRecruiter() && !$request->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Only recruiters can create company profiles',
            ], 403);
        }

        // Check if user already has a company
        if ($request->user()->company) {
            return response()->json([
                'success' => false,
                'message' => 'You already have a company profile',
            ], 422);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'website' => 'nullable|url|max:255',
            'description' => 'nullable|string',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $logoPath = null;
        if ($request->hasFile('logo')) {
            $logoFile = $request->file('logo');
            $fileName = Str::uuid() . '.' . $logoFile->getClientOriginalExtension();
            $logoPath = $logoFile->storeAs('logos', $fileName, 'public');
        }

        $company = Company::create([
            'user_id' => $request->user()->id,
            'name' => $validated['name'],
            'website' => $validated['website'] ?? null,
            'description' => $validated['description'] ?? null,
            'logo_path' => $logoPath,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Company created successfully',
            'data' => $company,
        ], 201);
    }

    /**
     * Display the specified company
     */
    public function show(Company $company)
    {
        return response()->json([
            'success' => true,
            'data' => $company->load(['jobs' => function ($query) {
                $query->published()->latest();
            }]),
        ]);
    }

    /**
     * Update the specified company
     */
    public function update(Request $request, Company $company)
    {
        // Check if user owns this company
        if ($company->user_id !== $request->user()->id && !$request->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'website' => 'nullable|url|max:255',
            'description' => 'nullable|string',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        if ($request->hasFile('logo')) {
            // Delete old logo
            if ($company->logo_path && Storage::disk('public')->exists($company->logo_path)) {
                Storage::disk('public')->delete($company->logo_path);
            }

            $logoFile = $request->file('logo');
            $fileName = Str::uuid() . '.' . $logoFile->getClientOriginalExtension();
            $validated['logo_path'] = $logoFile->storeAs('logos', $fileName, 'public');
        }

        $company->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Company updated successfully',
            'data' => $company,
        ]);
    }

    /**
     * Remove the specified company
     */
    public function destroy(Request $request, Company $company)
    {
        // Check if user owns this company
        if ($company->user_id !== $request->user()->id && !$request->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        // Delete logo
        if ($company->logo_path && Storage::disk('public')->exists($company->logo_path)) {
            Storage::disk('public')->delete($company->logo_path);
        }

        $company->delete();

        return response()->json([
            'success' => true,
            'message' => 'Company deleted successfully',
        ]);
    }
}
