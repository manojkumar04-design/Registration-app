<?php
header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set('Asia/Kolkata');

function respond(int $status, array $body): void {
    http_response_code($status);
    echo json_encode($body, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

// Returns a trimmed string; arrays or missing values become ''
function input(string $key): string {
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['message' => 'Method not allowed']);
}

// field => [label, required, max length]
$fields = [
    'first_name'    => ['First Name', true, 50],
    'last_name'     => ['Last Name', true, 50],
    'email'         => ['Email', true, 100],
    'phone'         => ['Mobile', true, 10],
    'dob'           => ['Date of Birth', true, 10],
    'gender'        => ['Gender', true, 10],
    'address'       => ['Address', true, 250],
    'city'          => ['City', true, 50],
    'state'         => ['State', true, 50],
    'pincode'       => ['PIN Code', true, 6],
    'course'        => ['Course / Position', true, 50],
    'qualification' => ['Qualification', true, 50],
    'comments'      => ['Comments', false, 500],
];

$errors = [];
$values = [];

foreach ($fields as $key => [$label, $required, $max]) {
    $values[$key] = str_replace("\r\n", "\n", input($key));
    // Count characters, not bytes (works without mbstring)
    $length = preg_match_all('/./su', $values[$key]);
    if ($required && $values[$key] === '') {
        $errors[$key] = 'This field is required.';
    } elseif ($length > $max) {
        $errors[$key] = "Maximum $max characters.";
    }
}

$check = function (string $key, bool $valid, string $message) use (&$errors, $values) {
    if ($values[$key] !== '' && !$valid) {
        $errors[$key] = $message;
    }
};

$dob = DateTime::createFromFormat('!Y-m-d', $values['dob']);

$check('email', (bool) filter_var($values['email'], FILTER_VALIDATE_EMAIL), 'Enter a valid email.');
$check('phone', (bool) preg_match('/^[6-9]\d{9}$/', $values['phone']), 'Enter a valid 10-digit mobile number.');
$check('pincode', (bool) preg_match('/^[1-9]\d{5}$/', $values['pincode']), 'Enter a valid 6-digit PIN code.');
$check('dob', $dob && $dob->format('Y-m-d') === $values['dob'] && $dob < new DateTime('today'), 'Enter a valid past date.');
$check('gender', in_array($values['gender'], ['Male', 'Female', 'Other'], true), 'Invalid selection.');
$check('course', in_array($values['course'], ['Web Development', 'Data Science', 'Cloud Computing', 'UI/UX Design'], true), 'Invalid selection.');
$check('qualification', in_array($values['qualification'], ['PUC / 12th', 'Diploma', "Bachelor's", "Master's"], true), 'Invalid selection.');

if (input('agree') !== '1') {
    $errors['agree'] = 'You must confirm before submitting.';
}

if ($errors) {
    respond(422, ['errors' => $errors]);
}

$skills = $_POST['skills'] ?? [];
$skills = is_array($skills)
    ? array_intersect(['HTML/CSS', 'JavaScript', 'PHP', 'SQL'], $skills)
    : [];

$data = [];
foreach ($fields as $key => [$label]) {
    $data[$label] = $values[$key] !== '' ? $values[$key] : '-';
}
$data['Date of Birth'] = $dob->format('d M Y');
$data['Skills'] = $skills ? implode(', ', $skills) : '-';

respond(200, [
    'reference'    => 'APP-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3))),
    'submitted_at' => date('d M Y, h:i A'),
    'data'         => $data,
]);
