<?php
declare(strict_types=1);

$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: '3306';
$dbName = getenv('DB_NAME') ?: 'internhub_assign2';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') ?: '';

$serverDsn = "mysql:host={$host};port={$port};charset=utf8mb4";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

$serverPdo = new PDO($serverDsn, $user, $pass, $options);

$schemaSql = file_get_contents(__DIR__ . '/schema.sql');
if ($schemaSql === false) {
    fwrite(STDERR, "Failed to read schema.sql\n");
    exit(1);
}
$serverPdo->exec($schemaSql);

$pdo = new PDO("mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4", $user, $pass, $options);

// Seed demo users (id 1 = org owner, id 2 = student/other user)
$pdo->exec("
    INSERT IGNORE INTO users (id, name, email, role) VALUES
        (1, 'TechCloud Org Admin', 'hr@techcloud.example', 'org'),
        (2, 'Demo Student', 'student@nust.edu.pk', 'student')
");

$count = (int) $pdo->query('SELECT COUNT(*) FROM internships')->fetchColumn();
if ($count === 0) {
    $seedItems = [
        [1, 'Cloud DevOps Intern', 'TechCloud Solutions', 'Paid', 5, 'Docker', '3 Months'],
        [1, 'Frontend Developer Intern', 'WebCraft Studio', 'Paid', 4, 'React', '2 Months'],
        [1, 'Python Backend Intern', 'DataCore Systems', 'Unpaid', 3, 'Python', '3 Months'],
        [1, 'Full Stack Engineering Intern', 'NextGen Apps', 'Paid', 6, 'JavaScript', '6 Months'],
        [1, 'Cloud Infrastructure Assistant', 'ScaleGrid Inc.', 'Paid', 5, 'Linux', '3 Months'],
        [1, 'UI/UX & Web Design Intern', 'CreativePulse', 'Unpaid', 2, 'HTML', '2 Months'],
    ];

    $stmt = $pdo->prepare('
        INSERT INTO internships (owner_id, title, company, type, min_semester, required_skill, duration)
        VALUES (:owner_id, :title, :company, :type, :min_semester, :required_skill, :duration)
    ');

    foreach ($seedItems as $row) {
        $stmt->execute([
            ':owner_id' => $row[0],
            ':title' => $row[1],
            ':company' => $row[2],
            ':type' => $row[3],
            ':min_semester' => $row[4],
            ':required_skill' => $row[5],
            ':duration' => $row[6],
        ]);
    }
}

echo "MySQL seed completed successfully for database '{$dbName}'.\n";