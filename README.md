# 🎓 E-Learning Management System

A comprehensive online learning platform built with PHP and MySQL, inspired by popular platforms like Udemy and Coursera. This system allows instructors to create and manage courses while students can browse, enroll, and learn through video lectures, quizzes, and resources.

## ✨ Features

### 👨‍🏫 Instructors
- **User Management**: Register, login, and manage instructor profiles
- **Course Creation**: Create comprehensive courses with multiple lessons
- **Content Upload**: Upload video lectures and PDF materials
- **Assessment Tools**: Create quizzes and assignments
- **Analytics**: Track student progress and course performance
- **Course Management**: Edit, update, and manage course content

### 👩‍🎓 Students
- **User Registration**: Easy registration and profile management
- **Course Discovery**: Browse and search for courses with advanced filters
- **Enrollment System**: Enroll in free and paid courses
- **Learning Interface**: Watch videos and download course materials
- **Progress Tracking**: Monitor learning progress and completion
- **Quiz System**: Take assessments and view results
- **Certificates**: Earn completion certificates

### 🛠️ Admin
- **Dashboard**: Comprehensive admin dashboard with system analytics
- **User Management**: Manage students, instructors, and admin accounts
- **Course Approval**: Review and approve/reject course submissions
- **Category Management**: Manage course categories and organization
- **System Reports**: Generate detailed reports and analytics
- **Content Moderation**: Ensure quality and compliance

## 🧩 Core Modules

- **User Authentication** (Students, Instructors, Admin)
- **Course Management** (CRUD operations)
- **Media Upload** (Videos, PDFs, Images)
- **Enrollment System** with progress tracking
- **Quiz System** with multiple question types
- **Certificate Generator**
- **Review & Rating System**
- **Search & Filter System**
- **Payment Integration** (ready for implementation)

## 💻 Tech Stack

| Layer       | Technology        |
|-------------|-------------------|
| **Frontend** | HTML5, CSS3, JavaScript, Bootstrap 5 |
| **Backend**  | PHP 7.4+ (Core PHP) |
| **Database** | MySQL 8.0+ |
| **Server**   | Apache/Nginx |
| **Charts**   | Chart.js |
| **Icons**    | Font Awesome 6 |

## 📁 Project Structure

```
e-learning/
├── index.php                 # Main landing page
├── login.php                 # User login
├── register.php              # User registration
├── logout.php                # Logout functionality
├── courses.php               # Course listing page
├── course_details.php        # Individual course view
├── database.sql              # Database schema
├── README.md                 # Project documentation
├── README_E-Learning.md      # Original specification
│
├── admin/                    # Admin panel
│   ├── dashboard.php         # Admin dashboard
│   ├── users.php            # User management
│   ├── courses.php          # Course management
│   ├── categories.php       # Category management
│   └── reports.php          # System reports
│
├── student/                  # Student area
│   ├── dashboard.php         # Student dashboard
│   ├── enrolled_courses.php  # My courses
│   ├── certificates.php      # Certificates
│   └── profile.php          # Profile management
│
├── instructor/               # Instructor area
│   ├── dashboard.php         # Instructor dashboard
│   ├── create_course.php     # Course creation
│   ├── edit_course.php       # Course editing
│   ├── my_courses.php        # Course management
│   └── analytics.php         # Course analytics
│
├── includes/                 # Core includes
│   ├── db_connect.php       # Database connection
│   └── auth.php             # Authentication functions
│
├── assets/                   # Static assets
│   ├── css/
│   │   └── style.css        # Custom styles
│   ├── js/
│   │   └── main.js          # Main JavaScript
│   └── images/              # Images and icons
│
└── uploads/                  # File uploads
    ├── videos/              # Course videos
    ├── materials/           # Course materials
    ├── thumbnails/          # Course thumbnails
    └── profiles/            # User profile images
```

## 🚀 Installation

### Prerequisites
- PHP 7.4 or higher
- MySQL 8.0 or higher
- Apache/Nginx web server
- Composer (optional, for future enhancements)

### Setup Instructions

