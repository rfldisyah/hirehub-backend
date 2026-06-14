# Frontend Integration Guide

Panduan lengkap untuk mengintegrasikan React frontend dengan HireHub Backend API.

## 🚀 Setup Frontend Project

### 1. Create React Project

```bash
# Using Vite (Recommended)
npm create vite@latest hirehub-frontend -- --template react
cd hirehub-frontend

# OR using Create React App
npx create-react-app hirehub-frontend
cd hirehub-frontend
```

### 2. Install Dependencies

```bash
# Core dependencies
npm install axios react-router-dom

# UI & Styling
npm install tailwindcss postcss autoprefixer
npx tailwindcss init -p

# Animations
npm install framer-motion

# Drag & Drop (for Kanban)
npm install @dnd-kit/core @dnd-kit/sortable

# Form handling
npm install react-hook-form

# File upload
npm install react-dropzone

# State management (optional)
npm install zustand
# OR
npm install @reduxjs/toolkit react-redux

# Icons
npm install lucide-react
# OR
npm install react-icons
```

## 📁 Recommended Folder Structure

```
hirehub-frontend/
├── public/
├── src/
│   ├── api/
│   │   ├── axios.js           # Axios configuration
│   │   ├── auth.js            # Auth API calls
│   │   ├── jobs.js            # Jobs API calls
│   │   ├── applications.js    # Applications API calls
│   │   └── companies.js       # Companies API calls
│   ├── components/
│   │   ├── common/
│   │   │   ├── Button.jsx
│   │   │   ├── Input.jsx
│   │   │   ├── Modal.jsx
│   │   │   ├── Navbar.jsx
│   │   │   └── Footer.jsx
│   │   ├── job/
│   │   │   ├── JobCard.jsx
│   │   │   ├── JobList.jsx
│   │   │   ├── JobFilter.jsx
│   │   │   └── JobDetail.jsx
│   │   ├── application/
│   │   │   ├── ApplicationCard.jsx
│   │   │   ├── ApplicationForm.jsx
│   │   │   └── ApplicationStatus.jsx
│   │   ├── kanban/
│   │   │   ├── KanbanBoard.jsx
│   │   │   ├── KanbanColumn.jsx
│   │   │   └── KanbanCard.jsx
│   │   └── company/
│   │       ├── CompanyCard.jsx
│   │       └── CompanyProfile.jsx
│   ├── contexts/
│   │   └── AuthContext.jsx    # Authentication context
│   ├── hooks/
│   │   ├── useAuth.js         # Auth hook
│   │   ├── useJobs.js         # Jobs hook
│   │   └── useApplications.js # Applications hook
│   ├── pages/
│   │   ├── public/
│   │   │   ├── HomePage.jsx
│   │   │   ├── JobsPage.jsx
│   │   │   ├── JobDetailPage.jsx
│   │   │   ├── LoginPage.jsx
│   │   │   └── RegisterPage.jsx
│   │   ├── applicant/
│   │   │   ├── DashboardPage.jsx
│   │   │   ├── ApplicationsPage.jsx
│   │   │   └── ProfilePage.jsx
│   │   ├── recruiter/
│   │   │   ├── DashboardPage.jsx
│   │   │   ├── JobsPage.jsx
│   │   │   ├── KanbanPage.jsx
│   │   │   └── CompanyPage.jsx
│   │   └── admin/
│   │       ├── DashboardPage.jsx
│   │       └── UsersPage.jsx
│   ├── routes/
│   │   ├── AppRoutes.jsx      # Main routing
│   │   └── ProtectedRoute.jsx # Auth guard
│   ├── utils/
│   │   ├── constants.js       # Constants
│   │   ├── helpers.js         # Helper functions
│   │   └── validators.js      # Validation functions
│   ├── App.jsx
│   └── main.jsx
├── package.json
└── tailwind.config.js
```

## 🔧 Configuration Files

### 1. Axios Configuration (`src/api/axios.js`)

