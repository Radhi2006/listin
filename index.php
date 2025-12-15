<?php
require_once __DIR__ . "/config/bootstrap.php";

if (is_logged_in()) {
    header("Location: dashboard/index.php");
} else {
    header("Location: auth/login.php");
}
exit;

