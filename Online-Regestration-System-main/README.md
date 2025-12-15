# AASTU Online University Registration System

A comprehensive web-based platform for managing university registration, course management, grading, and administrative tasks for Adama Science and Technology University (AASTU).

## 🌟 Features

### Student Features
- Course Registration and Management
- Grade Viewing and Tracking
- Cost Sharing Management
- Student Dashboard
- Course Prerequisites Checking
- Registration Status Tracking
- Student Activities Log

### Department Features
- Staff Management
- Grade Management
- Course Approval
- Department Reports
- Student Registration Review
- Cost Sharing Review
- Department Dashboard

### Registrar Features
- Grade Overview
- Registration Approval
- Detailed Grade Reports
- Registrar Dashboard

### Administrative Features
- User Management
- Course Management
- Prerequisites Management
- Registration Settings
- Audit Logs
- Student Management

### General Features
- Secure Authentication System
- Password Recovery System
- Blog System
- Contact Form
- Responsive Design
- File Upload System
- Payment Slip Management

## 🛠️ Technical Stack

- **Frontend**: HTML, CSS, JavaScript
- **Backend**: PHP
- **Database**: MySQL
- **Server**: XAMPP
- **Additional Tools**: 
  - File Upload System
  - PDF Generation
  - Email Notifications

## 📁 Project Structure

### Core Files
- `db_connect.php` - Database connection
- `helpers.php` - Utility functions
- `header.php` & `footer.php` - Common layout components

### Authentication
- `login.php` - User login
- `register.php` - User registration
- `forgot_password_request.php` - Password recovery
- `reset_password_form.php` - Password reset

### Student Module
- `student_dashboard.php` - Student main interface
- `course_registration.php` - Course registration
- `my_courses.php` - Enrolled courses
- `view_grades.php` - Grade viewing
- `student_activities.php` - Activity tracking

### Department Module
- `dept_dashboard.php` - Department interface
- `dept_manage_grades.php` - Grade management
- `dept_manage_staff.php` - Staff management
- `dept_reports.php` - Department reports

### Registrar Module
- `registrar_dashboard.php` - Registrar interface
- `registrar_grade_overview.php` - Grade overview
- `view_detailed_grades.php` - Detailed grade reports

### Admin Module
- `admin_manage_users.php` - User management
- `admin_manage_courses.php` - Course management
- `admin_registration_settings.php` - Registration settings
- `admin_audit_logs.php` - System audit logs

## 🔒 Security Features

- Secure password hashing
- Session management
- Input validation
- SQL injection prevention
- XSS protection
- Access control based on user roles

## 📝 Documentation

The project includes:
- UML Diagram (`UML Diagram aastu_website.drawio.svg`)
- Database Schema (`aastu_website sql.docx`)
- User Documentation (`AASTU users and password.docx`)

## 🚀 Getting Started

1. Clone the repository
2. Set up XAMPP server
3. Import the database schema
4. Configure database connection in `db_connect.php`
5. Access the system through your web browser

## 📋 Prerequisites

- PHP 7.0 or higher
- MySQL 5.6 or higher
- XAMPP or similar local server
- Web browser with JavaScript enabled

## 🔄 Process Flow

1. User Registration/Login
2. Role-based Dashboard Access
3. Course Registration (Students)
4. Grade Management (Department)
5. Final Approval (Registrar)
6. Administrative Oversight

## 📧 Contact

For support or inquiries, please use the contact form in the system or reach out to the system administrators.

## 📄 License

This project is proprietary and belongs to Adama Science and Technology University (AASTU).

---

*Developed for AASTU - Adama Science and Technology University* 