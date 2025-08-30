
# 📘 Instructor Panel – Page Flow Documentation

This document explains the **Instructor-side functionality** for managing courses and students.  

---

## 1. `instructor_create_course.php`

### Purpose
- Allow instructors to **add new courses**.  
- After creation, redirect to a page where they can **manage (view/edit/delete)** their uploaded course(s).  

### Features
- **Form Fields**:
  - Course Title  
  - Description  
  - Category (dropdown from DB)  
  - Thumbnail (upload to `/uploads/thumbnails/`)  
- **On Submit**:
  - Save the course in the `courses` table.  
  - Set `status = 'pending'` (or active by default, depending on your system).  
  - Redirect to `instructor_courses.php` with a message → "Course created successfully!"  

---

## 2. `instructor_courses.php`

### Purpose
- Display a **list of all courses** created by the currently logged-in instructor.  

### Features
- **Table/List View**:
  - Course Title  
  - Thumbnail (small image)  
  - Description (shortened)  
  - Category  
  - Status (Active / Pending / Inactive)  
  - Actions:  
    - ✏️ Edit → goes to `instructor_create_course.php?id={course_id}` (form pre-filled)  
    - ❌ Delete → removes course from DB after confirmation  
    - 👩‍🎓 View Students → goes to `instructor_students.php?course_id={course_id}`  

---

## 3. `instructor_students.php`

### Purpose
- Show the **list of students enrolled** in a particular course.  

### Features
- **Table View**:
  - Student Name  
  - Email  
  - Enrollment Date  
- **Data Source**:
  - Use the `enrollments` table (join with `users` table).  
- **Filter**:
  - Only show students **enrolled in courses created by the logged-in instructor**.  

---

## 🔗 Page Flow

1. Instructor logs in → goes to `instructor_dashboard.php`.  
2. Clicks "Create Course" → redirected to `instructor_create_course.php`.  
3. Submits form → course is added → redirected to `instructor_courses.php`.  
4. In `instructor_courses.php`, instructor can:  
   - Edit course → redirects to `instructor_create_course.php?id={course_id}`  
   - Delete course → removes it from DB  
   - View enrolled students → redirects to `instructor_students.php?course_id={course_id}`  
5. In `instructor_students.php`, instructor sees all students in that course.  

---

## 📊 Database Recap

### `courses`
| id | instructor_id | title | description | category_id | thumbnail | status | created_at |

### `enrollments`
| id | course_id | student_id | enrolled_at |

### `users`
| id | name | email | role | password | created_at |

---

✅ This way, your **Instructor panel** will have a **clear 3-page structure**:  
- Create/Edit Course → `instructor_create_course.php`  
- Manage Courses → `instructor_courses.php`  
- View Enrolled Students → `instructor_students.php`  
