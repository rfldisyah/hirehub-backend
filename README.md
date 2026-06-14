# HireHub Backend API

Backend REST API untuk HireHub SaaS Job Platform & Applicant Tracking System (ATS).

## Tech Stack

- **Framework**: Laravel 13.x
- **Database**: PostgreSQL
- **Authentication**: Laravel Sanctum (Token-based)
- **File Storage**: Local Storage (Configurable to S3)

## Features

### Authentication & Authorization
- Token-based authentication dengan Laravel Sanctum
- Role-based access control (Admin, Recruiter, Applicant)
- Protected routes dengan middleware

### Job Management
- CRUD operations untuk job postings
- Advanced search dengan PostgreSQL ILIKE
- Multi-faceted filtering (location, job_type, category, salary range)
- Status management (draft, published, closed)

### Application Tracking System (ATS)
- Kanban board status tracking
- Status: applied → screening → interview → offered → rejected
- Secure resume upload (PDF only, max 2MB)
- Resume download dengan authorization

### Company Management
- Company profile management
- Logo upload support
- Multi-tenant architecture

## Installation

### Prerequisites
- PHP 8.3+
- PostgreSQL 13+
- Composer

### Setup Steps

1. **Clone & Install Dependencies**
```bash
composer install
```

2. **Configure Environment**
```bash
cp .env.example .env
```

Edit `.env` file:
```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=hirehub_db
DB_USERNAME=postgres
DB_PASSWORD=your_password

FRONTEND_URL=http://localhost:3000
```

3. **Generate Application Key**
```bash
php artisan key:generate
```

4. **Run Migrations**
```bash
php artisan migrate
```

5. **Seed Database (Optional)**
```bash
php artisan db:seed
```

6. **Create Storage Link**
```bash
php artisan storage:link
```

7. **Start Development Server**
```bash
php artisan serve
```

API akan tersedia di: `http://localhost:8000`

## API Documentation

### Base URL
```
http://localhost:8000/api
```

### Authentication Endpoints

#### Register
```http
POST /api/register
Content-Type: application/json

{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "password123",
  "password_confirmation": "password123",
  "role": "applicant" // optional: admin, recruiter, applicant
}
```

#### Login
```http
POST /api/login
Content-Type: application/json

{
  "email": "john@example.com",
  "password": "password123"
}
```

Response:
```json
{
  "success": true,
  "message": "Login successful",
  "data": {
    "user": { ... },
    "token": "1|xxxxxxxxxxxx"
  }
}
```

#### Logout
```http
POST /api/logout
Authorization: Bearer {token}
```

#### Get Current User
```http
GET /api/me
Authorization: Bearer {token}
```

### Job Endpoints

#### Get All Jobs (Public)
```http
GET /api/jobs?search=developer&location=jakarta&job_type=full-time&per_page=15
```

Query Parameters:
- `search`: Search in title and company name
- `location`: Filter by location
- `job_type`: full-time, part-time, contract, remote
- `category`: Job category
- `salary_min`: Minimum salary
- `salary_max`: Maximum salary
- `per_page`: Results per page (default: 15)

#### Get Job Detail (Public)
```http
GET /api/jobs/{id}
```

#### Create Job (Recruiter/Admin)
```http
POST /api/jobs
Authorization: Bearer {token}
Content-Type: application/json

{
  "title": "Senior Full Stack Developer",
  "description": "Job description here...",
  "location": "Jakarta, Indonesia",
  "job_type": "full-time",
  "category": "IT",
  "salary_min": 15000000,
  "salary_max": 25000000,
  "status": "published"
}
```

#### Update Job (Recruiter/Admin)
```http
PUT /api/jobs/{id}
Authorization: Bearer {token}
Content-Type: application/json

{
  "title": "Updated Title",
  "status": "closed"
}
```

#### Delete Job (Recruiter/Admin)
```http
DELETE /api/jobs/{id}
Authorization: Bearer {token}
```

#### Get My Jobs (Recruiter)
```http
GET /api/my-jobs?per_page=15
Authorization: Bearer {token}
```

### Application Endpoints

#### Get Applications
```http
GET /api/applications?status=applied&job_id=1&per_page=20
Authorization: Bearer {token}
```

- **Applicant**: Returns their own applications
- **Recruiter**: Returns applications for their company's jobs
- **Admin**: Returns all applications

#### Submit Application (Applicant)
```http
POST /api/applications
Authorization: Bearer {token}
Content-Type: multipart/form-data

{
  "job_id": 1,
  "resume": [PDF file, max 2MB]
}
```

