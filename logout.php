<?php
require 'functions.php';

$_SESSION = [];
session_regenerate_id(true);
flash_set('info', 'You have been logged out.');
header('Location: login.php');
exit;