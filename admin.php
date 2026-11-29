<?php
declare(strict_types=1);

require_once __DIR__ . '/storage.php';

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Strict'
]);
session_start();

header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

$configuredPassword = getenv('TOPO_ADMIN_PASSWORD');
$error = '';
$notice = '';
$pending = [];
$sites = [];
$siteNames = [];

if ($configuredPassword === false || strlen($configuredPassword) < 16) {
    http_response_code(503);
    exit('Administration indisponible : configurez TOPO_ADMIN_PASSWORD avec au moins 16 caractères.');
}

if (!isset($_SESSION['topo_csrf'])) {
    $_SESSION['topo_csrf'] = bin2hex(random_bytes(32));
}
$csrf = (string)$_SESSION['topo_csrf'];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $submittedCsrf = is_string($_POST['csrf'] ?? null) ? $_POST['csrf'] : '';
    if (!hash_equals($csrf, $submittedCsrf)) {
        http_response_code(403);
        $error = 'La session a expiré. Rechargez la page et réessayez.';
    } else {
        $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';

        if ($action === 'login') {
            $blockedUntil = (int)($_SESSION['topo_blocked_until'] ?? 0);
            if ($blockedUntil > time()) {
                $error = 'Trop de tentatives. Réessayez dans quelques minutes.';
            } else {
                $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
                if (hash_equals($configuredPassword, $password)) {
                    session_regenerate_id(true);
                    $_SESSION['topo_authenticated'] = true;
                    $_SESSION['topo_failed_logins'] = 0;
                    $_SESSION['topo_csrf'] = bin2hex(random_bytes(32));
                    $csrf = (string)$_SESSION['topo_csrf'];
                    $notice = 'Connexion établie.';
                } else {
                    $failures = (int)($_SESSION['topo_failed_logins'] ?? 0) + 1;
                    $_SESSION['topo_failed_logins'] = $failures;
                    if ($failures >= 5) {
                        $_SESSION['topo_blocked_until'] = time() + 900;
                        $_SESSION['topo_failed_logins'] = 0;
                    }
                    $error = 'Mot de passe incorrect.';
                }
            }
        } elseif ($action === 'logout') {
            $_SESSION = [];
            session_regenerate_id(true);
            $_SESSION['topo_csrf'] = bin2hex(random_bytes(32));
            $csrf = (string)$_SESSION['topo_csrf'];
            $notice = 'Vous êtes déconnecté.';
        } elseif (!empty($_SESSION['topo_authenticated']) && in_array($action, ['approve', 'reject'], true)) {
            $proposalId = is_string($_POST['proposalId'] ?? null) ? $_POST['proposalId'] : '';

            try {
                $result = withTopoStorageLock(static function (string $directory) use ($proposalId, $action): string {
                    $pendingPath = $directory . DIRECTORY_SEPARATOR . 'pending-topos.json';
                    $pendingItems = readTopoJsonFile($pendingPath);
                    $proposalIndex = null;
                    foreach ($pendingItems as $index => $item) {
                        if (is_array($item) && ($item['id'] ?? null) === $proposalId) {
                            $proposalIndex = $index;
                            break;
                        }
                    }
                    if ($proposalIndex === null) {
                        throw new DomainException('Cette proposition a déjà été traitée ou n’existe plus.');
                    }

                    $proposal = $pendingItems[$proposalIndex];
                    if ($action === 'approve') {
                        $approvedPath = __DIR__ . '/topos.json';
                        $approvedSites = readTopoJsonFile($approvedPath);
                        $siteIndex = null;
                        foreach ($approvedSites as $index => $site) {
                            if (is_array($site) && ($site['id'] ?? null) === ($proposal['siteId'] ?? null)) {
                                $siteIndex = $index;
                                break;
                            }
                        }
                        if ($siteIndex === null) {
                            throw new DomainException('Le site associé à cette proposition n’existe plus.');
                        }

                        $routes = is_array($approvedSites[$siteIndex]['routes'] ?? null)
                            ? $approvedSites[$siteIndex]['routes']
                            : [];
                        $alreadyPublished = false;
                        foreach ($routes as $route) {
                            if (is_array($route) && ($route['id'] ?? null) === $proposalId) {
                                $alreadyPublished = true;
                                break;
                            }
                        }
                        if (!$alreadyPublished) {
                            $routes[] = [
                                'id' => $proposalId,
                                'name' => (string)$proposal['name'],
                                'grade' => (string)$proposal['grade'],
                                'length' => (string)($proposal['length'] ?? ''),
                                'status' => (string)$proposal['status'],
                                'traceUrl' => (string)($proposal['traceUrl'] ?? ''),
                                'notes' => (string)($proposal['notes'] ?? '')
                            ];
                            $approvedSites[$siteIndex]['routes'] = $routes;
                            writeTopoJsonFile($approvedPath, $approvedSites, 0644);
                        }
                    }

                    array_splice($pendingItems, $proposalIndex, 1);
                    writeTopoJsonFile($pendingPath, $pendingItems);
                    return $action === 'approve' ? 'Topo approuvé et ajouté au catalogue.' : 'Proposition refusée.';
                });
                $notice = $result;
            } catch (DomainException $exception) {
                $error = $exception->getMessage();
            } catch (JsonException) {
                error_log('Les fichiers JSON des topos sont invalides.');
                $error = 'Les données des topos sont invalides. Vérifiez les fichiers JSON.';
            } catch (RuntimeException) {
                error_log('Le stockage de modération des topos est indisponible.');
                $error = 'Le stockage est indisponible ou mal configuré.';
            }
        } else {
            $error = 'Action non autorisée.';
        }
    }
}

