<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$pdo = getDb();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $stmt = $pdo->prepare('
        SELECT a.id, a.applicant_name, a.applicant_email, a.cv_filename, a.status, a.created_at,
               i.title AS internship_title, i.company
        FROM applications a
        INNER JOIN internships i ON i.id = a.internship_id
        WHERE a.student_id = :student_id
        ORDER BY a.id DESC
    ');
    $stmt->execute([':student_id' => currentUserId()]);
    $rows = $stmt->fetchAll();

    $safeRows = array_map(static function (array $r): array {
        return [
            'id' => (int) $r['id'],
            'applicant_name' => encodeHtml($r['applicant_name']),
            'applicant_email' => encodeHtml($r['applicant_email']),
            'cv_filename' => encodeHtml($r['cv_filename']),
            'status' => encodeHtml($r['status']),
            'internship_title' => encodeHtml($r['internship_title']),
            'company' => encodeHtml($r['company']),
            'created_at' => encodeHtml($r['created_at']),
        ];
    }, $rows);

    jsonResponse(200, ['applications' => $safeRows]);
}

if ($method === 'POST') {
    $input = readJsonInput();
    verifyCsrf($input);

    $name = trim((string) ($input['applicant_name'] ?? ''));
    $email = trim((string) ($input['applicant_email'] ?? ''));
    $internshipId = filter_var($input['internship_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $cvFilename = basename(trim((string) ($input['cv_filename'] ?? '')));

    $errors = [];
    if ($name === '' || mb_strlen($name) > 100) {
        $errors['applicant_name'] = 'Full name is required (max 100 chars).';
    }
    if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $errors['applicant_email'] = 'A valid email address is required.';
    }
    if ($internshipId === false) {
        $errors['internship_id'] = 'Please select a valid internship.';
    }
    if ($cvFilename === '' || !preg_match('/\.(pdf|doc|docx)$/i', $cvFilename)) {
        $errors['cv_filename'] = 'CV filename must end in .pdf, .doc, or .docx.';
    }

    if ($errors !== []) {
        jsonResponse(422, ['error' => 'Application validation failed.', 'fields' => $errors]);
    }

    $checkStmt = $pdo->prepare('SELECT id, title, company FROM internships WHERE id = :id');
    $checkStmt->execute([':id' => (int) $internshipId]);
    $internship = $checkStmt->fetch();
    if (!$internship) {
        jsonResponse(404, ['error' => 'Selected internship does not exist.']);
    }

    $insertStmt = $pdo->prepare('
        INSERT INTO applications (student_id, internship_id, applicant_name, applicant_email, cv_filename, status)
        VALUES (:student_id, :internship_id, :applicant_name, :applicant_email, :cv_filename, :status)
    ');
    $insertStmt->execute([
        ':student_id' => currentUserId(),
        ':internship_id' => (int) $internshipId,
        ':applicant_name' => $name,
        ':applicant_email' => $email,
        ':cv_filename' => $cvFilename,
        ':status' => 'Submitted',
    ]);

    jsonResponse(201, [
        'message' => 'Application submitted for ' . encodeHtml($internship['title']) . ' at ' . encodeHtml($internship['company']) . '.',
        'id' => (int) $pdo->lastInsertId(),
    ]);
}

jsonResponse(405, ['error' => 'Method not allowed.']);