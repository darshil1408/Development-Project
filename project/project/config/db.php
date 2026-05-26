<?php
/**
 * EduCanvas Secure Database Connection
 * Configured for standard local development environments (XAMPP, WAMP, Laragon)
 */


define('DB_HOST', 'localhost');
define('DB_NAME', 'educanvas');
define('DB_USER', 'root');
// Adjust if your MySQL password is set (blank for default XAMPP)
define('DB_PASS', '');
define('DB_PORT', '3307'); // XAMPP MySQL port

try {
    // Construct DSN (Data Source Name) with port
    $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";

    
    // Establish connection with security options
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Throw exceptions on SQL errors
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Fetch associative arrays by default
        PDO::ATTR_EMULATE_PREPARES   => false,                  // Disable emulation to use native prepared statements
    ];
    
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    
} catch (PDOException $e) {
    // If the database connection fails, output a clean, modern diagnostic page
    header('Content-Type: text/html; charset=utf-8');
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Database Connection Error - EduCanvas</title>
        <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600&family=Inter:wght@400;500&display=swap" rel="stylesheet">
        <style>
            :root {
                --bg-gradient: linear-gradient(135deg, #0a0f1d 0%, #161f38 100%);
                --card-bg: rgba(255, 255, 255, 0.03);
                --card-border: rgba(255, 255, 255, 0.08);
                --text-primary: #ffffff;
                --text-secondary: #8e9bb4;
                --accent-error: #ef4444;
            }
            body {
                margin: 0;
                padding: 0;
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                background: var(--bg-gradient);
                font-family: 'Inter', sans-serif;
                color: var(--text-primary);
                overflow: hidden;
            }
            .error-card {
                background: var(--card-bg);
                border: 1px solid var(--card-border);
                backdrop-filter: blur(20px);
                border-radius: 20px;
                padding: 40px;
                max-width: 550px;
                width: 90%;
                text-align: center;
                box-shadow: 0 20px 50px rgba(0, 0, 0, 0.3);
                animation: fadeInUp 0.6s cubic-bezier(0.16, 1, 0.3, 1);
            }
            h1 {
                font-family: 'Outfit', sans-serif;
                font-size: 2.2rem;
                margin-top: 0;
                margin-bottom: 15px;
                background: linear-gradient(135deg, #ff6b6b 0%, #ff8e8e 100%);
                -webkit-background-clip: text;
                -webkit-text-fill-color: transparent;
            }
            p {
                color: var(--text-secondary);
                font-size: 1rem;
                line-height: 1.6;
                margin-bottom: 25px;
            }
            .error-details {
                background: rgba(239, 68, 68, 0.1);
                border: 1px solid rgba(239, 68, 68, 0.2);
                color: #f87171;
                font-family: 'Courier New', Courier, monospace;
                padding: 15px;
                border-radius: 10px;
                font-size: 0.9rem;
                text-align: left;
                word-break: break-all;
                margin-bottom: 30px;
            }
            .action-btn {
                background: rgba(255, 255, 255, 0.08);
                color: var(--text-primary);
                border: 1px solid rgba(255, 255, 255, 0.15);
                padding: 12px 30px;
                font-size: 0.95rem;
                font-weight: 500;
                border-radius: 10px;
                cursor: pointer;
                transition: all 0.3s ease;
                text-decoration: none;
                display: inline-block;
            }
            .action-btn:hover {
                background: var(--text-primary);
                color: #0a0f1d;
                box-shadow: 0 0 15px rgba(255, 255, 255, 0.2);
                transform: translateY(-2px);
            }
            @keyframes fadeInUp {
                from { opacity: 0; transform: translateY(30px); }
                to { opacity: 1; transform: translateY(0); }
            }
        </style>
    </head>
    <body>
        <div class="error-card">
            <h1>Database Off-Line</h1>
            <p>EduCanvas could not establish a connection to the database. This occurs if your database server (e.g., MySQL in XAMPP/WAMP) isn't running, or if credentials are incorrect.</p>
            
            <div class="error-details">
                <strong>PDO Error Code:</strong> [<?= htmlspecialchars($e->getCode()) ?>]<br>
                <strong>System Message:</strong> <?= htmlspecialchars($e->getMessage()) ?>
            </div>
            
            <button class="action-btn" onclick="window.location.reload();">Retry Connection</button>
        </div>
    </body>
    </html>
    <?php
    exit();
}
