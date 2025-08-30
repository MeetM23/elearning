# 🎓 Instructor Panel - Setup & Usage Guide

## 📋 Overview

The Instructor Panel is a complete system that allows instructors to manage their courses and students on the E-Learning Platform. It consists of three main pages as documented in `instructor_panel.md`.

## 🚀 Quick Setup

### 1. Database Setup
Make sure your database is set up with the schema from `database.sql`. The system requires these tables:
- `users` (with role field)
- `categories`
- `courses`
- `enrollments`
- `lessons`
- `materials`

### 2. Create Instructor Account
Run `create_instructor.php` in your browser to create a test instructor account:
- **Email:** instructor@test.com
- **Password:** password123
- **Role:** instructor

⚠️ **Important:** Remove `create_instructor.php` after testing in production!

### 3. File Permissions
Ensure the `uploads/thumbnails/` directory is writable by your web server.

## 🎯 Features

### 📚 Course Management
- **Create Course** (`instructor_create_course.php`)
  - Course title, description, category selection
  - Thumbnail upload (JPG, PNG, GIF)
  - Price setting
  - Status management (pending/approved)

- **Manage Courses** (`instructor_courses.php`)
  - View all created courses
  - Edit existing courses
  - Delete courses with confirmation
  - View student enrollment counts
  - Course status indicators

- **Student Management** (`instructor_students.php`)
  - View enrolled students
  - Filter by specific course
  - Student progress tracking
  - Enrollment dates

## 🔐 Security Features

- **Role-based Access Control:** Only users with 'instructor' role can access
- **Ownership Verification:** Instructors can only manage their own courses
- **Input Sanitization:** All user inputs are properly sanitized
- **File Upload Security:** Only image files allowed, size limits enforced

## 🎨 UI Features

- **Responsive Design:** Works on desktop and mobile
- **Bootstrap 5:** Modern, clean interface
- **Font Awesome Icons:** Professional iconography
- **Interactive Elements:** Modals, dropdowns, progress bars
- **Status Indicators:** Color-coded badges for course status

## 📱 Navigation Flow

1. **Login** → `login.php`
2. **Dashboard** → `instructor_dashboard.php`
3. **Create Course** → `instructor_create_course.php`
4. **Manage Courses** → `instructor_courses.php`
5. **View Students** → `instructor_students.php`

## 🛠️ Technical Details

### File Structure
```
instructor_create_course.php  - Course creation/editing form
instructor_courses.php        - Course management interface
instructor_students.php       - Student enrollment view
instructor_dashboard.php      - Main instructor dashboard
```

### Database Queries
- Uses prepared statements for security
- JOIN operations for related data
- Subqueries for counts and statistics
- Proper indexing on foreign keys

### File Uploads
- Thumbnails stored in `uploads/thumbnails/`
- Unique filenames using `uniqid()`
- File type validation
- Directory creation if needed

## 🧪 Testing

### Test Scenarios
1. **Create Course:** Fill out form, upload image, submit
2. **Edit Course:** Modify existing course details
3. **Delete Course:** Remove course with confirmation
4. **View Students:** Check enrollment lists
5. **Course Filtering:** Filter students by course

### Test Data
- Use `create_instructor.php` for instructor account
- Create sample courses through the interface
- Enroll test students to see student management

## 🚨 Troubleshooting

### Common Issues
1. **Upload Directory:** Ensure `uploads/thumbnails/` is writable
2. **Database Connection:** Check `includes/db_connect.php` settings
3. **Session Issues:** Verify session configuration
4. **File Permissions:** Check web server write permissions

### Error Messages
- "Course not found": Verify course ID and ownership
- "Upload failed": Check directory permissions
- "Database error": Review SQL queries and connections

## 🔒 Production Considerations

1. **Remove Test Files:** Delete `create_instructor.php`
2. **Secure Uploads:** Implement additional file validation
3. **Rate Limiting:** Add upload and form submission limits
4. **Logging:** Implement activity logging for instructors
5. **Backup:** Regular database and file backups

## 📞 Support

For issues or questions:
1. Check database connection settings
2. Verify file permissions
3. Review error logs
4. Test with sample data

---

**Happy Teaching! 🎓✨**