```javascript
import axios from 'axios';

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || 'http://localhost:8000/api',
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  },
});

// Request interceptor
api.interceptors.request.use(
  (config) => {
    const token = localStorage.getItem('token');
    if (token) {
      config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
  },
  (error) => {
    return Promise.reject(error);
  }
);

// Response interceptor
api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401) {
      localStorage.removeItem('token');
      localStorage.removeItem('user');
      window.location.href = '/login';
    }
    return Promise.reject(error);
  }
);

export default api;
```

### 2. Environment Variables (`.env`)

```env
VITE_API_URL=http://localhost:8000/api
VITE_APP_NAME=HireHub
```

### 3. Tailwind Configuration (`tailwind.config.js`)

```javascript
/** @type {import('tailwindcss').Config} */
export default {
  content: [
    "./index.html",
    "./src/**/*.{js,ts,jsx,tsx}",
  ],
  theme: {
    extend: {
      colors: {
        primary: {
          50: '#f0f9ff',
          100: '#e0f2fe',
          500: '#0ea5e9',
          600: '#0284c7',
          700: '#0369a1',
        },
      },
    },
  },
  plugins: [],
}
```

## 🔐 Authentication Implementation

### 1. Auth Context (`src/contexts/AuthContext.jsx`)

```javascript
import React, { createContext, useState, useEffect } from 'react';
import { authAPI } from '../api/auth';

export const AuthContext = createContext();

export const AuthProvider = ({ children }) => {
  const [user, setUser] = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    const token = localStorage.getItem('token');
    if (token) {
      fetchUser();
    } else {
      setLoading(false);
    }
  }, []);

  const fetchUser = async () => {
    try {
      const response = await authAPI.me();
      setUser(response.data.data);
    } catch (error) {
      localStorage.removeItem('token');
    } finally {
      setLoading(false);
    }
  };

  const login = async (credentials) => {
    const response = await authAPI.login(credentials);
    const { user, token } = response.data.data;
    localStorage.setItem('token', token);
    localStorage.setItem('user', JSON.stringify(user));
    setUser(user);
    return user;
  };

  const register = async (data) => {
    const response = await authAPI.register(data);
    const { user, token } = response.data.data;
    localStorage.setItem('token', token);
    localStorage.setItem('user', JSON.stringify(user));
    setUser(user);
    return user;
  };

  const logout = async () => {
    try {
      await authAPI.logout();
    } finally {
      localStorage.removeItem('token');
      localStorage.removeItem('user');
      setUser(null);
    }
  };

  return (
    <AuthContext.Provider value={{ user, loading, login, register, logout }}>
      {children}
    </AuthContext.Provider>
  );
};
```

### 2. Auth API (`src/api/auth.js`)

```javascript
import api from './axios';

export const authAPI = {
  register: (data) => api.post('/register', data),
  login: (credentials) => api.post('/login', credentials),
  logout: () => api.post('/logout'),
  me: () => api.get('/me'),
};
```

### 3. Protected Route (`src/routes/ProtectedRoute.jsx`)

```javascript
import React from 'react';
import { Navigate } from 'react-router-dom';
import { useAuth } from '../hooks/useAuth';

export const ProtectedRoute = ({ children, roles }) => {
  const { user, loading } = useAuth();

  if (loading) {
    return <div>Loading...</div>;
  }

  if (!user) {
    return <Navigate to="/login" replace />;
  }

  if (roles && !roles.includes(user.role)) {
    return <Navigate to="/" replace />;
  }

  return children;
};
```

## 📋 API Integration Examples

### 1. Jobs API (`src/api/jobs.js`)

```javascript
import api from './axios';

export const jobsAPI = {
  getAll: (params) => api.get('/jobs', { params }),
  getById: (id) => api.get(`/jobs/${id}`),
  create: (data) => api.post('/jobs', data),
  update: (id, data) => api.put(`/jobs/${id}`, data),
  delete: (id) => api.delete(`/jobs/${id}`),
  getMyJobs: (params) => api.get('/my-jobs', { params }),
  getKanban: (jobId) => api.get(`/jobs/${jobId}/kanban`),
};
```

### 2. Applications API (`src/api/applications.js`)

