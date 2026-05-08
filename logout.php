<?php
/**
 * File: logout.php
 * Purpose: ออกจากระบบและ redirect ไป login
 */
require_once __DIR__ . '/config/config.php';

logout();
flash_set('info', 'ออกจากระบบเรียบร้อย');
redirect('login.php');
