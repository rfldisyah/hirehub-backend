# HireHub Backend Architecture

## Overview
HireHub backend dibangun menggunakan Laravel sebagai REST API dengan arsitektur clean dan terstruktur yang memisahkan concern antara authentication, authorization, business logic, dan data access.

## Technology Stack

### Core Framework
- **Laravel 13.x** - Modern PHP framework dengan ekosistem lengkap
- **PostgreSQL** - Relational database dengan full-text search capabilities
- **Laravel Sanctum** - Token-based API authentication

### Key Features
- RESTful API design
- Token-based authentication
- Role-based access control (RBAC)
- File upload & secure storage
- Advanced search & filtering
- Pagination support

## Directory Structure

```
app/
├── Http/
│   ├── Controllers/
│   │   └── Api/
│   │       ├── AuthController.php          # Authentication endpoints
│   │       ├── ApplicationController.php   # Application & ATS management
│   │       ├── CompanyController.php       # Company profile management
│   │       ├── JobController.php           # Job posting management
│   │       └── UserController.php          # User management & statistics
│   └── Requests/
│       ├── LoginRequest.php                # Login validation
│       ├── RegisterRequest.php             # Registration validation
│       ├── StoreJobRequest.php             # Job creation validation
│       ├── UpdateJobRequest.php            # Job update validation
│       ├── StoreApplicationRequest.php     # Application submission validation
│       └── UpdateApplicationStatusRequest.php # Status update validation
├── Models/
│   ├── User.php                            # User model with roles
│   ├── Company.php                         # Company model
│   ├── Job.php                             # Job model with scopes
│   └── Application.php                     # Application model
└── Providers/
    └── AppServiceProvider.php

database/
├── migrations/
│   ├── 0001_01_01_000000_create_users_table.php
│   ├── 2026_06_14_145833_create_companies_table.php
│   ├── 2026_06_14_145844_create_jobs_table.php
│   └── 2026_06_14_145852_create_applications_table.php
└── seeders/
    └── DatabaseSeeder.php                  # Sample data seeder

routes/
├── api.php                                 # API routes
└── web.php                                 # Web routes

config/
├── sanctum.php                             # Sanctum configuration
├── cors.php                                # CORS configuration
└── filesystems.php                         # File storage configuration
```

## Database Architecture

### Entity Relationship Diagram

```
┌─────────────┐
│    users    │
│─────────────│
│ id (PK)     │
│ name        │
│ email       │◄────┐
│ password    │     │
│ role        │     │
│ timestamps  │     │
└─────────────┘     │
       │            │
       │ 1          │ 1
       │            │
       ├────────────┴───────────┐
       │                        │
       │ 1                      │ N
       │                        │
┌─────▼─────────┐        ┌─────▼───────────┐
│   companies   │        │  applications   │
│───────────────│        │─────────────────│
│ id (PK)       │        │ id (PK)         │
│ user_id (FK)  │        │ job_id (FK)     │
│ name          │        │ user_id (FK)    │
│ logo_path     │        │ resume_url      │
│ website       │        │ status          │
│ description   │        │ timestamps      │
│ timestamps    │        └─────────────────┘
└───────────────┘                  │
       │ 1                         │ N
       │                           │
       │ N                         │
┌──────▼──────┐                   │
│    jobs     │                   │
│─────────────│                   │
│ id (PK)     │◄──────────────────┘
│ company_id  │
│ title       │
│ description │
│ location    │
│ job_type    │
│ category    │
│ salary_min  │
│ salary_max  │
│ status      │
│ timestamps  │
└─────────────┘
```

### Table Details

#### users
- **Purpose**: Store all platform users (Admin, Recruiter, Applicant)
- **Key Fields**: 
  - `role` (enum): Determines user permissions
- **Relationships**:
  - Has one Company (if recruiter)
  - Has many Applications (if applicant)

#### companies
- **Purpose**: Store company profiles for recruiters
- **Key Fields**:
  - `logo_path`: Public storage path for company logo
- **Relationships**:
  - Belongs to User
  - Has many Jobs

#### jobs
- **Purpose**: Store job postings
- **Key Fields**:
  - `status` (enum): draft, published, closed
  - `job_type` (enum): full-time, part-time, contract, remote
- **Relationships**:
  - Belongs to Company
  - Has many Applications

