# HireHub API Quick Reference

## 🚀 Quick Start

```bash
# Start server
php artisan serve

# API Base URL
http://localhost:8000/api
```

## 🔑 Authentication

### Register
```bash
POST /api/register
{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "password123",
  "password_confirmation": "password123",
  "role": "applicant"  // admin, recruiter, applicant
}
```

### Login (Get Token)
```bash
POST /api/login
{
  "email": "john@example.com",
  "password": "password123"
}

Response:
{
  "success": true,
  "data": {
    "token": "1|xxxxx..."
  }
}
```

### Use Token in Requests
```
Authorization: Bearer 1|xxxxx...
```

## 📋 All Endpoints

| Method | Endpoint | Auth | Role | Description |
|--------|----------|------|------|-------------|
| **Authentication** |
| POST | `/api/register` | ❌ | All | Register new user |
| POST | `/api/login` | ❌ | All | Login and get token |
| POST | `/api/logout` | ✅ | All | Logout and revoke token |
| GET | `/api/me` | ✅ | All | Get current user |
| **Jobs** |
| GET | `/api/jobs` | ❌ | All | List all published jobs |
| GET | `/api/jobs/{id}` | ❌ | All | Get job detail |
| POST | `/api/jobs` | ✅ | Recruiter/Admin | Create new job |
| PUT | `/api/jobs/{id}` | ✅ | Owner/Admin | Update job |
| DELETE | `/api/jobs/{id}` | ✅ | Owner/Admin | Delete job |
| GET | `/api/my-jobs` | ✅ | Recruiter | Get recruiter's jobs |
| GET | `/api/jobs/{id}/kanban` | ✅ | Recruiter/Admin | Get kanban board |
| **Applications** |
| GET | `/api/applications` | ✅ | All | List applications (role-filtered) |
| POST | `/api/applications` | ✅ | Applicant | Submit application |
| GET | `/api/applications/{id}` | ✅ | Owner/Recruiter/Admin | Get detail |
| PATCH | `/api/applications/{id}` | ✅ | Recruiter/Admin | Update status |
| DELETE | `/api/applications/{id}` | ✅ | Owner/Admin | Delete application |
| GET | `/api/applications/{id}/download` | ✅ | Authorized | Download resume |
| **Companies** |
| GET | `/api/companies` | ❌ | All | List all companies |
| GET | `/api/companies/{id}` | ❌ | All | Get company detail |
| POST | `/api/companies` | ✅ | Recruiter | Create company |
| PUT | `/api/companies/{id}` | ✅ | Owner/Admin | Update company |
| DELETE | `/api/companies/{id}` | ✅ | Owner/Admin | Delete company |
| **Users** |
| GET | `/api/users` | ✅ | Admin | List all users |
| PUT | `/api/profile` | ✅ | All | Update own profile |
| GET | `/api/statistics` | ✅ | All | Get dashboard stats |

## 🔍 Query Parameters

### Jobs Listing
```
GET /api/jobs?search=developer&location=jakarta&job_type=full-time&category=IT&salary_min=10000000&salary_max=20000000&per_page=15
```

**Parameters:**
- `search` - Search in title and company name
- `location` - Filter by location
- `job_type` - Filter by type (full-time, part-time, contract, remote)
- `category` - Filter by category
- `salary_min` - Minimum salary
- `salary_max` - Maximum salary
- `per_page` - Results per page (default: 15)

### Applications Listing
```
GET /api/applications?status=applied&job_id=1&per_page=20
```

**Parameters:**
- `status` - Filter by status
- `job_id` - Filter by job
- `per_page` - Results per page (default: 20)

## 📤 File Uploads

### Submit Application (with Resume)
```bash
POST /api/applications
Content-Type: multipart/form-data

Fields:
- job_id: 1
- resume: [PDF file, max 2MB]
```

### Create/Update Company (with Logo)
```bash
POST /api/companies
Content-Type: multipart/form-data

Fields:
- name: "Tech Corp"
- website: "https://techcorp.com"
- description: "..."
- logo: [Image file, max 2MB]
```

## 🎨 Application Status Flow

```
applied → screening → interview → offered
                                    ↓
                                rejected
```

**Valid Statuses:**
- `applied` - Initial application
- `screening` - Under review
- `interview` - Interview scheduled
- `offered` - Job offered
- `rejected` - Rejected at any stage

## 📊 Response Format

### Success Response
```json
{
  "success": true,
  "message": "Operation successful",
  "data": { ... }
}
```

### Error Response
```json
{
  "success": false,
  "message": "Error description"
}
```

