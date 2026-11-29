<?php
declare(strict_types=1);

require_once __DIR__ . '/storage.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function respond(array $body, int $status): never
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function submittedText(mixed $value, string $field, int $maximumLength, bool $required): string
{
    if (!is_string($value)) {
        if ($required) {
            respond(['error' => "Le champ « {$field} » est obligatoire."], 422);
        }
        return '';
    }

    $cleaned = trim(strip_tags($value));
    if ($required && $cleaned === '') {
        respond(['error' => "Le champ « {$field} » est obligatoire."], 422);
    }
    if (strlen($cleaned) > $maximumLength) {
        respond(['error' => "Le champ « {$field} » dépasse la longueur autorisée."], 422);
    }

    return $cleaned;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || ($_GET['action'] ?? '') !== 'submit') {
    respond(['error' => 'Action non disponible.'], 405);
}

$contentType = strtolower($_SERVER['CONTENT_TYPE'] ?? '');
if (!str_starts_with($contentType, 'application/json')) {
    respond(['error' => 'Le formulaire doit être envoyé au format JSON.'], 415);
}

$contentLength = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
if ($contentLength > 16384) {
    respond(['error' => 'La proposition est trop volumineuse.'], 413);
}

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '') {
    $originHost = parse_url($origin, PHP_URL_HOST);
    $requestHost = parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST);
    if (!is_string($originHost) || !is_string($requestHost) || strcasecmp($originHost, $requestHost) !== 0) {
        respond(['error' => 'La requête doit provenir du site.'], 403);
    }
}

$rawBody = file_get_contents('php://input', false, null, 0, 16385);
if ($rawBody === false || strlen($rawBody) > 16384) {
    respond(['error' => 'Impossible de lire la proposition.'], 400);
}

try {
    $input = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);
} catch (JsonException) {
    respond(['error' => 'Le contenu reçu n’est pas un JSON valide.'], 400);
}

if (!is_array($input)) {
    respond(['error' => 'La proposition est invalide.'], 400);
}
if (trim((string)($input['website'] ?? '')) !== '') {
    respond(['error' => 'La proposition n’a pas pu être acceptée.'], 422);
}
if (($input['rightsConfirmed'] ?? '') !== 'yes') {
    respond(['error' => 'Confirmez que vous avez le droit de partager ce topo et son image.'], 422);
}

$siteId = submittedText($input['siteId'] ?? null, 'site', 80, true);
$name = submittedText($input['name'] ?? null, 'nom', 100, true);
$grade = submittedText($input['grade'] ?? null, 'cotation', 20, true);
$length = submittedText($input['length'] ?? '', 'longueur', 40, false);
$status = submittedText($input['status'] ?? null, 'état', 20, true);
$notes = submittedText($input['notes'] ?? '', 'informations complémentaires', 1000, false);
$traceUrl = submittedText($input['traceUrl'] ?? '', 'lien du tracé', 2000, false);

if (!in_array($status, ['Ouverte', 'Fermée'], true)) {
    respond(['error' => 'L’état du topo doit être « Ouverte » ou « Fermée ».'], 422);
}
if ($traceUrl !== '') {
    $parts = parse_url($traceUrl);
    if (filter_var($traceUrl, FILTER_VALIDATE_URL) === false
        || !is_array($parts)
        || strtolower($parts['scheme'] ?? '') !== 'https'
        || isset($parts['user'])
        || isset($parts['pass'])) {
        respond(['error' => 'Le lien du tracé doit être une URL HTTPS valide.'], 422);
    }
}

try {
    $sites = readTopoJsonFile(__DIR__ . '/topos.json');
    $siteExists = false;
    foreach ($sites as $site) {
        if (is_array($site) && ($site['id'] ?? null) === $siteId) {
            $siteExists = true;
            break;
        }
    }
    if (!$siteExists) {
        respond(['error' => 'Le site sélectionné n’existe plus dans le catalogue.'], 422);
    }

    $proposal = [
        'id' => bin2hex(random_bytes(12)),
        'siteId' => $siteId,
        'name' => $name,
        'grade' => $grade,
        'length' => $length,
        'status' => $status,
        'traceUrl' => $traceUrl,
        'notes' => $notes,
        'submittedAt' => gmdate(DATE_ATOM)
    ];

    withTopoStorageLock(static function (string $directory) use ($proposal): void {
        $pendingPath = $directory . DIRECTORY_SEPARATOR . 'pending-topos.json';
        $pending = readTopoJsonFile($pendingPath);
        if (count($pending) >= 500) {
            throw new OverflowException('La file des propositions est pleine.');
        }

        $pending[] = $proposal;
        writeTopoJsonFile($pendingPath, $pending);
    });

    respond([
        'message' => 'Proposition reçue. Elle sera visible après vérification par l’association.'
    ], 201);
} catch (OverflowException) {
    respond(['error' => 'La file des propositions est temporairement pleine. Réessayez plus tard.'], 503);
} catch (JsonException) {
    error_log('Impossible de lire ou encoder les données des propositions.');
    respond(['error' => 'Les données ne sont pas disponibles pour le moment.'], 500);
} catch (RuntimeException) {
    error_log('Le service de propositions est indisponible ou mal configuré.');
    respond(['error' => 'Le service de propositions est indisponible. Réessayez plus tard.'], 503);
}