#### applications
- **Purpose**: Track job applications and their status
- **Key Fields**:
  - `status` (enum): applied, screening, interview, offered, rejected
  - `resume_url`: Private storage path for resume file
- **Relationships**:
  - Belongs to Job
  - Belongs to User (applicant)

## Authentication & Authorization

### Authentication Flow

```
┌─────────┐                    ┌──────────┐
│ Client  │                    │  Server  │
└────┬────┘                    └─────┬────┘
     │                               │
     │  POST /api/register           │
     │  POST /api/login              │
     │─────────────────────────────► │
     │                               │
     │       Token Response          │
     │◄───────────────────────────── │
     │                               │
     │  GET /api/protected           │
     │  Header: Bearer {token}       │
     │─────────────────────────────► │
     │                               │
     │  Validate Token & Return Data │
     │◄───────────────────────────── │
```

### Role-Based Access Control (RBAC)

| Endpoint | Admin | Recruiter | Applicant | Public |
|----------|-------|-----------|-----------|--------|
| POST /api/register | ✓ | ✓ | ✓ | ✓ |
| POST /api/login | ✓ | ✓ | ✓ | ✓ |
| GET /api/jobs | ✓ | ✓ | ✓ | ✓ |
| GET /api/companies | ✓ | ✓ | ✓ | ✓ |
| POST /api/jobs | ✓ | ✓ | ✗ | ✗ |
| POST /api/companies | ✓ | ✓ | ✗ | ✗ |
| POST /api/applications | ✓ | ✗ | ✓ | ✗ |
| PATCH /api/applications/{id} | ✓ | ✓* | ✗ | ✗ |
| GET /api/users | ✓ | ✗ | ✗ | ✗ |

*Recruiter can only update applications for their own company's jobs

### Authorization Implementation

```php
// In Request Class
public function authorize(): bool
{
    return $this->user()->isRecruiter() || $this->user()->isAdmin();
}

// In Controller
if ($job->company->user_id !== $request->user()->id && !$request->user()->isAdmin()) {
    return response()->json(['message' => 'Unauthorized'], 403);
}
```

## API Design Patterns

### Request/Response Format

#### Standard Success Response
```json
{
  "success": true,
  "message": "Operation successful",
  "data": { ... }
}
```

#### Standard Error Response
```json
{
  "success": false,
  "message": "Error description"
}
```

#### Validation Error Response
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "field_name": ["Error message"]
  }
}
```

### Pagination
All list endpoints support pagination:
- Default: 15 items per page
- Customizable via `per_page` query parameter
- Returns metadata: `current_page`, `last_page`, `total`, etc.

### Filtering & Search
Jobs endpoint supports advanced filtering:
```
GET /api/jobs?search=developer&location=jakarta&job_type=full-time&salary_min=10000000
```

Implemented using Query Scopes in Job model:
```php
public function scopeSearch($query, $search)
{
    return $query->where('title', 'ILIKE', "%{$search}%")
                 ->orWhereHas('company', function($q) use ($search) {
                     $q->where('name', 'ILIKE', "%{$search}%");
                 });
}
```

## File Upload Strategy

### Resume Files (Private)
- **Location**: `storage/app/private/resumes/`
- **Access**: Controlled via authorization check
- **Naming**: UUID-based to prevent guessing
- **Validation**: PDF only, max 2MB

```php
$fileName = Str::uuid() . '.pdf';
$path = $resumeFile->storeAs('resumes', $fileName, 'private');
```

### Company Logos (Public)
- **Location**: `storage/app/public/logos/`
- **Access**: Publicly accessible via `/storage/logos/{filename}`
- **Naming**: UUID-based
- **Validation**: jpeg/png/jpg only, max 2MB

```php
$fileName = Str::uuid() . '.' . $logoFile->getClientOriginalExtension();
$path = $logoFile->storeAs('logos', $fileName, 'public');
```

## Applicant Tracking System (ATS)

### Kanban Board Architecture

```
┌──────────┐  ┌───────────┐  ┌───────────┐  ┌─────────┐  ┌──────────┐
│ Applied  │→ │ Screening │→ │ Interview │→ │ Offered │  │ Rejected │
└──────────┘  └───────────┘  └───────────┘  └─────────┘  └──────────┘
     │              │              │              │              ↑
     └──────────────┴──────────────┴──────────────┴──────────────┘
                  Any status can transition to rejected
