# HireHub API Testing Guide

## Quick Start Testing dengan cURL

### 1. Register User

#### Register sebagai Applicant
```bash
curl -X POST http://localhost:8000/api/register \
  -H "Content-Type: application/json" \
  -d "{\"name\":\"Test Applicant\",\"email\":\"test@example.com\",\"password\":\"password123\",\"password_confirmation\":\"password123\",\"role\":\"applicant\"}"
```

#### Register sebagai Recruiter
```bash
curl -X POST http://localhost:8000/api/register \
  -H "Content-Type: application/json" \
  -d "{\"name\":\"Test Recruiter\",\"email\":\"recruiter@example.com\",\"password\":\"password123\",\"password_confirmation\":\"password123\",\"role\":\"recruiter\"}"
```

### 2. Login
```bash
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d "{\"email\":\"admin@hirehub.com\",\"password\":\"password\"}"
```

**Save the token from response untuk request berikutnya!**

### 3. Get Current User
```bash
curl -X GET http://localhost:8000/api/me \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

### 4. Browse Jobs (Public)
```bash
curl -X GET "http://localhost:8000/api/jobs?search=developer&job_type=full-time"
```

### 5. Create Company (Recruiter only)
```bash
curl -X POST http://localhost:8000/api/companies \
  -H "Authorization: Bearer YOUR_RECRUITER_TOKEN" \
  -F "name=My Company" \
  -F "website=https://mycompany.com" \
  -F "description=A great company"
```

### 6. Create Job (Recruiter only)
```bash
curl -X POST http://localhost:8000/api/jobs \
  -H "Authorization: Bearer YOUR_RECRUITER_TOKEN" \
  -H "Content-Type: application/json" \
  -d "{\"title\":\"Backend Developer\",\"description\":\"We need a Laravel developer\",\"location\":\"Jakarta\",\"job_type\":\"full-time\",\"category\":\"IT\",\"salary_min\":10000000,\"salary_max\":15000000,\"status\":\"published\"}"
```

### 7. Apply to Job (Applicant only)
```bash
curl -X POST http://localhost:8000/api/applications \
  -H "Authorization: Bearer YOUR_APPLICANT_TOKEN" \
  -F "job_id=1" \
  -F "resume=@/path/to/your/resume.pdf"
```

### 8. Update Application Status (Recruiter only)
```bash
curl -X PATCH http://localhost:8000/api/applications/1 \
  -H "Authorization: Bearer YOUR_RECRUITER_TOKEN" \
  -H "Content-Type: application/json" \
  -d "{\"status\":\"screening\"}"
```

### 9. Get Kanban Board (Recruiter only)
```bash
curl -X GET http://localhost:8000/api/jobs/1/kanban \
  -H "Authorization: Bearer YOUR_RECRUITER_TOKEN"
```

### 10. Get Statistics
```bash
curl -X GET http://localhost:8000/api/statistics \
  -H "Authorization: Bearer YOUR_TOKEN"
```

## Testing Workflow

### Workflow 1: Job Seeker Journey
1. Register sebagai applicant
2. Login dan simpan token
3. Browse available jobs
4. View job details
5. Apply to a job dengan upload CV
6. Check application status
7. View own applications

### Workflow 2: Recruiter Journey
1. Register sebagai recruiter
2. Login dan simpan token
3. Create company profile
4. Create job posting
5. View applications untuk job
6. Check kanban board
7. Update application status (drag & drop simulation)
8. Download applicant resume

### Workflow 3: Admin Journey
1. Login sebagai admin
2. View all users
3. View platform statistics
4. Monitor all jobs and applications

## Status Flow untuk ATS Kanban Board

```
applied → screening → interview → offered → rejected
   ↓         ↓           ↓          ↓
[Any status dapat di-update ke status manapun]
```

## Expected Response Formats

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
  "message": "Error message here"
}
```

### Validation Error
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "field_name": ["Error message"]
  }
}
```

## Common HTTP Status Codes

- **200 OK**: Request successful
- **201 Created**: Resource created successfully
- **401 Unauthorized**: Invalid or missing token
- **403 Forbidden**: Insufficient permissions
- **404 Not Found**: Resource not found
- **422 Unprocessable Entity**: Validation error

## Tips untuk Testing

1. **Gunakan Postman atau Insomnia** untuk testing yang lebih mudah
2. **Save tokens** setelah login untuk digunakan di request berikutnya
3. **Test role-based access** dengan login menggunakan user berbeda
4. **Test file uploads** pastikan file PDF dan tidak lebih dari 2MB
5. **Test pagination** dengan parameter `per_page`
6. **Test search & filter** dengan kombinasi berbeda

## Environment Variables untuk Testing

Buat file `.env.testing` untuk testing:

```env
APP_ENV=testing
DB_CONNECTION=pgsql
DB_DATABASE=hirehub_test_db
```

Run tests:
```bash
php artisan test
```