```javascript
import api from './axios';

export const applicationsAPI = {
  getAll: (params) => api.get('/applications', { params }),
  getById: (id) => api.get(`/applications/${id}`),
  create: (formData) => api.post('/applications', formData, {
    headers: { 'Content-Type': 'multipart/form-data' }
  }),
  updateStatus: (id, status) => api.patch(`/applications/${id}`, { status }),
  delete: (id) => api.delete(`/applications/${id}`),
  downloadResume: (id) => api.get(`/applications/${id}/download`, {
    responseType: 'blob'
  }),
};
```

### 3. Companies API (`src/api/companies.js`)

```javascript
import api from './axios';

export const companiesAPI = {
  getAll: (params) => api.get('/companies', { params }),
  getById: (id) => api.get(`/companies/${id}`),
  create: (formData) => api.post('/companies', formData, {
    headers: { 'Content-Type': 'multipart/form-data' }
  }),
  update: (id, formData) => api.put(`/companies/${id}`, formData, {
    headers: { 'Content-Type': 'multipart/form-data' }
  }),
  delete: (id) => api.delete(`/companies/${id}`),
};
```

## 🎨 Component Examples

### 1. Job Card with Framer Motion

```javascript
import { motion } from 'framer-motion';
import { MapPin, Briefcase, DollarSign } from 'lucide-react';

export const JobCard = ({ job, onClick }) => {
  return (
    <motion.div
      whileHover={{ scale: 1.02 }}
      whileTap={{ scale: 0.98 }}
      className="bg-white rounded-lg shadow-md p-6 cursor-pointer"
      onClick={onClick}
    >
      <div className="flex items-start justify-between">
        <div>
          <h3 className="text-xl font-semibold text-gray-900">
            {job.title}
          </h3>
          <p className="text-sm text-gray-600 mt-1">
            {job.company.name}
          </p>
        </div>
        {job.company.logo_path && (
          <img 
            src={`${import.meta.env.VITE_API_URL}/../storage/${job.company.logo_path}`}
            alt={job.company.name}
            className="w-12 h-12 rounded-lg object-cover"
          />
        )}
      </div>

      <div className="mt-4 space-y-2">
        <div className="flex items-center text-sm text-gray-600">
          <MapPin className="w-4 h-4 mr-2" />
          {job.location}
        </div>
        <div className="flex items-center text-sm text-gray-600">
          <Briefcase className="w-4 h-4 mr-2" />
          {job.job_type}
        </div>
        {job.salary_min && (
          <div className="flex items-center text-sm text-gray-600">
            <DollarSign className="w-4 h-4 mr-2" />
            Rp {job.salary_min.toLocaleString()} - Rp {job.salary_max.toLocaleString()}
          </div>
        )}
      </div>

      <motion.button
        whileHover={{ backgroundColor: '#0284c7' }}
        className="mt-4 w-full bg-primary-500 text-white py-2 rounded-lg"
      >
        View Details
      </motion.button>
    </motion.div>
  );
};
```

### 2. Kanban Board with Drag & Drop

```javascript
import { useState } from 'react';
import { DndContext, DragOverlay } from '@dnd-kit/core';
import { KanbanColumn } from './KanbanColumn';
import { applicationsAPI } from '../../api/applications';

const STATUSES = [
  { id: 'applied', title: 'Applied', color: 'bg-blue-500' },
  { id: 'screening', title: 'Screening', color: 'bg-yellow-500' },
  { id: 'interview', title: 'Interview', color: 'bg-purple-500' },
  { id: 'offered', title: 'Offered', color: 'bg-green-500' },
  { id: 'rejected', title: 'Rejected', color: 'bg-red-500' },
];

export const KanbanBoard = ({ jobId }) => {
  const [applications, setApplications] = useState({});
  const [activeId, setActiveId] = useState(null);

  useEffect(() => {
    fetchKanban();
  }, [jobId]);

  const fetchKanban = async () => {
    const response = await jobsAPI.getKanban(jobId);
    setApplications(response.data.data);
  };

  const handleDragEnd = async (event) => {
    const { active, over } = event;
    
    if (!over || active.id === over.id) return;

    const applicationId = active.id;
    const newStatus = over.id;

    try {
      await applicationsAPI.updateStatus(applicationId, newStatus);
      await fetchKanban(); // Refresh data
    } catch (error) {
      console.error('Failed to update status:', error);
    }

    setActiveId(null);
  };

  return (
    <DndContext onDragEnd={handleDragEnd} onDragStart={({ active }) => setActiveId(active.id)}>
      <div className="flex gap-4 overflow-x-auto pb-4">
        {STATUSES.map((status) => (
          <KanbanColumn
            key={status.id}
            status={status}
            applications={applications[status.id] || []}
          />
        ))}
      </div>
      
      <DragOverlay>
        {activeId ? <ApplicationCardOverlay id={activeId} /> : null}
      </DragOverlay>
    </DndContext>
  );
};
```