### Validation Error
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "email": ["The email field is required."],
    "password": ["The password must be at least 8 characters."]
  }
}
```

### Pagination Response
```json
{
  "success": true,
  "data": {
    "current_page": 1,
    "data": [ ... ],
    "first_page_url": "...",
    "from": 1,
    "last_page": 5,
    "last_page_url": "...",
    "next_page_url": "...",
    "path": "...",
    "per_page": 15,
    "prev_page_url": null,
    "to": 15,
    "total": 73
  }
}
```

## 🧪 Test Credentials

```
Admin:          admin@hirehub.com         / password
Recruiter 1:    recruiter1@example.com    / password
Recruiter 2:    recruiter2@example.com    / password
Applicant 1:    applicant1@example.com    / password
Applicant 2:    applicant2@example.com    / password
Applicant 3:    applicant3@example.com    / password
```

## 💻 cURL Examples

### Login
```bash
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@hirehub.com","password":"password"}'
```

### Get Jobs
```bash
curl http://localhost:8000/api/jobs?search=developer
```

### Create Job (Authenticated)
```bash
curl -X POST http://localhost:8000/api/jobs \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "title":"Backend Developer",
    "description":"We need a Laravel expert",
    "location":"Jakarta",
    "job_type":"full-time",
    "category":"IT",
    "salary_min":12000000,
    "salary_max":18000000,
    "status":"published"
  }'
```

### Apply to Job (Authenticated)
```bash
curl -X POST http://localhost:8000/api/applications \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -F "job_id=1" \
  -F "resume=@/path/to/resume.pdf"
```

### Update Application Status (Recruiter)
```bash
curl -X PATCH http://localhost:8000/api/applications/1 \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"status":"screening"}'
```

### Get Kanban Board (Recruiter)
```bash
curl http://localhost:8000/api/jobs/1/kanban \
  -H "Authorization: Bearer YOUR_TOKEN"
```

## 🔒 Authorization Matrix

| Resource | Create | Read Own | Read All | Update Own | Update All | Delete Own | Delete All |
|----------|--------|----------|----------|------------|------------|------------|------------|
| **Admin** | | | | | | | |
| Users | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| Companies | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| Jobs | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| Applications | - | ✅ | ✅ | - | ✅ | - | ✅ |
| **Recruiter** | | | | | | | |
| Companies | ✅ | ✅ | ✅ (all) | ✅ | ❌ | ✅ | ❌ |
| Jobs | ✅ | ✅ | ✅ (all) | ✅ | ❌ | ✅ | ❌ |
| Applications | - | ✅ | ✅ (own jobs) | - | ✅ (own jobs) | - | ❌ |
| **Applicant** | | | | | | | |
| Applications | ✅ | ✅ | ❌ | - | ❌ | ✅ | ❌ |

## ⚡ Common Use Cases

### 1. Job Seeker Flow
```bash
# 1. Register
POST /api/register

# 2. Login
POST /api/login

# 3. Browse jobs
GET /api/jobs?search=developer

# 4. View job detail
GET /api/jobs/1

# 5. Apply to job
POST /api/applications (with resume)

# 6. Check application status
GET /api/applications
```

### 2. Recruiter Flow
```bash
# 1. Login
POST /api/login

# 2. Create company
POST /api/companies (with logo)

# 3. Create job posting
POST /api/jobs

# 4. View applications
GET /api/applications?job_id=1

# 5. View kanban board
GET /api/jobs/1/kanban

# 6. Update application status
PATCH /api/applications/1

# 7. Download resume
GET /api/applications/1/download
```

### 3. Admin Flow
```bash
# 1. Login
POST /api/login

# 2. View all users
GET /api/users

# 3. View statistics
GET /api/statistics

# 4. Moderate content
# Can update/delete any resource
```

## 🐛 Common Errors

### 401 Unauthorized
```json
{"message": "Unauthenticated."}
```
**Solution:** Include valid token in Authorization header

### 403 Forbidden
```json
{"success": false, "message": "Unauthorized"}
```
**Solution:** Check user role/permissions

### 404 Not Found
```json
{"message": "No query results for model [App\\Models\\Job] 999"}
```
**Solution:** Verify resource ID exists

### 422 Unprocessable Entity
```json
{
  "message": "The given data was invalid.",
  "errors": { ... }
}
```
**Solution:** Fix validation errors in request body

## 📝 Notes

- All timestamps are in UTC
- Salary values are in IDR (Indonesian Rupiah)
- File uploads max size: 2MB
- Resume format: PDF only
- Logo format: JPEG, PNG, JPG
- Default pagination: 15 items per page
- Token never expires (configurable in sanctum.php)

## 🔗 Related Documentation

- [README.md](README.md) - Full installation guide
- [API_TESTING.md](API_TESTING.md) - Detailed testing guide
- [ARCHITECTURE.md](ARCHITECTURE.md) - System architecture
- [DEPLOYMENT.md](DEPLOYMENT.md) - Production deployment
- [BACKEND_SUMMARY.md](BACKEND_SUMMARY.md) - Complete overview
