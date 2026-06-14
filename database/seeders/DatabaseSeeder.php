<?php

namespace Database\Seeders;

use App\Models\Application;
use App\Models\Company;
use App\Models\Job;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create Admin User
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@hirehub.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        // Create Recruiter Users with Companies
        $recruiter1 = User::create([
            'name' => 'John Recruiter',
            'email' => 'recruiter1@example.com',
            'password' => Hash::make('password'),
            'role' => 'recruiter',
        ]);

        $company1 = Company::create([
            'user_id' => $recruiter1->id,
            'name' => 'Tech Corp',
            'website' => 'https://techcorp.com',
            'description' => 'Leading technology company specializing in software development',
        ]);

        $recruiter2 = User::create([
            'name' => 'Sarah HR Manager',
            'email' => 'recruiter2@example.com',
            'password' => Hash::make('password'),
            'role' => 'recruiter',
        ]);

        $company2 = Company::create([
            'user_id' => $recruiter2->id,
            'name' => 'Design Studio',
            'website' => 'https://designstudio.com',
            'description' => 'Creative design agency focused on UI/UX',
        ]);

        // Create Jobs
        $job1 = Job::create([
            'company_id' => $company1->id,
            'title' => 'Senior Full Stack Developer',
            'description' => 'We are looking for an experienced full stack developer to join our team.',
            'location' => 'Jakarta, Indonesia',
            'job_type' => 'full-time',
            'category' => 'IT',
            'salary_min' => 15000000,
            'salary_max' => 25000000,
            'status' => 'published',
        ]);

        $job2 = Job::create([
            'company_id' => $company1->id,
            'title' => 'Frontend Developer (React)',
            'description' => 'Join our frontend team to build amazing user interfaces.',
            'location' => 'Remote',
            'job_type' => 'remote',
            'category' => 'IT',
            'salary_min' => 10000000,
            'salary_max' => 18000000,
            'status' => 'published',
        ]);

        $job3 = Job::create([
            'company_id' => $company2->id,
            'title' => 'UI/UX Designer',
            'description' => 'Create beautiful and intuitive user experiences.',
            'location' => 'Bandung, Indonesia',
            'job_type' => 'full-time',
            'category' => 'Design',
            'salary_min' => 8000000,
            'salary_max' => 15000000,
            'status' => 'published',
        ]);

        // Create Applicant Users
        $applicant1 = User::create([
            'name' => 'Alice Developer',
            'email' => 'applicant1@example.com',
            'password' => Hash::make('password'),
            'role' => 'applicant',
        ]);

        $applicant2 = User::create([
            'name' => 'Bob Designer',
            'email' => 'applicant2@example.com',
            'password' => Hash::make('password'),
            'role' => 'applicant',
        ]);

        $applicant3 = User::create([
            'name' => 'Charlie Engineer',
            'email' => 'applicant3@example.com',
            'password' => Hash::make('password'),
            'role' => 'applicant',
        ]);

        // Create Applications with different statuses
        Application::create([
            'job_id' => $job1->id,
            'user_id' => $applicant1->id,
            'resume_url' => 'resumes/sample-resume.pdf',
            'status' => 'applied',
        ]);

        Application::create([
            'job_id' => $job1->id,
            'user_id' => $applicant3->id,
            'resume_url' => 'resumes/sample-resume.pdf',
            'status' => 'screening',
        ]);

        Application::create([
            'job_id' => $job2->id,
            'user_id' => $applicant1->id,
            'resume_url' => 'resumes/sample-resume.pdf',
            'status' => 'interview',
        ]);

        Application::create([
            'job_id' => $job3->id,
            'user_id' => $applicant2->id,
            'resume_url' => 'resumes/sample-resume.pdf',
            'status' => 'offered',
        ]);

        echo "Database seeded successfully!\n\n";
        echo "Login Credentials:\n";
        echo "Admin: admin@hirehub.com / password\n";
        echo "Recruiter 1: recruiter1@example.com / password\n";
        echo "Recruiter 2: recruiter2@example.com / password\n";
        echo "Applicant 1: applicant1@example.com / password\n";
        echo "Applicant 2: applicant2@example.com / password\n";
        echo "Applicant 3: applicant3@example.com / password\n";
    }
}
