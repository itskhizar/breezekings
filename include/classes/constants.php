<?php

// 1. Check for private local/server configuration file (never committed to git)
if (file_exists(__DIR__ . '/config.local.php')) {
    require_once(__DIR__ . '/config.local.php');
}

// 2. Dynamic Fallback if not configured via config.local.php
if (!defined('DB_SERVER')) {
    $is_local = (
        php_sapi_name() === 'cli' && (DIRECTORY_SEPARATOR === '\\' || !file_exists('/home/huntcqrp'))
    ) || (
        isset($_SERVER['HTTP_HOST']) && (
            strpos($_SERVER['HTTP_HOST'], 'localhost') !== false || 
            strpos($_SERVER['HTTP_HOST'], '127.0.0.1') !== false
        )
    );

    if ($is_local) {
        define("DB_SERVER", getenv('DB_SERVER') ?: "localhost");
        define("DB_USER", getenv('DB_USER') ?: "root");
        define("DB_PASS", getenv('DB_PASS') !== false ? getenv('DB_PASS') : "");
        define("DB_NAME", getenv('DB_NAME') ?: "blogging");
    } else {
        define("DB_SERVER", getenv('DB_SERVER') ?: "localhost");
        define("DB_USER", getenv('DB_USER') ?: "huntcqrp_breezekings");
        define("DB_PASS", getenv('DB_PASS') ?: "breezekings0920");
        define("DB_NAME", getenv('DB_NAME') ?: "huntcqrp_breezekings");
    }
}

/**
 * Database Table Constants - these constants
 * hold the names of all the database tables used
 * in the script.
 */
define("TBL_USERS", "users");
define("TBL_ACTIVE_USERS", "active_users");
define("TBL_ACTIVE_GUESTS", "active_guests");
define("TBL_BANNED_USERS", "banned_users");


define("ADMIN_NAME", "admin");    //1. admin conrol all
define("GUEST_NAME", "Guest");
define("ADMIN_LEVEL", 9);        // 2. admin level .. control the master
define("MASTER_LEVEL", 8);       // 3. master level .. master control the agent
define("AGENT_LEVEL", 1);       // 4. agent level .. agent control the member
define("AGENT_MEMBER_LEVEL", 2); // 5. agent member level .. member control his/her own account
define("GUEST_LEVEL", 0);        // 6. guest level .. guest only control himself


define("TRACK_VISITORS", false);


define("USER_TIMEOUT", 10);
define("GUEST_TIMEOUT", 5);


define("COOKIE_EXPIRE", 60 * 60 * 24);  //now for 1 day
define("COOKIE_PATH", "/");  //Avaible in whole domain


// Site identity
if (!defined('SITE_NAME'))   define('SITE_NAME',   'Breezekings');
if (!defined('ADMIN_EMAIL')) define('ADMIN_EMAIL', 'azamwaseem44@gmail.com');

// SMTP mailer settings (override via config.local.php on the server)
if (!defined('SMTP_HOST')) define('SMTP_HOST', 'smtp.gmail.com');
if (!defined('SMTP_PORT')) define('SMTP_PORT', 587);
if (!defined('SMTP_USER')) define('SMTP_USER', 'azamwaseem44@gmail.com');
if (!defined('SMTP_PASS')) define('SMTP_PASS', '');      // Set in config.local.php
if (!defined('SMTP_FROM')) define('SMTP_FROM', 'azamwaseem44@gmail.com');

define("EMAIL_FROM_NAME", "Breezekings");
define("EMAIL_FROM_ADDR", "azamwaseem44@gmail.com");
define("EMAIL_WELCOME", false);


define("ALL_LOWERCASE", false);
?>