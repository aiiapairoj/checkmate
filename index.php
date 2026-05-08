<?php
/**
 * File: index.php
 * Purpose: Entry point — redirect ไปที่ login หรือ dashboard
 */
require_once __DIR__ . '/config/config.php';

if (is_logged_in()) {
    redirect('dashboard.php');
} else {
    redirect('login.php');
}
