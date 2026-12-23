<?php

function hrms_sqlite_bootstrap(PDO $pdo): void {
    $ready = (int)$pdo->query("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = 'users'")->fetchColumn();
    if ($ready > 0) {
        return;
    }

    $root = dirname(__DIR__);
    $schema = (string)file_get_contents($root . '/database/schema.sqlite.sql');
    $seed = (string)file_get_contents($root . '/database/seed.sqlite.sql');
    if ($schema === '' || $seed === '') {
        throw new PDOException('Portable database files are missing.');
    }

    $pdo->beginTransaction();
    try {
        hrms_sqlite_exec_script($pdo, $schema);
        hrms_sqlite_exec_script($pdo, $seed);
        $today = date('Y-m-d');
        $attendance = $pdo->prepare(
            'INSERT INTO attendance (user_id, work_date, check_in, check_out, status) VALUES (?, ?, ?, ?, ?)'
        );
        $attendance->execute([3, $today, '09:02:00', '18:05:00', 'present']);
        $attendance->execute([4, $today, '09:20:00', null, 'late']);
        $attendance->execute([5, $today, '08:55:00', '17:50:00', 'present']);
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

function hrms_sqlite_exec_script(PDO $pdo, string $sql): void {
    $statements = preg_split('/;\s*(?:\R|$)/', $sql) ?: [];
    foreach ($statements as $statement) {
        $lines = preg_split('/\R/', $statement) ?: [];
        $kept = [];
        foreach ($lines as $line) {
            if (preg_match('/^\s*--/', $line)) {
                continue;
            }
            $kept[] = $line;
        }
        $statement = trim(implode("\n", $kept));
        if ($statement !== '') {
            $pdo->exec($statement);
        }
    }
}
