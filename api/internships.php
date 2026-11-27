<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$pdo = getDb();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function validateInternshipPayload(array $data): array
{
    $errors = [];

    $title = trim((string) ($data['title'] ?? ''));
    $company = trim((string) ($data['company'] ?? ''));
    $type = trim((string) ($data['type'] ?? ''));
    $minSemesterRaw = $data['min_semester'] ?? null;
    $requiredSkill = trim((string) ($data['required_skill'] ?? ''));
    $duration = trim((string) ($data['duration'] ?? ''));

    if ($title === '' || mb_strlen($title) > 120) {
        $errors['title'] = 'Title is required and must be 120 characters or fewer.';
    }
    if ($company === '' || mb_strlen($company) > 120) {
        $errors['company'] = 'Company name is required and must be 120 characters or fewer.';
    }
    if (!in_array($type, ['Paid', 'Unpaid'], true)) {
        $errors['type'] = 'Type must be either Paid or Unpaid.';
    }

    $minSemester = filter_var($minSemesterRaw, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 8],
    ]);
    if ($minSemester === false) {
        $errors['min_semester'] = 'Minimum semester must be an integer between 1 and 8.';
    }

    if ($requiredSkill === '' || mb_strlen($requiredSkill) > 80) {
        $errors['required_skill'] = 'Required skill is required and must be 80 characters or fewer.';
    }
    if ($duration === '' || mb_strlen($duration) > 60) {
        $errors['duration'] = 'Duration is required and must be 60 characters or fewer.';
    }

    if ($errors !== []) {
        jsonResponse(422, ['error' => 'Validation failed.', 'fields' => $errors]);
    }

    return [
        'title' => $title,
        'company' => $company,
        'type' => $type,
        'min_semester' => (int) $minSemester,
        'required_skill' => $requiredSkill,
        'duration' => $duration,
    ];
}

if ($method === 'GET') {
    $search = trim((string) ($_GET['q'] ?? ''));
    $type = trim((string) ($_GET['type'] ?? 'all'));

    $sql = 'SELECT id, owner_id, title, company, type, min_semester, required_skill, duration, created_at FROM internships WHERE 1=1';
    $params = [];

    if ($search !== '') {
        $sql .= ' AND (title LIKE :q OR company LIKE :q OR required_skill LIKE :q)';
        $params[':q'] = '%' . $search . '%';
    }
    if (in_array($type, ['Paid', 'Unpaid'], true)) {
        $sql .= ' AND type = :type';
        $params[':type'] = $type;
    }

    $sql .= ' ORDER BY id DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $items = $stmt->fetchAll();

    // Encode user-controlled fields safely for HTML rendering on the client
    $safeItems = array_map(static function (array $row): array {
        return [
            'id' => (int) $row['id'],
            'owner_id' => (int) $row['owner_id'],
            'title' => encodeHtml($row['title']),
            'company' => encodeHtml($row['company']),
            'type' => encodeHtml($row['type']),
            'min_semester' => (int) $row['min_semester'],
            'required_skill' => encodeHtml($row['required_skill']),
            'duration' => encodeHtml($row['duration']),
            'is_owner' => ((int) $row['owner_id']) === currentUserId(),
        ];
    }, $items);

    jsonResponse(200, [
        'items' => $safeItems,
        'current_user_id' => currentUserId(),
    ]);
}

if ($method === 'POST') {
    $input = readJsonInput();
    verifyCsrf($input);
    $clean = validateInternshipPayload($input);

    $stmt = $pdo->prepare('
        INSERT INTO internships (owner_id, title, company, type, min_semester, required_skill, duration)
        VALUES (:owner_id, :title, :company, :type, :min_semester, :required_skill, :duration)
    ');
    $stmt->execute([
        ':owner_id' => currentUserId(),
        ':title' => $clean['title'],
        ':company' => $clean['company'],
        ':type' => $clean['type'],
        ':min_semester' => $clean['min_semester'],
        ':required_skill' => $clean['required_skill'],
        ':duration' => $clean['duration'],
    ]);

    $newId = (int) $pdo->lastInsertId();
    jsonResponse(201, [
        'message' => 'Internship listing created.',
        'id' => $newId,
    ]);
}

if ($method === 'PUT' || $method === 'PATCH') {
    $input = readJsonInput();
    verifyCsrf($input);

    $id = filter_var($input['id'] ?? $_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        jsonResponse(400, ['error' => 'Valid internship ID is required for update.']);
    }

    $findStmt = $pdo->prepare('SELECT owner_id FROM internships WHERE id = :id');
    $findStmt->execute([':id' => (int) $id]);
    $existing = $findStmt->fetch();
    if (!$existing) {
        jsonResponse(404, ['error' => 'Internship not found.']);
    }

    assertOwner((int) $existing['owner_id']);
    $clean = validateInternshipPayload($input);

    $updateStmt = $pdo->prepare('
        UPDATE internships
        SET title = :title,
            company = :company,
            type = :type,
            min_semester = :min_semester,
            required_skill = :required_skill,
            duration = :duration
        WHERE id = :id
    ');
    $updateStmt->execute([
        ':id' => (int) $id,
        ':title' => $clean['title'],
        ':company' => $clean['company'],
        ':type' => $clean['type'],
        ':min_semester' => $clean['min_semester'],
        ':required_skill' => $clean['required_skill'],
        ':duration' => $clean['duration'],
    ]);

    jsonResponse(200, ['message' => 'Internship updated successfully.']);
}

if ($method === 'DELETE') {
    $input = readJsonInput();
    verifyCsrf($input);

    $id = filter_var($input['id'] ?? $_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        jsonResponse(400, ['error' => 'Valid internship ID is required for deletion.']);
    }

    $findStmt = $pdo->prepare('SELECT owner_id FROM internships WHERE id = :id');
    $findStmt->execute([':id' => (int) $id]);
    $existing = $findStmt->fetch();
    if (!$existing) {
        jsonResponse(404, ['error' => 'Internship not found.']);
    }

    assertOwner((int) $existing['owner_id']);

    $delStmt = $pdo->prepare('DELETE FROM internships WHERE id = :id');
    $delStmt->execute([':id' => (int) $id]);

    jsonResponse(200, ['message' => 'Internship deleted successfully.']);
}

jsonResponse(405, ['error' => 'Method not allowed.']);