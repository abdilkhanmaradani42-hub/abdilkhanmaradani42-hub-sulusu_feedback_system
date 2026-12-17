# SuluSU Voice
## Web-Based Feedback and Complaint Management System for Students and Faculty of Sulu State University

SuluSU Voice is a web-based platform designed to provide students and faculty of Sulu State University with a convenient way to submit complaints, feedback, and inquiries. Users can monitor the progress of their concerns and communicate with authorized university personnel. Administrators can manage submissions, announcements, categories, departments, users, and reports through an administrative dashboard.

## Key Features

### Student and Faculty
- User registration, login, and account management
- Submit complaints and attach supporting files
- View complaint details and monitor status updates
- Reply to complaint conversations when permitted
- Submit feedback and inquiries
- View announcements and notifications
- Manage profile information and password

### Administrator
- Administrative dashboard
- Manage complaints, feedback, and inquiries
- Update complaint status and priority, and respond to users
- Manage categories and departments
- Manage user and administrator accounts
- Publish and manage announcements
- View reports, analytics, and export data
- Manage notifications and system settings

> Available features depend on the modules and configuration included in this project.

## Technologies Used

- **Frontend:** HTML5, CSS3, JavaScript
- **Backend:** PHP
- **Database:** MySQL / MariaDB
- **Database access:** PHP Data Objects (PDO)
- **Local development environment:** XAMPP
- **Web server:** Apache

## Requirements

- XAMPP (Apache and MySQL)
- PHP 7.4 or newer (PHP 8.1 recommended)
- MySQL 5.7+ or MariaDB 10.4+
- PHP extensions: `pdo_mysql`, `fileinfo`, `zip`, `mbstring`, and `openssl`
- A modern web browser

## Installation Using XAMPP

1. Install and open **XAMPP**.
2. Start **Apache** and **MySQL**.
3. Extract the project folder into XAMPP's `htdocs` directory. For example:

   ```text
   C:\xampp\htdocs\admin
   ```

4. Open phpMyAdmin:

   ```text
   http://localhost/phpmyadmin
   ```

5. Create a MySQL database named:

   ```text
   sulusu_feedback_system
   ```

6. Import the project's database SQL file into that database. If the main database export is supplied separately, import that export first, then apply any required SQL update scripts found in the `database/` folder.
7. Open `config/database.php` and update the database settings to match your local environment:

   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'sulusu_feedback_system');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```

   The values above are the usual default XAMPP settings. Change them if your MySQL setup uses different credentials.

8. Visit the project in your browser. If the extracted folder is named `admin`, open:

   ```text
   http://localhost/admin/
   ```

## Database Notes

The database name configured in `config/database.php` is `sulusu_feedback_system`. The `database/` directory contains SQL update and test-data scripts. Import the complete database schema before running the application. Do not assume that an update script is a complete database backup.

## Project Structure

```text
admin/
├── admin/          # Administrative pages and management modules
├── assets/         # CSS, JavaScript, and image assets
├── config/         # Database connection and security configuration
├── database/       # SQL update and test-data scripts
├── includes/       # Shared PHP files, authentication, and helpers
├── tools/          # Maintenance and backup utilities
├── uploads/        # User-uploaded files
├── user/           # Student and faculty pages
├── index.php       # Public homepage
├── login.php       # Login page
├── register.php    # Registration page
├── logout.php      # Logout handler
└── README.md       # Project documentation
```

## Security Reminders

- Use HTTPS when deploying to a public hosting provider.
- Change default or sample administrator credentials before production use.
- Never publish database passwords, private keys, or other secrets to GitHub.
- Review `config/database.php` before uploading the project.
- Restrict access to diagnostic, backup, and test utilities.
- Keep PHP, MySQL, and project dependencies updated.
- Back up the database and uploaded files regularly.

## Deployment

For hosting deployment, review the included `DEPLOYMENT.md` and `SECURITY.md` files. Update the database connection settings using the credentials supplied by your hosting provider. Make sure the database has been imported and the application URL and HTTPS configuration are correct.

## GitHub Upload

1. Create a new repository on GitHub.
2. Extract this ZIP file on your computer.
3. Review the files and remove any credentials, private uploads, test accounts, or temporary files that should not be public.
4. Add the project files and this `README.md` to the repository.
5. Commit and push the files to GitHub.

Do not upload real user records, production database backups, passwords, or private uploaded documents to a public repository. Use a private repository if the source code must not be publicly accessible.

## Project Information

- **Project Name:** SuluSU Voice
- **Project Type:** Web-Based Feedback and Complaint Management System
- **Intended Users:** Students, faculty, and authorized administrators
- **Institution:** Sulu State University

---

*README documentation for the SuluSU Voice project.*
