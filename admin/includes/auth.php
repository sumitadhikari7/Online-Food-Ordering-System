<?php
/* Include at the very top of every admin page except login.php. Sends visitors who are not logged in to the login page. */
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../dbconnect.php';

if (empty($_SESSION['username'])) {
    redirect('login.php');
}
