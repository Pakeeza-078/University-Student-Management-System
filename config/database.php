<?php
/**
 * University Student Management System (USMS)
 * Database Connection via PDO
 */

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'university_student_management');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Get the singleton PDO Database Connection
 * @return PDO
 */
function getDB() {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Check if the database itself doesn't exist yet
            if ($e->getCode() == 1049) {
                die(renderDatabaseSetupError("The database <code>" . htmlspecialchars(DB_NAME) . "</code> does not exist yet. Please import <code>usms_database.sql</code> via phpMyAdmin or MySQL CLI."));
            }
            // General connection error (e.g. MySQL server not running)
            die(renderDatabaseSetupError("Could not connect to MySQL server at <code>" . htmlspecialchars(DB_HOST) . "</code>.<br><br><strong>Error Details:</strong> " . htmlspecialchars($e->getMessage()) . "<br><br><em>Check if MySQL is started in XAMPP Control Panel.</em>"));
        }
    }

    return $pdo;
}

/**
 * Friendly HTML error page if database connection fails
 */
function renderDatabaseSetupError($details) {
    return '
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Database Setup Required - USMS</title>
        <style>
            body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; background: #0f172a; color: #f8fafc; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; padding: 20px; }
            .card { background: #1e293b; border: 1px solid #334155; border-radius: 12px; max-width: 650px; width: 100%; padding: 32px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.4); }
            h1 { color: #f43f5e; margin-top: 0; font-size: 1.5rem; display: flex; align-items: center; gap: 10px; }
            p { color: #94a3b8; line-height: 1.6; }
            .box { background: #090d16; border-left: 4px solid #f43f5e; padding: 16px; border-radius: 6px; margin: 20px 0; font-size: 0.95rem; color: #cbd5e1; }
            code { background: #334155; color: #38bdf8; padding: 2px 6px; border-radius: 4px; font-family: Consolas, monospace; }
            ol { color: #cbd5e1; line-height: 1.8; }
            .btn { display: inline-block; background: #2563eb; color: #ffffff; text-decoration: none; padding: 10px 20px; border-radius: 6px; font-weight: 500; margin-top: 15px; }
            .btn:hover { background: #1d4ed8; }
        </style>
    </head>
    <body>
        <div class="card">
            <h1>Database Configuration Notice</h1>
            <p>The University Student Management System requires an active MySQL connection.</p>
            <div class="box">' . $details . '</div>
            <h3>Quick Setup Steps:</h3>
            <ol>
                <li>Open <strong>XAMPP Control Panel</strong> and click <strong>Start</strong> next to MySQL & Apache.</li>
                <li>Navigate to <a href="http://localhost/phpmyadmin" target="_blank" style="color: #38bdf8;">http://localhost/phpmyadmin</a>.</li>
                <li>Import <code>usms_database.sql</code> from your project root.</li>
                <li>Refresh this page.</li>
            </ol>
            <a href="javascript:location.reload();" class="btn">Retry Connection</a>
        </div>
    </body>
    </html>';
}
