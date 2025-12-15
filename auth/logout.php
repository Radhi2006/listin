<?php
require_once __DIR__ . "/../config/bootstrap.php";
session_destroy();
session_start();
set_flash('success', 'Berhasil logout.');
redirect("login.php");
