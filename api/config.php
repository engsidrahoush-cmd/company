<?php
/**
 * Cortexa Electronics — Database & runtime configuration
 *
 * Edit the four DB_* constants below to match the database you create
 * in Hostinger's hPanel (MySQL Databases section).
 *
 * Tip: open install.php in your browser once after editing these values
 * — it will create the tables and seed the default admin automatically.
 */

declare(strict_types=1);

return [
    // ----- MySQL connection (Hostinger hPanel) -----
    'db_host'    => '127.0.0.1',                                       // usually "localhost" on Hostinger
    'db_name'    => 'cortexa_test',                                    // e.g. u123456_cortexa
    'db_user'    => 'cortexa_user',                                    // e.g. u123456_admin
    'db_pass'    => 'testpass123',                                     // your MySQL password
    'db_charset' => 'utf8mb4',

    // ----- App settings -----
    'session_name'     => 'CORTEXA_SESS',
    'session_lifetime' => 60 * 60 * 8,                                 // 8 hours
    'app_timezone'     => 'Asia/Damascus',                             // change to your timezone
    'debug'            => true,                                       // set true while testing
];