### 3. Application Form with File Upload

```javascript
import { useForm } from 'react-hook-form';
import { useDropzone } from 'react-dropzone';
import { Upload } from 'lucide-react';
import { applicationsAPI } from '../../api/applications';

export const ApplicationForm = ({ jobId, onSuccess }) => {
  const { register, handleSubmit, setValue, watch } = useForm();
  const [loading, setLoading] = useState(false);
  const resume = watch('resume');

  const { getRootProps, getInputProps } = useDropzone({
    accept: { 'application/pdf': ['.pdf'] },
    maxSize: 2 * 1024 * 1024, // 2MB
    multiple: false,
    onDrop: (acceptedFiles) => {
      if (acceptedFiles.length > 0) {
        setValue('resume', acceptedFiles[0]);
      }
    },
  });

  const onSubmit = async (data) => {
    setLoading(true);
    try {
      const formData = new FormData();
      formData.append('job_id', jobId);
      formData.append('resume', data.resume);

      await applicationsAPI.create(formData);
      onSuccess();
    } catch (error) {
      console.error('Failed to submit application:', error);
    } finally {
      setLoading(false);
    }
  };

  return (
    <form onSubmit={handleSubmit(onSubmit)} className="space-y-4">
      <div
        {...getRootProps()}
        className="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center cursor-pointer hover:border-primary-500"
      >
        <input {...getInputProps()} />
        <Upload className="w-12 h-12 mx-auto mb-4 text-gray-400" />
        <p className="text-sm text-gray-600">
          {resume ? resume.name : 'Drag & drop your resume (PDF, max 2MB)'}
        </p>
      </div>

      <button
        type="submit"
        disabled={!resume || loading}
        className="w-full bg-primary-500 text-white py-3 rounded-lg disabled:opacity-50"
      >
        {loading ? 'Submitting...' : 'Submit Application'}
      </button>
    </form>
  );
};
```

## 🎭 Animation Examples with Framer Motion

### Page Transitions

```javascript
import { motion } from 'framer-motion';

const pageVariants = {
  initial: { opacity: 0, y: 20 },
  animate: { opacity: 1, y: 0 },
  exit: { opacity: 0, y: -20 },
};

export const AnimatedPage = ({ children }) => (
  <motion.div
    variants={pageVariants}
    initial="initial"
    animate="animate"
    exit="exit"
    transition={{ duration: 0.3 }}
  >
    {children}
  </motion.div>
);
```

### Stagger Children Animation

```javascript
const containerVariants = {
  hidden: { opacity: 0 },
  show: {
    opacity: 1,
    transition: {
      staggerChildren: 0.1
    }
  }
};

const itemVariants = {
  hidden: { opacity: 0, y: 20 },
  show: { opacity: 1, y: 0 }
};

export const JobList = ({ jobs }) => (
  <motion.div
    variants={containerVariants}
    initial="hidden"
    animate="show"
    className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6"
  >
    {jobs.map((job) => (
      <motion.div key={job.id} variants={itemVariants}>
        <JobCard job={job} />
      </motion.div>
    ))}
  </motion.div>
);
```

## 🔍 Search & Filter Implementation

