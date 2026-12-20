# University Student Management System (USMS)
### Full-Stack Academic Administration & Records Portal

The **University Student Management System (USMS)** is a production-ready, full-stack web application developed strictly in accordance with the Software Requirements Specification (SRS v1.0) for **Group 2** under course instructor **Mr. Bilal Umar**.

Built with a pure **PHP (PDO), MySQL, HTML5, CSS3, and JavaScript** architecture, it features all **six core modules**, **three user roles** governed by strict Role-Based Access Control (RBAC), and a **normalized 3NF relational database schema** across 9 tables.

---

## 1. Project Directory Location

📁 **Project Root Directory:**
[`C:/Users/Sheheryar Gul/.gemini/antigravity/scratch/university-student-management/`](file:///C:/Users/Sheheryar%20Gul/.gemini/antigravity/scratch/university-student-management)

> [!TIP]
> You can open this directory as your active workspace in Antigravity IDE, run it using the PHP built-in web server, or copy it to your XAMPP `htdocs` directory (`C:\xampp\htdocs\university-student-management`) to access it via Apache.

---

## 2. Pre-Configured Demo Credentials

All demo user accounts are pre-seeded in `usms_database.sql` with secure bcrypt password hashing (`password_verify` compatible):

| Role | Username | Institutional Email | Password | Scope & Responsibilities |
| :--- | :--- | :--- | :--- | :--- |
| **Administrator** | `admin` | `admin@usms.edu` | `Password@123` | Full administrative control: manage students, departments, courses, faculty, course enrollments, system metrics. |
| **Faculty** | `faculty` *(or `dr.bilal`)* | `bilal.umar@usms.edu` | `Password@123` | Instructor portal: view assigned courses, mark & update lecture attendance, enter examination marks, calculate grades. |
| **Student** | `student` *(or `mahnoor`)* | `mahnoor@student.usms.edu` | `Password@123` | Student portal: personal profile, registered courses, attendance rates, official published results transcript. |

*Additional student accounts for all SRS Group 2 team members:*
- `pakeeza.saqlain` (`pakeeza@student.usms.edu`) &bull; `Password@123` (Reg: `UOC-ITEF2025-078`)
- `komal.naveed` (`komal@student.usms.edu`) &bull; `Password@123` (Reg: `UOC-ITEF2025-073`)
- `aisal.batool` (`aisal@student.usms.edu`) &bull; `Password@123` (Reg: `UOC-ITEF2025-088`)
- `rimsha.naz` (`rimsha@student.usms.edu`) &bull; `Password@123` (Reg: `UOC-ITEF2025-099`)
- `amina.komal` (`amina@student.usms.edu`) &bull; `Password@123` (Reg: `UOC-ITEF2025-079`)
- `ramla.gul` (`ramla@student.usms.edu`) &bull; `Password@123` (Reg: `UOC-ITEF2025-094`)

---

## 3. Database Architecture (`usms_database.sql`)

The database `university_student_management` is provided in:
- 📄 Root copy: [`usms_database.sql`](file:///C:/Users/Sheheryar%20Gul/.gemini/antigravity/scratch/university-student-management/usms_database.sql)
- 📄 Database folder: [`database/usms_database.sql`](file:///C:/Users/Sheheryar%20Gul/.gemini/antigravity/scratch/university-student-management/database/usms_database.sql)

It features **9 normalized tables** maintaining 3NF relational data integrity:

```
                            ┌───────────────┐
                            │     users     │
                            └───────┬───────┘
                     ┌──────────────┴──────────────┐
                     ▼                             ▼
              ┌─────────────┐               ┌─────────────┐
              │   faculty   │               │  students   │
              └──────┬──────┘               └──────┬──────┘
                     │                             │
                     ▼                             ▼
┌──────────────┐◄────┴──────────┐           ┌──────┴──────────────┐
│ departments  │                │           │     enrollments     │◄───┐
└──────▲───────┘                │           └──────┬──────────────┘    │
       │                        ▼                  │                   │
       └─────────────────┌─────────────┐           ├─────────────┐     │
                         │   courses   │◄──────────┘             │     │
                         └─────────────┘                         │     │
                                                                 ▼     │
                                                          ┌────────────┴─┐
                                                          │  attendance  │
                                                          └──────────────┘
                                                          ┌──────────────┐
                                                          │   results    │
                                                          └──────────────┘
                                                          ┌─────────────────────┐
                                                          │  academic_sessions  │
                                                          └─────────────────────┘
```

1. **`users`**: Central authentication table (`user_id`, `username`, `email`, `password_hash`, `role`, `status`, `last_login`).
2. **`departments`**: Academic divisions (`department_id`, `department_code` UNIQUE, `department_name`, `head_of_department`, `contact_email`, `contact_phone`, `status`).
3. **`faculty`**: Academic staff profiles (`faculty_id`, `user_id`, `department_id`, `faculty_code` UNIQUE, `first_name`, `last_name`, `email`, `designation`, `qualification`, `status`).
4. **`students`**: Student records (`student_id`, `user_id`, `department_id`, `student_reg_no` UNIQUE, `first_name`, `last_name`, `email`, `phone`, `date_of_birth`, `gender`, `admission_date`, `current_semester`, `status`).
5. **`academic_sessions`**: Semesters/terms (`session_id`, `session_name` UNIQUE, `start_date`, `end_date`, `is_current`).
6. **`courses`**: Course catalog (`course_id`, `department_id`, `faculty_id`, `course_code` UNIQUE, `course_title`, `credit_hours`, `semester`, `description`, `status`).
7. **`enrollments`**: Course registrations (`enrollment_id`, `student_id`, `course_id`, `session_id`, `enrollment_date`, `status`, `UNIQUE(student_id, course_id, session_id)`).
8. **`attendance`**: Daily lecture tracking (`attendance_id`, `enrollment_id`, `attendance_date`, `status`, `remarks`, `marked_by`, `UNIQUE(enrollment_id, attendance_date)`).
9. **`results`**: Grade evaluation (`result_id`, `enrollment_id`, `exam_type`, `total_marks`, `obtained_marks`, `percentage`, `grade`, `gpa_point`, `remarks`, `is_published`, `UNIQUE(enrollment_id, exam_type)`).

---

## 4. Completed Project Modules

### Module 1: Student Management (FR-01)
- **Add Students** ([`admin/students/add.php`](file:///C:/Users/Sheheryar%20Gul/.gemini/antigravity/scratch/university-student-management/admin/students/add.php)): Comprehensive form with registration number, personal details, department selection, and automatic portal login account creation in a database transaction.
- **Directory & Live Search** ([`admin/students/index.php`](file:///C:/Users/Sheheryar%20Gul/.gemini/antigravity/scratch/university-student-management/admin/students/index.php)): Real-time client & server search across registration numbers, names, and emails, plus department filtering.
- **Edit Records** ([`admin/students/edit.php`](file:///C:/Users/Sheheryar%20Gul/.gemini/antigravity/scratch/university-student-management/admin/students/edit.php)): Edit personal details, department, contact info, status, and optional password reset.
- **Student Profile View** ([`admin/students/view.php`](file:///C:/Users/Sheheryar%20Gul/.gemini/antigravity/scratch/university-student-management/admin/students/view.php)): View student demographics, registered courses, attendance rates, and examination performance with print support.
- **Delete with Confirmation** ([`admin/students/delete.php`](file:///C:/Users/Sheheryar%20Gul/.gemini/antigravity/scratch/university-student-management/admin/students/delete.php)): Safe cascading deletion with user confirmation prompt.

### Module 2: Department Management (FR-02)
- **Add Department** ([`admin/departments/add.php`](file:///C:/Users/Sheheryar%20Gul/.gemini/antigravity/scratch/university-student-management/admin/departments/add.php)): Validates unique department codes (e.g. `CS`, `IT`, `SE`, `BBA`) and assigns Head of Department.
- **View Departments** ([`admin/departments/index.php`](file:///C:/Users/Sheheryar%20Gul/.gemini/antigravity/scratch/university-student-management/admin/departments/index.php)): Live counts of enrolled students, offered courses, and faculty instructors per department.
- **Edit Department** ([`admin/departments/edit.php`](file:///C:/Users/Sheheryar%20Gul/.gemini/antigravity/scratch/university-student-management/admin/departments/edit.php)): Update department name, code, contact information, and description.
- **Relational Safe Delete** ([`admin/departments/delete.php`](file:///C:/Users/Sheheryar%20Gul/.gemini/antigravity/scratch/university-student-management/admin/departments/delete.php)): Enforces relational safety — blocks deletion if students, courses, or faculty members are actively linked.

### Module 3: Course Management (FR-03)
- **Add Courses** ([`admin/courses/add.php`](file:///C:/Users/Sheheryar%20Gul/.gemini/antigravity/scratch/university-student-management/admin/courses/add.php)): Course code uniqueness validation, credit hours (1–6), semester allocation, and faculty instructor assignment.
- **Catalog & Search** ([`admin/courses/index.php`](file:///C:/Users/Sheheryar%20Gul/.gemini/antigravity/scratch/university-student-management/admin/courses/index.php)): Browse courses with credit hours, assigned instructors, and student counts.
- **Edit Courses** ([`admin/courses/edit.php`](file:///C:/Users/Sheheryar%20Gul/.gemini/antigravity/scratch/university-student-management/admin/courses/edit.php)): Update curriculum parameters and reassign instructors.
- **Safe Delete** ([`admin/courses/delete.php`](file:///C:/Users/Sheheryar%20Gul/.gemini/antigravity/scratch/university-student-management/admin/courses/delete.php)): Checks active enrollments and blocks deletion if students are enrolled.
- **Faculty Management Sub-module** ([`admin/faculty/`](file:///C:/Users/Sheheryar%20Gul/.gemini/antigravity/scratch/university-student-management/admin/faculty/)): Add, view, edit, and delete faculty members.

### Module 4: Course Enrollment Management (FR-04)
- **Enroll Students** ([`admin/enrollments/add.php`](file:///C:/Users/Sheheryar%20Gul/.gemini/antigravity/scratch/university-student-management/admin/enrollments/add.php)): Select student, course, and academic term with date and status tracking.
- **Duplicate Prevention**: Enforces `UNIQUE(student_id, course_id, session_id)` in MySQL and verifies on server side, warning if a student is already registered for that course and term.
- **Filter & Search** ([`admin/enrollments/index.php`](file:///C:/Users/Sheheryar%20Gul/.gemini/antigravity/scratch/university-student-management/admin/enrollments/index.php)): Filter by course, academic session, status, and search student names or reg numbers.
- **Status Updates & Dropping** ([`admin/enrollments/edit.php`](file:///C:/Users/Sheheryar%20Gul/.gemini/antigravity/scratch/university-student-management/admin/enrollments/edit.php), [`admin/enrollments/delete.php`](file:///C:/Users/Sheheryar%20Gul/.gemini/antigravity/scratch/university-student-management/admin/enrollments/delete.php)).

### Module 5: Attendance Management (FR-05)
- **Course & Date Selection** ([`faculty/attendance/mark.php`](file:///C:/Users/Sheheryar%20Gul/.gemini/antigravity/scratch/university-student-management/faculty/attendance/mark.php)): Faculty selects assigned course and lecture date; the class roster is generated dynamically.
- **Batch Marking & Shortcuts**: One-click "Mark All Present" or "Mark All Absent" shortcuts; supports Present, Absent, Late, and Excused with remarks.
- **Duplicate Attendance Prevention**: Implements MySQL `ON DUPLICATE KEY UPDATE` (`UNIQUE KEY (enrollment_id, attendance_date)`). If attendance was already recorded for that date, it updates the existing records rather than inserting duplicates.
- **Attendance Log & History** ([`faculty/attendance/index.php`](file:///C:/Users/Sheheryar%20Gul/.gemini/antigravity/scratch/university-student-management/faculty/attendance/index.php)): Review lecture history with attendance percentages.
- **Printable Attendance Sheet** ([`faculty/attendance/view.php`](file:///C:/Users/Sheheryar%20Gul/.gemini/antigravity/scratch/university-student-management/faculty/attendance/view.php)): Clean print-ready attendance register.

### Module 6: Results Management (FR-06)
- **Enter & Update Marks** ([`faculty/results/manage.php`](file:///C:/Users/Sheheryar%20Gul/.gemini/antigravity/scratch/university-student-management/faculty/results/manage.php)): Select course and exam type (Overall, Midterm, Final, Quiz, Assignment).
- **Automatic Live Grade Calculation**:
  - Live calculation in JavaScript as faculty types marks.
  - Server-side calculation in PHP: calculates percentage, letter grade (`A`, `A-`, `B+`, `B`, `C+`, `C`, `C-`, `D`, `F`), and GPA points (4.00, 3.70, etc.).
- **Official Class Award List** ([`faculty/results/view.php`](file:///C:/Users/Sheheryar%20Gul/.gemini/antigravity/scratch/university-student-management/faculty/results/view.php)): Complete class award sheet showing scores, class averages, pass rates, and grade distributions with print layout.
- **Student Grade Report** ([`student/results.php`](file:///C:/Users/Sheheryar%20Gul/.gemini/antigravity/scratch/university-student-management/student/results.php)): Students view their own published results and official semester transcript with Semester GPA (SGPA).
- **Security Isolation**: Students can only view published results linked to their own account.

---

## 5. Complete File Hierarchy

```
university-student-management/
│
├── index.php                         # Public portal landing page & 6 modules overview
├── login.php                         # Secure login portal with 1-click demo role fillers
├── logout.php                        # Safe session termination
├── usms_database.sql                 # Complete MySQL 3NF database schema & seed data
├── README.md                         # Project documentation & setup manual
│
├── config/
│   └── database.php                  # PDO database connection & friendly setup guide
│
├── assets/
│   ├── css/
│   │   └── style.css                 # Master university CSS (Flexbox & CSS Grid)
│   ├── js/
│   │   └── main.js                   # Client-side validation, live search & grade calc
│   └── images/
│
├── includes/
│   ├── header.php                    # Document head, fonts, Font Awesome icons
│   ├── sidebar.php                   # Dynamic role-aware sidebar navigation
│   ├── navbar.php                    # Top bar with breadcrumbs & active term pill
│   ├── footer.php                    # Application footer & scripts
│   ├── auth.php                      # RBAC authorization guards & session logic
│   └── functions.php                 # Core utilities, grade formula, XSS & CSRF helpers
│
├── admin/
│   ├── dashboard.php                 # Live admin metrics & recent activity
│   ├── students/                     # Module 1: Student CRUD & Search
│   │   ├── index.php
│   │   ├── add.php
│   │   ├── edit.php
│   │   ├── view.php
│   │   └── delete.php
│   ├── departments/                  # Module 2: Department Management & Safe Delete
│   │   ├── index.php
│   │   ├── add.php
│   │   ├── edit.php
│   │   └── delete.php
│   ├── courses/                      # Module 3: Course Management
│   │   ├── index.php
│   │   ├── add.php
│   │   ├── edit.php
│   │   └── delete.php
│   ├── enrollments/                  # Module 4: Course Enrollment Management
│   │   ├── index.php
│   │   ├── add.php
│   │   ├── edit.php
│   │   └── delete.php
│   └── faculty/                      # Faculty Roster Management
│       ├── index.php
│       ├── add.php
│       ├── edit.php
│       └── delete.php
│
├── faculty/
│   ├── dashboard.php                 # Faculty metrics, courses & attendance logs
│   ├── courses.php                   # Assigned courses overview
│   ├── attendance/                   # Module 5: Attendance Management
│   │   ├── index.php
│   │   ├── mark.php
│   │   └── view.php
│   └── results/                      # Module 6: Results Management & Grading
│       ├── index.php
│       ├── manage.php
│       └── view.php
│
└── student/
    ├── dashboard.php                 # Student personal dashboard
    ├── profile.php                   # Demographic data & contact update
    ├── courses.php                   # Enrolled courses list
    ├── attendance.php                # Attendance rates & exam eligibility
    └── results.php                   # Official published academic results
```

---

## 6. How to Run the Project Locally

### Option A: Running with XAMPP (Recommended)

1. **Start Apache and MySQL:**
   - Launch the **XAMPP Control Panel** and click **Start** next to **Apache** and **MySQL**.
2. **Deploy Files:**
   - Copy or move the `university-student-management` folder into your XAMPP web root (`htdocs`):
     ```
     C:\xampp\htdocs\university-student-management
     ```
3. **Import Database:**
   - Open your web browser and go to `http://localhost/phpmyadmin`.
   - Click the **Import** tab at the top.
   - Choose `usms_database.sql` from the project root.
   - Click **Go** / **Import**. The database `university_student_management` with all 9 tables and demo records will be created.
4. **Access the Application:**
   - Open your browser to:
     ```
     http://localhost/university-student-management/
     ```
   - Log in using `admin`, `faculty`, or `student` with password `Password@123` (or click any of the 1-click demo role selectors on the login page).

---

### Option B: Running with PHP Built-in Server

1. Import `usms_database.sql` into MySQL via phpMyAdmin (`http://localhost/phpmyadmin`) or MySQL CLI.
2. Open PowerShell or Command Prompt:
   ```powershell
   cd "C:\Users\Sheheryar Gul\.gemini\antigravity\scratch\university-student-management"
   php -S localhost:8000
   ```
3. Open your browser and navigate to:
   ```
   http://localhost:8000/
   ```
