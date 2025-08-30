<?php
session_start();
require_once 'includes/db_connect.php';
require_once 'includes/auth.php';

// Logout the user
logout_user();

// Redirect to home page
redirect('index.php');
?> 