```

### Status Update Flow
1. Frontend: User drags card to new column
2. Frontend: Send PATCH request with new status
3. Backend: Validate authorization (recruiter owns job)
4. Backend: Update application status
5. Backend: Return updated application
6. Frontend: Update UI with animation

### Endpoint Design
```
GET  /api/jobs/{job_id}/kanban  - Get all applications grouped by status
PATCH /api/applications/{id}     - Update single application status
```

## Security Measures

### 1. SQL Injection Protection
- Eloquent ORM automatically escapes queries
- Never use raw queries with user input

### 2. CORS Configuration
```php
'allowed_origins' => [
    'http://localhost:3000',
    env('FRONTEND_URL'),
],
'supports_credentials' => true,
```

### 3. File Upload Security
- Strict MIME type validation
- File size limits (2MB)
- UUID-based naming (prevents directory traversal)
- Separate private/public storage

### 4. Authentication
- Token-based (stateless)
- Tokens stored in `personal_access_tokens` table
- Tokens can be revoked individually

### 5. Authorization
- Role-based access control
- Resource ownership validation
- Laravel Policies for complex authorization logic

## Performance Optimization

### Eager Loading
Prevent N+1 queries by eager loading relationships:
```php
Job::with(['company'])->published()->paginate(15);
```

### Database Indexes
Key indexes for optimal query performance:
- `users.email` (unique)
- `jobs.company_id` (foreign key)
- `jobs.status`
- `applications.job_id` (foreign key)
- `applications.user_id` (foreign key)
- `applications.status`

### Query Scopes
Reusable query logic in models:
```php
$jobs = Job::published()->search($search)->filter($filters)->paginate();
```

## Error Handling

### Global Exception Handler
All API routes return JSON errors:
```php
$exceptions->shouldRenderJsonWhen(
    fn (Request $request) => $request->is('api/*'),
);
```

### Validation Errors
Automatically formatted by Laravel:
- HTTP 422 status code
- Structured error messages per field

## Testing Strategy

### Unit Tests
- Model relationships
- Authorization logic
- Business logic methods

### Feature Tests
- Complete API endpoint flows
- Authentication & authorization
- File uploads
- Role-based access

### Test Database
Use separate test database to avoid data pollution:
```env
DB_DATABASE=hirehub_test_db
```

## Deployment Considerations

### Production Checklist
- [ ] Set `APP_ENV=production`
- [ ] Set `APP_DEBUG=false`
- [ ] Configure production database
- [ ] Set proper `FRONTEND_URL`
- [ ] Configure S3 for file storage
- [ ] Run `php artisan config:cache`
- [ ] Run `php artisan route:cache`
- [ ] Run `php artisan view:cache`
- [ ] Setup queue workers for background jobs
- [ ] Configure proper CORS origins
- [ ] Setup SSL certificate
- [ ] Configure backup strategy

### Scaling Strategies
1. **Database**: PostgreSQL replication for read-heavy workloads
2. **File Storage**: Move to S3/CloudFlare R2 for distributed access
3. **Caching**: Redis for session and query caching
4. **Queue**: Separate queue workers for background jobs
5. **Load Balancing**: Multiple Laravel instances behind load balancer

## API Versioning Strategy

Future-proof API design:
```
/api/v1/jobs  (Current)
/api/v2/jobs  (Future with breaking changes)
```

## Monitoring & Logging

### Log Channels
- **daily**: Application logs
- **slack**: Critical errors notification
- **stack**: Combined logging

### Metrics to Monitor
- API response times
- Error rates by endpoint
- Authentication failures
- File upload success rates
- Database query performance

## Future Enhancements

### Potential Features
1. Real-time notifications (Laravel Echo + Pusher)
2. Email notifications (job alerts, application updates)
3. Advanced analytics dashboard
4. Video interview scheduling
5. AI-powered resume parsing
6. Automated candidate matching
7. Multi-language support
8. Advanced search with Elasticsearch

### Technical Improvements
1. Implement Laravel Horizon for queue monitoring
2. Add comprehensive test coverage (>80%)
3. Implement API rate limiting
4. Add request/response logging
5. Implement soft deletes for audit trail
6. Add data export functionality (CSV/PDF)