```javascript
import { useState, useEffect } from 'react';
import { jobsAPI } from '../api/jobs';

export const useJobsFilter = () => {
  const [jobs, setJobs] = useState([]);
  const [loading, setLoading] = useState(false);
  const [filters, setFilters] = useState({
    search: '',
    location: '',
    job_type: '',
    category: '',
    salary_min: '',
    salary_max: '',
  });

  useEffect(() => {
    fetchJobs();
  }, [filters]);

  const fetchJobs = async () => {
    setLoading(true);
    try {
      const params = Object.fromEntries(
        Object.entries(filters).filter(([_, v]) => v !== '')
      );
      const response = await jobsAPI.getAll(params);
      setJobs(response.data.data);
    } catch (error) {
      console.error('Failed to fetch jobs:', error);
    } finally {
      setLoading(false);
    }
  };

  const updateFilter = (key, value) => {
    setFilters((prev) => ({ ...prev, [key]: value }));
  };

  const resetFilters = () => {
    setFilters({
      search: '',
      location: '',
      job_type: '',
      category: '',
      salary_min: '',
      salary_max: '',
    });
  };

  return { jobs, loading, filters, updateFilter, resetFilters };
};
```

## 🚦 Routing Setup

```javascript
import { BrowserRouter, Routes, Route } from 'react-router-dom';
import { AuthProvider } from './contexts/AuthContext';
import { ProtectedRoute } from './routes/ProtectedRoute';

// Import pages...

export default function App() {
  return (
    <BrowserRouter>
      <AuthProvider>
        <Routes>
          {/* Public routes */}
          <Route path="/" element={<HomePage />} />
          <Route path="/jobs" element={<JobsPage />} />
          <Route path="/jobs/:id" element={<JobDetailPage />} />
          <Route path="/login" element={<LoginPage />} />
          <Route path="/register" element={<RegisterPage />} />

          {/* Applicant routes */}
          <Route path="/applicant" element={
            <ProtectedRoute roles={['applicant']}>
              <ApplicantLayout />
            </ProtectedRoute>
          }>
            <Route index element={<ApplicantDashboard />} />
            <Route path="applications" element={<ApplicationsPage />} />
            <Route path="profile" element={<ProfilePage />} />
          </Route>

          {/* Recruiter routes */}
          <Route path="/recruiter" element={
            <ProtectedRoute roles={['recruiter']}>
              <RecruiterLayout />
            </ProtectedRoute>
          }>
            <Route index element={<RecruiterDashboard />} />
            <Route path="jobs" element={<JobsManagementPage />} />
            <Route path="jobs/:id/kanban" element={<KanbanPage />} />
            <Route path="company" element={<CompanyPage />} />
          </Route>

          {/* Admin routes */}
          <Route path="/admin" element={
            <ProtectedRoute roles={['admin']}>
              <AdminLayout />
            </ProtectedRoute>
          }>
            <Route index element={<AdminDashboard />} />
            <Route path="users" element={<UsersPage />} />
          </Route>
        </Routes>
      </AuthProvider>
    </BrowserRouter>
  );
}
```

## 🎯 Key Integration Points

1. **Authentication Flow**: Login → Store token → Axios interceptor adds token → Access protected routes
2. **File Uploads**: Use FormData for resume and logo uploads
3. **Drag & Drop**: Use @dnd-kit for Kanban board
4. **Real-time Updates**: Fetch kanban data after status update
5. **Error Handling**: Global error interceptor redirects to login on 401
6. **Animations**: Use Framer Motion for smooth transitions
7. **Responsive Design**: Use Tailwind CSS breakpoints

## 📝 Checklist for Frontend

- [ ] Setup React project with Vite
- [ ] Install all dependencies
- [ ] Configure Axios with interceptors
- [ ] Implement authentication context
- [ ] Create protected routes
- [ ] Build job listing with filters
- [ ] Implement job detail page
- [ ] Build application submission form
- [ ] Create Kanban board with drag-and-drop
- [ ] Add Framer Motion animations
- [ ] Style with Tailwind CSS
- [ ] Test all features
- [ ] Deploy frontend

## 🔗 Resources

- [React Documentation](https://react.dev/)
- [Tailwind CSS Documentation](https://tailwindcss.com/docs)
- [Framer Motion Documentation](https://www.framer.com/motion/)
- [React Router Documentation](https://reactrouter.com/)
- [Axios Documentation](https://axios-http.com/)
- [@dnd-kit Documentation](https://docs.dndkit.com/)

---

**Ready to build an amazing frontend! 🚀**