$authenticated = !empty($_SESSION['topo_authenticated']);
if ($authenticated) {
    try {
        $sites = readTopoJsonFile(__DIR__ . '/topos.json');
        foreach ($sites as $site) {
            if (is_array($site) && isset($site['id'], $site['name'])) {
                $siteNames[(string)$site['id']] = (string)$site['name'];
            }
        }
        $pending = withTopoStorageLock(
            static fn(string $directory): array => readTopoJsonFile($directory . DIRECTORY_SEPARATOR . 'pending-topos.json')
        );
    } catch (JsonException) {
        $error = 'Les données JSON sont invalides.';
    } catch (RuntimeException) {
        $error = 'Le stockage est indisponible ou mal configuré.';
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Modération des topos</title>
  <style>
    body { margin: 0; padding: 28px 16px; background: #f5f4ef; color: #1d2925; font: 15px/1.5 system-ui, sans-serif; }
    main { max-width: 760px; margin: auto; }
    section, article { background: #fffefa; border: 1px solid #e7e6df; border-radius: 12px; padding: 18px; margin-bottom: 14px; }
    h1 { font-size: 26px; } h2 { font-size: 18px; margin-top: 0; }
    label { display: block; font-weight: 700; margin-bottom: 6px; }
    input[type=password] { width: 100%; max-width: 360px; padding: 10px; border: 1px solid #c9cec7; border-radius: 7px; }
    button { border: 0; border-radius: 7px; padding: 9px 13px; font-weight: 700; cursor: pointer; }
    .primary { color: white; background: #214f40; } .danger { color: #9c322d; background: #fae9e7; margin-left: 6px; }
    .notice { padding: 10px; background: #e7f0e9; border-radius: 7px; } .error { padding: 10px; background: #fff0e6; border-radius: 7px; }
    .muted { color: #68746d; font-size: 13px; } .actions { margin-top: 14px; }
    a { color: #214f40; }
  </style>
</head>
<body>
<main>
  <h1>Modération des nouveaux topos</h1>
  <p class="muted">Vérifiez le site, la cotation, l’état, les droits de publication et le tracé avant approbation.</p>
  <?php if ($notice !== ''): ?><p class="notice"><?= topoEscape($notice) ?></p><?php endif; ?>
  <?php if ($error !== ''): ?><p class="error"><?= topoEscape($error) ?></p><?php endif; ?>

  <?php if (!$authenticated): ?>
    <section>
      <h2>Connexion association</h2>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= topoEscape($csrf) ?>">
        <input type="hidden" name="action" value="login">
        <label for="password">Mot de passe d’administration</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>
        <p><button class="primary" type="submit">Se connecter</button></p>
      </form>
    </section>
  <?php else: ?>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= topoEscape($csrf) ?>">
      <input type="hidden" name="action" value="logout">
      <button type="submit">Se déconnecter</button>
    </form>
    <?php if ($pending === []): ?>
      <section><p>Aucune proposition en attente.</p></section>
    <?php else: ?>
      <?php foreach ($pending as $proposal): ?>
        <?php if (!is_array($proposal)) { continue; } ?>
        <article>
          <h2><?= topoEscape((string)($proposal['name'] ?? 'Topo sans nom')) ?></h2>
          <p><strong>Site :</strong> <?= topoEscape($siteNames[(string)($proposal['siteId'] ?? '')] ?? 'Site inconnu') ?></p>
          <p><strong>Cotation :</strong> <?= topoEscape((string)($proposal['grade'] ?? '')) ?>
            · <strong>État :</strong> <?= topoEscape((string)($proposal['status'] ?? '')) ?>
            <?php if (!empty($proposal['length'])): ?> · <?= topoEscape((string)$proposal['length']) ?><?php endif; ?>
          </p>
          <?php if (!empty($proposal['notes'])): ?><p><?= nl2br(topoEscape((string)$proposal['notes'])) ?></p><?php endif; ?>
          <?php if (!empty($proposal['traceUrl'])): ?>
            <p><a href="<?= topoEscape((string)$proposal['traceUrl']) ?>" target="_blank" rel="noopener noreferrer">Consulter l’image du tracé ↗</a></p>
          <?php endif; ?>
          <p class="muted">Reçue le <?= topoEscape((string)($proposal['submittedAt'] ?? 'date inconnue')) ?></p>
          <div class="actions">
            <?php foreach (['approve' => 'Approuver', 'reject' => 'Refuser'] as $action => $label): ?>
              <form method="post" style="display:inline">
                <input type="hidden" name="csrf" value="<?= topoEscape($csrf) ?>">
                <input type="hidden" name="proposalId" value="<?= topoEscape((string)($proposal['id'] ?? '')) ?>">
                <input type="hidden" name="action" value="<?= topoEscape($action) ?>">
                <button class="<?= $action === 'approve' ? 'primary' : 'danger' ?>" type="submit"><?= topoEscape($label) ?></button>
              </form>
            <?php endforeach; ?>
          </div>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>
  <?php endif; ?>
</main>
</body>
</html>
