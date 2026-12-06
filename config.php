<?php
// Connexion à SQLite et fonctions communes aux pages PHP et à l'API.
function db(): PDO {
    static $pdo = null;
    if ($pdo !== null) return $pdo;
    $pdo = new PDO('sqlite:' . __DIR__ . '/campusconnect.db');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA busy_timeout = 5000');
    // Initialisation automatique, une seule fois (même après suppression des données).
    if (!$pdo->query("SELECT name FROM sqlite_master WHERE name='utilisateurs'")->fetch()) {
        $pdo->beginTransaction();
        try {
            $pdo->exec(file_get_contents(__DIR__ . '/schema.sql'));
            $pdo->exec(file_get_contents(__DIR__ . '/seed.sql'));
            $stmt = $pdo->prepare('INSERT INTO utilisateurs (nom,email,mot_de_passe,role) VALUES (?,?,?,?)');
            $accounts = [
                ['Administration EPSI', 'ecole@campusconnect.test', 'admin'],
                ['Service relations entreprises', 'gestionnaire@campusconnect.test', 'gestionnaire'],
                ['Étudiant démo', 'etudiant@campusconnect.test', 'etudiant']
            ];
            foreach ($accounts as [$nom, $email, $role]) {
                $stmt->execute([$nom, $email, password_hash('CampusDemo2026!', PASSWORD_DEFAULT), $role]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
    return $pdo;
}
function query(string $sql, array $params = []): PDOStatement {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}
function h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function currentUser(): ?array {
    if (!isset($_SESSION['user_id'])) return null;
    return query('SELECT id, nom, email, role FROM utilisateurs WHERE id = ?', [$_SESSION['user_id']])->fetch() ?: null;
}
function startSession(): void {
    session_set_cookie_params(['httponly'=>true, 'samesite'=>'Lax', 'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
    session_start();
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}
function validToken($token): bool {
    return is_string($token) && hash_equals($_SESSION['csrf'], $token);
}
