<?php
session_start();

/* ==========================
   AUTH
========================== */

$loggedIn = false;
foreach (['admin_logged_in', 'admin', 'logged_in', 'password_ok'] as $k) {
    if (!empty($_SESSION[$k]) && $_SESSION[$k] === true) {
        $loggedIn = true;
        break;
    }
}

if (!$loggedIn) {
    header('Location: admin.php');
    exit;
}

/* ==========================
   FILES
========================== */

$requestsFile = __DIR__ . '/data/requests.json';
$quotesFile   = __DIR__ . '/data/quotes.json';
require_once __DIR__ . '/includes/quote-storage.php';

$requests = file_exists($requestsFile)
    ? json_decode(file_get_contents($requestsFile), true)
    : [];

$quotes = file_exists($quotesFile)
    ? json_decode(file_get_contents($quotesFile), true)
    : [];

$historyBaseDir =
    getQuoteHistoryBaseDir();

$requestFolders =
    getAllRequestHistoryFolders();

if (!is_array($requests)) $requests = [];
if (!is_array($quotes)) $quotes = [];

function isAcceptedQuote(array $quote): bool
{
    $status = strtolower($quote['status'] ?? '');

    return
        strpos($status, 'accept') !== false
        || !empty($quote['accepted_at']);
}

/* ==========================
   ANALYSIS
========================== */

$totalRecords = count($quotes);

$legacyRecords = [];
$modernQuotes = [];

$requestToQuotes = [];
$quoteStatuses = [];
$requestSummary = [];
$acceptedQuotes = [];
$orphanQuotes = [];

foreach ($requestFolders as $folder) {

    $requestId = basename($folder);

    $quotesForRequest =
        loadQuoteHistory($requestId);

    foreach ($quotesForRequest as $quoteId => $quote) {

        $modernQuotes[$quoteId] = $quote;

        $requestToQuotes[$requestId][] =
            $quoteId;

        $status =
            strtolower(
                $quote['status']
                ?? ''
            );

        if (
            strpos($status, 'accept')
            !== false
        ) {

            $acceptedQuotes[$quoteId] =
                $quote;
        }
    }

    if (!isset($requests[$requestId])) {

        foreach ($quotesForRequest as $quoteId => $quote) {

            $orphanQuotes[$quoteId] = [
                'quote_id' => $quoteId,
                'request_id' => $requestId
            ];
        }
    }
}

foreach ($quotes as $key => $quote) {

    $isLegacy =
        !is_array($quote)
        ||
        empty($quote['quote_id'])
        ||
        strpos(
            $quote['quote_id'],
            'AR-'
        ) !== 0;

    if ($isLegacy) {

        $legacyRecords[$key] =
            $quote;
    }
}

// Step 2 - Build a Status Map - add this block after your analysis loop:

foreach ($requestToQuotes as $requestId => $quoteIds) {

    $quotesForRequest = [];

    foreach ($quoteIds as $quoteId) {

        if (isset($modernQuotes[$quoteId])) {
            $quotesForRequest[$quoteId] =
                $modernQuotes[$quoteId];
        }
    }

    if (empty($quotesForRequest)) {
        continue;
    }

    uasort(
        $quotesForRequest,
        function ($a, $b) {

            return strcmp(
                $b['created_at'] ?? '',
                $a['created_at'] ?? ''
            );
        }
    );

    $latestQuoteId = array_key_first($quotesForRequest);

    $acceptedQuotesForRequest = [];

    foreach ($quotesForRequest as $quoteId => $quote) {

        if (isAcceptedQuote($quote)) {
            $acceptedQuotesForRequest[] = $quoteId;
        }
    }

    $requestSummary[$requestId] = [
        'latest' => $latestQuoteId,
        'accepted_count' => count($acceptedQuotesForRequest)
    ];

    $acceptedQuoteId = null;

    foreach ($quotesForRequest as $quoteId => $quote) {

        if (isAcceptedQuote($quote)) {
            $acceptedQuoteId = $quoteId;
            break;
        }
    }

    foreach ($quotesForRequest as $quoteId => $quote) {

        if ($acceptedQuoteId !== null) {
            $quoteStatuses[$quoteId] =
                ($quoteId === $acceptedQuoteId)
                ? 'accepted'
                : 'superseded';

        } else {
            $quoteStatuses[$quoteId] =
                ($quoteId === $latestQuoteId)
                ? 'current'
                : 'superseded';
        }
    }
}

/* ==========================
   MULTIPLE QUOTES
========================== */

$multipleQuoteRequests = [];

foreach ($requestToQuotes as $requestId => $quoteList) {

    if (count($quoteList) > 1) {

        $multipleQuoteRequests[$requestId] = $quoteList;
    }
}

/* ==========================
   MISSING QUOTES
========================== */

$requestsWithoutQuotes = [];

foreach ($requests as $requestId => $requestData) {

    if (!isset($requestToQuotes[$requestId])) {

        $requestsWithoutQuotes[$requestId] = $requestData;
    }
}

/* ==========================
   STATS
========================== */

// $totalModernQuotes      = count($modernQuotes);

$totalModernQuotes      = count($modernQuotes);

$totalLegacyQuotes      = count($legacyRecords);
$totalAcceptedQuotes    = count($acceptedQuotes);
$totalDuplicateRequests = count($multipleQuoteRequests);
$totalMissingQuotes     = count($requestsWithoutQuotes);
$totalRequestFolders = count($requestFolders);

