# 🎓 E-Learning Management System

An online platform that allows instructors to create and manage courses while students can browse, enroll, and learn through video lectures, quizzes, and resources — inspired by Udemy and Coursera.

---

## 📌 Features

### 👨‍🏫 Instructors
- Register & Login
- Create and manage courses
- Upload video lectures and PDF materials
- Add quizzes and assignments

### 👩‍🎓 Students
- Register & Login
- Browse/search for courses
- Enroll in free/paid courses
- Watch videos and download materials
- Take quizzes and view results
- Earn completion certificates

### 🛠️ Admin
- Dashboard to manage users and courses
- Approve/reject course content
- Manage categories and reports

---

## 🧩 Modules

- User Authentication (Students, Instructors, Admin)
- Course Management (CRUD)
- Media Upload (Videos, PDFs)
- Enrollment System
- Quiz System
- Certificate Generator
- Course Progress Tracker
- Review & Rating System
- Payment Gateway (optional)

---

## 💻 Tech Stack

| Layer       | Technology        |
|-------------|-------------------|
| Frontend    | HTML, CSS, JS, Bootstrap |
| Backend     | PHP (Core PHP or Laravel) |
| Database    | MySQL             |
| Optional    | React/Vue (Frontend SPA), Razorpay/Stripe for payments |

---

## 📁 Folder Structure (Example)

```
/e-learning/
├── index.php
├── /admin/
│   ├── dashboard.php
│   └── manage_users.php
├── /student/
│   ├── dashboard.php
│   └── enrolled_courses.php
├── /instructor/
│   ├── dashboard.php
│   └── upload_course.php
├── /assets/
│   ├── css/
│   ├── js/
│   └── images/
├── /uploads/
│   ├── videos/
│   └── materials/
└── /includes/
    ├── db_connect.php
    └── auth.php
```

---

## 🏁 Getting Started

1. Clone the repository
2. Import the database from `database.sql`
3. Update DB credentials in `includes/db_connect.php`
4. Run `localhost/e-learning/index.php` in your browser

---

## 📌 Future Enhancements

- Live classes integration (Zoom/Google Meet)
- Mobile app version
- AI-based recommendations
- Messaging system
- Secure online exams with webcam proctoring

---

## 👩‍💻 Author

**Janvi T.**  
MCA Final Year Project — Sardar Patel University  
Contact: [Your Email]  
GitHub: [Your GitHub Link]

---