#### Update Application Status (Recruiter/Admin)
```http
PATCH /api/applications/{id}
Authorization: Bearer {token}
Content-Type: application/json

{
  "status": "screening" // applied, screening, interview, offered, rejected
}
```

#### Download Resume
```http
GET /api/applications/{id}/download
Authorization: Bearer {token}
```

#### Get Kanban Board (Recruiter)
```http
GET /api/jobs/{job_id}/kanban
Authorization: Bearer {token}
```

Response:
```json
{
  "success": true,
  "data": {
    "applied": [...],
    "screening": [...],
    "interview": [...],
    "offered": [...],
    "rejected": [...]
  }
}
```

### Company Endpoints

#### Get All Companies (Public)
```http
GET /api/companies?per_page=15
```

#### Get Company Detail (Public)
```http
GET /api/companies/{id}
```

#### Create Company (Recruiter)
```http
POST /api/companies
Authorization: Bearer {token}
Content-Type: multipart/form-data

{
  "name": "Tech Corp",
  "website": "https://techcorp.com",
  "description": "Company description...",
  "logo": [Image file, max 2MB]
}
```

#### Update Company (Recruiter/Admin)
```http
PUT /api/companies/{id}
Authorization: Bearer {token}
Content-Type: multipart/form-data

{
  "name": "Updated Name"
}
```

#### Delete Company (Recruiter/Admin)
```http
DELETE /api/companies/{id}
Authorization: Bearer {token}
```

### User Endpoints

#### Get All Users (Admin)
```http
GET /api/users?role=recruiter&per_page=20
Authorization: Bearer {token}
```

#### Update Profile
```http
PUT /api/profile
Authorization: Bearer {token}
Content-Type: application/json

{
  "name": "Updated Name",
  "email": "newemail@example.com",
  "current_password": "oldpassword",
  "new_password": "newpassword",
  "new_password_confirmation": "newpassword"
}
```

#### Get Statistics
```http
GET /api/statistics
Authorization: Bearer {token}
```

Returns different stats based on role:
- **Admin**: Platform-wide statistics
- **Recruiter**: Company job statistics
- **Applicant**: Application status statistics

## Default Credentials

After seeding, you can login with:

**Admin:**
- Email: `admin@hirehub.com`
- Password: `password`

**Recruiter 1:**
- Email: `recruiter1@example.com`
- Password: `password`
- Company: Tech Corp

**Recruiter 2:**
- Email: `recruiter2@example.com`
- Password: `password`
- Company: Design Studio

**Applicants:**
- Email: `applicant1@example.com` / Password: `password`
- Email: `applicant2@example.com` / Password: `password`
- Email: `applicant3@example.com` / Password: `password`

## Database Schema

### users
- id (PK)
- name, email, password
- role (enum: admin, recruiter, applicant)
- timestamps

### companies
- id (PK)
- user_id (FK → users)
- name, logo_path, website, description
- timestamps

### jobs
- id (PK)
- company_id (FK → companies)
- title, description, location
- job_type, category
- salary_min, salary_max
- status (enum: draft, published, closed)
- timestamps

### applications
- id (PK)
- job_id (FK → jobs)
- user_id (FK → users)
- resume_url
- status (enum: applied, screening, interview, offered, rejected)
- timestamps

## Security Features

- SQL Injection protection via Eloquent ORM
- CORS configuration untuk React frontend
- File upload validation (type & size)
- Secure file storage dengan UUID naming
- Role-based authorization
- Password hashing dengan bcrypt

## File Storage

### Resume Files
- Location: `storage/app/private/resumes/`
- Format: PDF only
- Max Size: 2MB
- Naming: UUID.pdf

### Company Logos
- Location: `storage/app/public/logos/`
- Format: jpeg, png, jpg
- Max Size: 2MB
- Accessible via: `http://localhost:8000/storage/logos/filename`

## Development

### Run Tests
```bash
php artisan test
```

### Code Style (Laravel Pint)
```bash
./vendor/bin/pint
```

### Clear Cache
```bash
php artisan cache:clear
php artisan config:clear
php artisan route:clear
```

## Production Deployment

1. Set environment to production
```env
APP_ENV=production
APP_DEBUG=false
```

2. Optimize application
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

3. Configure proper CORS origins
4. Setup S3 or similar for file storage
5. Use queue workers for background jobs

## License

This project is open-sourced for portfolio purposes.
