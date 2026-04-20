<?php
declare(strict_types=1);

/**
 * Quick DB setup for Elite Print
 * Run: http://localhost/elit_print/quick_setup.php
 */

$host = '127.0.0.1';
$port = 3306;
$user = 'root';
$pass = ''; // XAMPP default is usually empty
$dbName = 'elite_print';

$sqlFile = __DIR__ . '/database/elite_print.sql';

echo "<pre>";
echo "Starting setup...\n";

try {
    // connect mysql (without db)
    $pdo = new PDO(
        "mysql:host={$host};port={$port};charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    // import full schema + seed
    if (!file_exists($sqlFile)) {
        throw new RuntimeException("SQL file not found: {$sqlFile}");
    }

    $sql = file_get_contents($sqlFile);
    if ($sql === false) {
        throw new RuntimeException("Could not read SQL file.");
    }

    // split statements safely (simple splitter, enough for this SQL file)
    $sql = preg_replace('/^\xEF\xBB\xBF/', '', $sql); // remove BOM
    $lines = preg_split("/\r\n|\n|\r/", $sql);
    $statements = [];
    $buffer = '';

    foreach ($lines as $line) {
        $trim = trim($line);
        if ($trim === '' || str_starts_with($trim, '--')) {
            continue;
        }
        $buffer .= $line . "\n";
        if (preg_match('/;\s*$/', trim($buffer))) {
            $statements[] = $buffer;
            $buffer = '';
        }
    }
    if (trim($buffer) !== '') {
        $statements[] = $buffer;
    }

    foreach ($statements as $stmt) {
        $pdo->exec($stmt);
    }

    echo "Database + tables imported successfully.\n";

    // connect selected db
    $pdoDb = new PDO(
        "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    // create admin user if not exists
    $adminEmail = 'admin@eliteprint.local';
    $adminPass = 'Admin@12345';
    $adminName = 'Elite Print Admin';

    $check = $pdoDb->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
    $check->execute([':email' => $adminEmail]);
    $exists = $check->fetchColumn();

    if (!$exists) {
        $hash = password_hash($adminPass, PASSWORD_BCRYPT);
        $ins = $pdoDb->prepare("
            INSERT INTO users (email, password_hash, name, role, is_active)
            VALUES (:email, :hash, :name, 'admin', 1)
        ");
        $ins->execute([
            ':email' => $adminEmail,
            ':hash'  => $hash,
            ':name'  => $adminName,
        ]);
        echo "Admin user created.\n";
    } else {
        echo "Admin already exists.\n";
    }

    echo "DONE.\n";
    echo "Admin login: {$adminEmail}\n";
    echo "Admin password: {$adminPass}\n";
    echo "Now open: http://localhost/elit_print/admin/\n";
} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}

echo "</pre>";
