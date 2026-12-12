<?php
// Database configuration for XAMPP default environment
define('DB_HOST', 'localhost');
define('DB_NAME', 'ai_foundry');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

function getDBConnection(): PDO {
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
            die("<div style='font-family: system-ui, sans-serif; max-width: 600px; margin: 4rem auto; padding: 2rem; border: 1px solid #f87171; background: #fef2f2; border-radius: 8px; color: #991b1b;'>
                <h2 style='margin-top:0;'>Database Connection Error</h2>
                <p>Could not connect to the <strong>ai_foundry</strong> database.</p>
                <ol style='line-height:1.6;'>
                    <li>Ensure <strong>Apache</strong> and <strong>MySQL</strong> are running in XAMPP.</li>
                    <li>Open <a href='http://localhost/phpmyadmin' target='_blank'>phpMyAdmin</a> and import <code>database.sql</code>.</li>
                    <li>Verify credentials in <code>includes/db.php</code> (default XAMPP user is <code>root</code> with an empty password).</li>
                </ol>
                <p style='font-size: 0.85rem; color: #7f1d1d;'>Technical details: " . htmlspecialchars($e->getMessage()) . "</p>
            </div>");
        }
    }
    return $pdo;
}

function e(?string $str): string {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

function getStatusBadgeClass(string $status): string {
    return match ($status) {
        'Pending Review' => 'badge-pending',
        'In Discovery'   => 'badge-discovery',
        'In Development' => 'badge-development',
        'Deployed'       => 'badge-deployed',
        'Declined'       => 'badge-declined',
        default          => 'badge-pending',
    };
}

function getPriorityBadgeClass(string $priority): string {
    return match ($priority) {
        'Critical' => 'prio-critical',
        'High'     => 'prio-high',
        'Medium'   => 'prio-medium',
        'Low'      => 'prio-low',
        default    => 'prio-medium',
    };
}
