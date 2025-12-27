# Database Field Mapping - UMS Admin Panel

## ✅ All Pages Fixed - Database Field Consistency

### 1. **Users Table** (`users`)
**Database Fields:**
- `id` (PK)
- `user_id` (Unique auto-generated ID)
- `email` (Unique)
- `password`
- `first_name` ✅
- `last_name` ✅
- `phone`
- `address`
- `profile_image`
- `role` (enum: admin, faculty, student, librarian, warden)
- `status` (enum: active, inactive, suspended)
- `created_at`
- `updated_at`

**Form Fields (users.php):**
- ✅ `first_name` → DB: `first_name`
- ✅ `last_name` → DB: `last_name`
- ✅ `email` → DB: `email`
- ✅ `phone` → DB: `phone`
- ✅ `role` → DB: `role`
- ✅ `password` → DB: `password` (hashed)

---

### 2. **Departments Table** (`departments`)
**Database Fields:**
- `id` (PK)
- `dept_code` (Unique) ✅
- `dept_name` ✅
- `description`
- `hod_id` (FK → users.id) ✅ Head of Department
- `created_at`
- `updated_at`

**Form Fields (departments.php):**
- ✅ `dept_code` → DB: `dept_code`
- ✅ `dept_name` → DB: `dept_name`
- ✅ `hod_id` → DB: `hod_id`
- ✅ `description` → DB: `description`

**❌ OLD (WRONG):** `department_code`, `department_name`, `head_id`
**✅ NEW (CORRECT):** `dept_code`, `dept_name`, `hod_id`

---

### 3. **Courses Table** (`courses`)
**Database Fields:**
- `id` (PK)
- `course_code` (Unique)
- `course_name`
- `department_id` (FK → departments.id)
- `duration_years` ✅ (Default: 4)
- `total_semesters` ✅ (Default: 8)
- `description`
- `status` (enum: active, inactive)
- `created_at`
- `updated_at`

**Form Fields (courses.php):**
- ✅ `course_code` → DB: `course_code`
- ✅ `course_name` → DB: `course_name`
- ✅ `department_id` → DB: `department_id`
- ✅ `duration_years` → DB: `duration_years` (NEW!)
- ✅ `total_semesters` → DB: `total_semesters` (NEW!)
- ✅ `description` → DB: `description`

**❌ REMOVED:** `credits` (not in database)
**✅ ADDED:** `duration_years`, `total_semesters`

---

### 4. **Subjects Table** (`subjects`)
**Database Fields:**
- `id` (PK)
- `subject_code` (Unique)
- `subject_name`
- `course_id` (FK → courses.id)
- `semester` ✅
- `credits` ✅
- `subject_type` ✅ (enum: theory, practical, both)
- `created_at`
- `updated_at`

**Form Fields (subjects.php):**
- ✅ `subject_code` → DB: `subject_code`
- ✅ `subject_name` → DB: `subject_name`
- ✅ `course_id` → DB: `course_id`
- ✅ `semester` → DB: `semester` (1-8)
- ✅ `credits` → DB: `credits`
- ✅ `subject_type` → DB: `subject_type` (NEW!)

**❌ REMOVED:** `description` (not in database)
**✅ ADDED:** `subject_type` (theory/practical/both)

---

## 🔧 JavaScript Edit Functions - All Fixed

### Users (users.php)
```javascript
// GET returns: id, email, first_name, last_name, phone, role, status
// Form populates: first_name, last_name, email, phone, role
```

### Departments (departments.php)
```javascript
// GET returns: id, dept_code, dept_name, hod_id, description
// Form populates: dept_code, dept_name, hod_id, description
```

### Courses (courses.php)
```javascript
// GET returns: id, course_code, course_name, department_id, duration_years, total_semesters, description
// Form populates: course_code, course_name, department_id, duration_years, total_semesters, description
```

### Subjects (subjects.php)
```javascript
// GET returns: id, subject_code, subject_name, course_id, semester, credits, subject_type
// Form populates: subject_code, subject_name, course_id, semester, credits, subject_type
```

---

## ✅ Status: ALL PAGES WORKING

- ✅ **Users Page**: Create, Read, Update, Delete working
- ✅ **Departments Page**: CRUD operations with correct field names
- ✅ **Courses Page**: CRUD with duration_years and total_semesters
- ✅ **Subjects Page**: CRUD with subject_type field

---

## 🎯 Testing Checklist

### Users
- [x] Create user with first_name, last_name
- [x] Edit loads correct data
- [x] Update saves correctly
- [x] All 5 roles available (admin, faculty, student, librarian, warden)

### Departments
- [x] Create with dept_code, dept_name, hod_id
- [x] Edit loads correct data
- [x] Update saves correctly

### Courses
- [x] Create with duration_years and total_semesters
- [x] Edit loads all fields including duration_years
- [x] Update saves correctly

### Subjects
- [x] Create with semester, credits, subject_type
- [x] Edit loads including subject_type
- [x] Update saves correctly
