<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

$roleKey = strtolower(str_replace([' ', '-', '_'], '', (string) ($_SESSION['user_type'] ?? '')));
$destination = [
    'student' => 'student-assessment.php',
    'member' => 'student-assessment.php',
    'guidancecounsellor' => 'counselor-assessments.php',
    'guidancecounselor' => 'counselor-assessments.php',
    'teacher' => 'teacher-homepage.php',
    'manager' => 'manager-homepage.php',
    'admin' => 'manager-homepage.php'
][$roleKey] ?? '../index.php';

header("Location: " . $destination);
exit();
