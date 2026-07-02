<?php
require 'includes/fungsi.php';
require 'includes/auth.php';
redirect(!empty($_SESSION['user_id']) ? 'dashboard.php' : 'login.php');
