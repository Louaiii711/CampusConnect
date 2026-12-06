<?php
require __DIR__ . '/config.php';
startSession();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function response($data, int $status = 200): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function errorResponse(string $message, int $status = 400): never {
    response(['error' => $message], $status);
}
function field(array $data, string $key, bool $required = false, int $max = 150): string {
    $value = $data[$key] ?? '';
    if (!is_string($value)) errorResponse("Champ $key invalide.");
    $value = trim($value);
    if (($required && $value === '') || strlen($value) > $max) {
        errorResponse("Champ $key obligatoire ou trop long.");
    }
    return $value;
}
try {
    $user = currentUser();
    if (!$user) errorResponse('Connexion requise.', 401);
    $admin = in_array($user['role'], ['admin', 'gestionnaire'], true);
    $student = $user['role'] === 'etudiant';
    $method = $_SERVER['REQUEST_METHOD'];
    $path = isset($_GET['route']) && is_string($_GET['route'])
        ? '/api/' . $_GET['route']
        : parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (!preg_match('~^/api/(entreprises|offres|utilisateurs)(?:/([1-9][0-9]*))?/?$~', $path, $match)) {
        errorResponse('Route inconnue.', 404);
    }
    $table = $match[1];
    $id = isset($match[2]) ? (int)$match[2] : null;
    if ($table === 'utilisateurs' && !$admin) errorResponse('Accès interdit.', 403);
    if ($table === 'entreprises' && $student) errorResponse('Accès interdit.', 403);
    if ($method === 'GET') {
        $sql = match ($table) {
            'offres' => 'SELECT o.*, e.nom AS entreprise, e.ville, e.site_web FROM offres o JOIN entreprises e ON o.entreprise_id=e.id',
            'utilisateurs' => 'SELECT id, nom, email, role FROM utilisateurs',
            default => 'SELECT * FROM entreprises'
        };
        $conditions = [];
        $params = [];
        if ($student) $conditions[] = "o.statut = 'ouverte'";
        if ($id !== null) {
            $conditions[] = ($table === 'offres' ? 'o.id' : 'id') . ' = ?';
            $params[] = $id;
        }
        if ($conditions) $sql .= ' WHERE ' . implode(' AND ', $conditions);
        $rows = query($sql . ' ORDER BY ' . ($table === 'offres' ? 'o.id' : 'id') . ' DESC', $params)->fetchAll();
        if ($id !== null && !$rows) errorResponse('Élément introuvable.', 404);
        response($id === null ? $rows : $rows[0]);
    }
    if (!in_array($method, ['POST','PUT','DELETE'], true)) errorResponse('Méthode non autorisée.', 405);
    if ($student || ($method === 'DELETE' && !$admin)) errorResponse('Accès interdit.', 403);
    if (!validToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) errorResponse('Jeton de sécurité invalide.', 403);
    if (($method === 'POST' && $id !== null) || ($method !== 'POST' && $id === null)) errorResponse('Route incorrecte.', 405);
    if ($id !== null && !query("SELECT id FROM $table WHERE id = ?", [$id])->fetch()) errorResponse('Élément introuvable.', 404);
    if ($table === 'utilisateurs') errorResponse('Les comptes de démonstration sont en lecture seule.', 405);
    if ($method === 'DELETE') {
        query("DELETE FROM $table WHERE id = ?", [$id]);
        response(['message'=>'Suppression réussie.']);
    }
    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data)) errorResponse('Données JSON invalides.');
    if ($table === 'entreprises') {
        $values = [field($data,'nom',true), field($data,'secteur'), field($data,'ville'), field($data,'site_web',false,500)];
        if ($values[3] !== '' && (!filter_var($values[3], FILTER_VALIDATE_URL) || !in_array(parse_url($values[3],PHP_URL_SCHEME), ['http','https'],true))) {
            errorResponse('Le site web doit commencer par http:// ou https://.');
        }
        if ($method === 'POST') query('INSERT INTO entreprises (nom,secteur,ville,site_web) VALUES (?,?,?,?)', $values);
        else query('UPDATE entreprises SET nom=?,secteur=?,ville=?,site_web=? WHERE id=?', [...$values,$id]);
    } else {
        $titre = field($data,'titre',true);
        $type = field($data,'type',true);
        $statut = field($data,'statut',true);
        $description = field($data,'description',false,5000);
        $entreprise = filter_var($data['entreprise_id'] ?? '', FILTER_VALIDATE_INT);
        if (!in_array($type,['stage','alternance'],true) || !in_array($statut,['ouverte','clôturée'],true)) errorResponse('Type ou statut invalide.');
        if (!$entreprise || !query('SELECT id FROM entreprises WHERE id=?',[$entreprise])->fetch()) errorResponse('Choisissez une entreprise existante.');
        $values = [$titre,$type,$statut,$description,$entreprise];
        if ($method === 'POST') query('INSERT INTO offres (titre,type,statut,description,entreprise_id) VALUES (?,?,?,?,?)',$values);
        else query('UPDATE offres SET titre=?,type=?,statut=?,description=?,entreprise_id=? WHERE id=?',[...$values,$id]);
    }
    response(['message'=>'Enregistrement réussi.', 'id'=>$id ?? (int)db()->lastInsertId()], $method === 'POST' ? 201 : 200);
} catch (Throwable $e) {
    error_log($e->getMessage());
    errorResponse('Erreur serveur. Vérifiez la configuration SQLite.', 500);
}