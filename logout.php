<?php
require 'functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Csak POST kérés engedélyezett.');
}
checkToken();
$_SESSION = [];
session_destroy();
go('index.php');