1. **Clone the repository**
   ```bash
   git clone https://github.com/yourusername/e-learning-platform.git
   cd e-learning-platform
   ```

2. **Set up the database**
   ```bash
   # Import the database schema
   mysql -u root -p < database.sql
   ```

3. **Configure database connection**
   - Edit `includes/db_connect.php`
   - Update database credentials:
     ```php
     $host = 'localhost';
     $dbname = 'elearning_db';
     $username = 'your_username';
     $password = 'your_password';
     ```

4. **Set up web server**
   - Point your web server to the project directory
   - Ensure PHP has write permissions for the `uploads/` directory

5. **Access the platform**
   - Navigate to `http://localhost/e-learning-platform/`
   - Default admin credentials:
     - Email: `admin@elearning.com`
     - Password: `password`

## 🔧 Configuration

### Database Configuration
Update the database settings in `includes/db_connect.php`:

```php
$host = 'localhost';
$dbname = 'elearning_db';
$username = 'your_username';
$password = 'your_password';
```

### File Upload Settings
Configure upload limits in your PHP settings:

```ini
upload_max_filesize = 500M
post_max_size = 500M
max_execution_time = 300
memory_limit = 512M
```

### Security Settings
- Enable HTTPS in production
- Set secure session configurations
- Implement proper file upload validation
- Use prepared statements (already implemented)

## 👥 User Roles

### Admin
- Full system access
- User management
- Course approval
- System analytics
- Content moderation

### Instructor
- Create and manage courses
- Upload course content
- View student progress
- Course analytics
- Profile management

### Student
- Browse and enroll in courses
- Watch video lectures
- Take quizzes
- Track progress
- Download materials
- Earn certificates

## 📊 Database Schema

The system uses a comprehensive database with the following main tables:

- **users**: User accounts and profiles
- **courses**: Course information and metadata
- **lessons**: Individual course lessons
- **materials**: Course materials and resources
- **enrollments**: Student course enrollments
- **quizzes**: Assessment quizzes
- **quiz_questions**: Quiz questions and options
- **certificates**: Completion certificates
- **reviews**: Course reviews and ratings
- **categories**: Course categories

## 🎨 Customization

### Styling
- Modify `assets/css/style.css` for custom styling
- Bootstrap 5 classes are used throughout
- Responsive design for mobile compatibility

### Functionality
- Add new features in respective modules
- Extend authentication in `includes/auth.php`
- Modify database queries in individual pages

## 🔒 Security Features

- **SQL Injection Protection**: Prepared statements
- **XSS Prevention**: Input sanitization
- **CSRF Protection**: Session-based tokens
- **File Upload Security**: Type and size validation
- **Password Hashing**: bcrypt encryption
- **Session Management**: Secure session handling

## 📈 Performance Optimization

- **Database Indexing**: Optimized queries
- **Image Optimization**: Compressed thumbnails
- **Caching**: Session-based caching
- **Lazy Loading**: Progressive content loading
- **CDN Ready**: External asset loading

## 🚀 Deployment

### Production Checklist
- [ ] Enable HTTPS
- [ ] Configure proper file permissions
- [ ] Set up database backups
- [ ] Implement error logging
- [ ] Configure caching
- [ ] Set up monitoring
- [ ] Test all functionality

### Recommended Hosting
- **Shared Hosting**: Compatible with most providers
- **VPS**: Better performance and control
- **Cloud**: Scalable solutions (AWS, Google Cloud)

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## 📝 License

This project is licensed under the MIT License - see the LICENSE file for details.

## 👨‍💻 Author

**Janvi T.**  
MCA Final Year Project — Sardar Patel University

## 🙏 Acknowledgments

- Bootstrap for the responsive UI framework
- Font Awesome for the icon library
- Chart.js for data visualization
- The open-source community for inspiration

## 📞 Support

For support and questions:
- Create an issue on GitHub
- Email: [your-email@domain.com]
- Documentation: [link-to-docs]

---

**Note**: This is a comprehensive E-Learning platform ready for deployment. The system includes all core features needed for online education and can be extended with additional modules as needed. 