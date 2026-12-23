<?php
require 'session_config.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}