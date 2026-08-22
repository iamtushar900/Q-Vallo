<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="attendee_import_template.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['full_name', 'email', 'phone', 'category']);
fputcsv($out, ['Ananya Roy', 'ananya@mail.com', '9876500001', 'VIP']);
fputcsv($out, ['Rahul Sen', '', '9876500002', 'General']);
fclose($out);
exit;
