<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Job extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'title',
        'description',
        'location',
        'salary_min',
        'salary_max',
        'status',
        'job_type',
        'category',
    ];

    protected $casts = [
        'salary_min' => 'integer',
        'salary_max' => 'integer',
    ];

    // Relationships
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function applications()
    {
        return $this->hasMany(Application::class);
    }

    // Scopes
    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('title', 'ILIKE', "%{$search}%")
              ->orWhereHas('company', function ($q) use ($search) {
                  $q->where('name', 'ILIKE', "%{$search}%");
              });
        });
    }

    public function scopeFilter($query, array $filters)
    {
        $query->when($filters['location'] ?? null, function ($query, $location) {
            $query->where('location', 'ILIKE', "%{$location}%");
        });

        $query->when($filters['job_type'] ?? null, function ($query, $jobType) {
            $query->where('job_type', $jobType);
        });

        $query->when($filters['category'] ?? null, function ($query, $category) {
            $query->where('category', $category);
        });

        $query->when($filters['salary_min'] ?? null, function ($query, $salaryMin) {
            $query->where('salary_min', '>=', $salaryMin);
        });

        $query->when($filters['salary_max'] ?? null, function ($query, $salaryMax) {
            $query->where('salary_max', '<=', $salaryMax);
        });

        return $query;
    }
}