?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Audit des soumissions</title>
<link rel="stylesheet" href="../assets/css/quote-audit.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<header class="admin-topbar">
    <div class="admin-container">

        <div class="admin-title">
            <strong>Auger Rénovation</strong> — Portail Administratif
        </div>

        <div style="display:flex; gap:8px; align-items:center;">

            <a href="analytics.php" class="btn btn-outline">
                <i class="fa-solid fa-chart-line"></i>
                Analytics
            </a>

            <a href="settings.php" class="btn btn-outline">
                <i class="fa-solid fa-gear"></i>
                Paramètres
            </a>

            <a href="admin.php" class="btn btn-outline">
                <i class="fa-solid fa-arrow-left"></i>
                Retour au Tableau de bord
            </a>

        </div>

    </div>
</header>

<div class="container">

    <div class="header-bar">
        <h1>📊 Audit des soumissions</h1>
    </div>

    <div class="info-card">
        <strong>Rapport de vérification des devis.</strong>
        Cette page identifie les versions multiples, les devis acceptés,
        les demandes sans soumissions et les anciens formats de données.
    </div>

    <div class="stats">

        <div class="stat active">
            <div class="stat-value"><?= $totalModernQuotes ?></div>
            <div class="stat-label">Soumissions modernes</div>
        </div>

        <div class="stat danger">
            <div class="stat-value"><?= $totalLegacyQuotes ?></div>
            <div class="stat-label">Enregistrements hérités</div>
        </div>

        <div class="stat active">
            <div class="stat-value"><?= $totalAcceptedQuotes ?></div>
            <div class="stat-label">Soumissions acceptées</div>
        </div>

        <div class="stat warning">
            <div class="stat-value"><?= $totalDuplicateRequests ?></div>
            <div class="stat-label">Dossiers avec plusieurs devis</div>
        </div>

        <div class="stat warning">
            <div class="stat-value"><?= $totalMissingQuotes ?></div>
            <div class="stat-label">Demandes sans devis</div>
        </div>

        <div class="stat active">
            <div class="stat-value">
                <?= $totalRequestFolders ?>
            </div>
            <div class="stat-label">
                Dossiers avec historique
            </div>
        </div>

    </div>

<div class="card">

<h2>✅ Soumissions acceptées</h2>

<table>
<tr>
    <th>Devis et statut</th>
    <th>Request ID</th>
    <th>Client</th>
</tr>

<?php foreach ($acceptedQuotes as $quoteId => $quote): ?>

<tr>
    <td><?= htmlspecialchars($quoteId) ?></td>
    <td><?= htmlspecialchars($quote['request_id'] ?? '-') ?></td>
    <td><?= htmlspecialchars($quote['client']['name'] ?? '-') ?></td>
</tr>

<?php endforeach; ?>

</table>

</div>

<div class="card">

<h2>🔁 Dossiers ayant plusieurs devis</h2>

<table>

<tr>
    <th>Request ID</th>
    <th>Nombre de devis</th>
    <th>Devis et statut</th>
</tr>

<?php foreach ($multipleQuoteRequests as $requestId => $quoteList): ?>

<tr>
<td><?= htmlspecialchars($requestId) ?></td>

<td><?= count($quoteList) ?></td>

<td>
<?php foreach ($quoteList as $quoteId): ?>

    <div style="margin-bottom:6px;">

        <code><?= htmlspecialchars($quoteId) ?></code>

        <?php
        $status = $quoteStatuses[$quoteId] ?? '';
        ?>

        <?php if ($status === 'accepted'): ?>
            <span class="badge badge-accepted">
                Acceptée
            </span>

        <?php elseif ($status === 'current'): ?>
            <span class="badge badge-current">
                Courante
            </span>

        <?php elseif ($status === 'superseded'): ?>
            <span class="badge badge-superseded">
                Remplacée
            </span>

        <?php endif; ?>

    </div>

<?php endforeach; ?>
</td>

</tr>

<?php endforeach; ?>

</table>

</div>

<div class="card">

<h2>📦 Devis archivés ou sans demande active</h2>

<table>

    <tr>
        <th>Devis et statut </th>
        <th>Request ID</th>
        <th>Classification</th>
    </tr>

    <?php foreach ($orphanQuotes as $row): ?>

    <?php

    $quoteFile = __DIR__ . '/' .
        ($modernQuotes[$row['quote_id']]['file'] ?? '');

    $hasQuoteFile =
        !empty($modernQuotes[$row['quote_id']]['file'])
        && file_exists($quoteFile);

    ?>

    <tr>
        <td>
            <code><?= htmlspecialchars($row['quote_id']) ?></code>
        </td>
        <td>
            <code><?= htmlspecialchars($row['request_id']) ?></code>
        </td>
        <td>
            <?php if ($hasQuoteFile): ?>
                <span class="badge badge-current">
                    📦 Archivé
                </span>
            <?php else: ?>
                <span class="badge badge-danger">
                    🔴 Orphelin réel
                </span>

            <?php endif; ?>
        </td>
    </tr>

    <?php endforeach; ?>

</table>

</div>

<div class="card">
    <h2>📭 Demandes sans devis</h2>
    <table>
        <tr>
            <th>Request ID</th>
            <th>Client</th>
            <th>Statut</th>
        </tr>
        <?php foreach ($requestsWithoutQuotes as $requestId => $request): ?>
        <tr>
            <td><?= htmlspecialchars($requestId) ?></td>
            <td><?= htmlspecialchars($request['client']['name'] ?? '-') ?></td>
            <td><?= htmlspecialchars($request['status'] ?? '-') ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>

</body>
</html>