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
   REQUEST
========================== */

$requestId = trim($_GET['request_id'] ?? '');

if ($requestId === '') {
    die('Request ID manquant.');
}

/* ==========================
   LOAD QUOTES
========================== */
require_once __DIR__ . '/includes/quote-storage.php';

$history =
    loadQuoteHistory(
        $requestId
    );

if (empty($history)) {
    die("Aucune soumission trouvée pour {$requestId}");
}

/* ==========================
   SORT NEWEST FIRST
========================== */

uasort(
    $history,
    function ($a, $b) {

        return strcmp(
            $b['created_at'] ?? '',
            $a['created_at'] ?? ''
        );
    }
);

$latestQuoteId = array_key_first($history);

/* ==========================
   DETECT ACCEPTED QUOTES
========================== */

$acceptedQuotes = [];

foreach ($history as $quoteId => $quote) {

    $status = strtolower($quote['status'] ?? '');

    if (
        strpos($status, 'accept') !== false
    ) {

        $acceptedQuotes[] = $quoteId;
    }
}

/* ==========================
   STATUS CLASSIFICATION
========================== */

$quoteStatuses = [];

$latestQuoteId =
    array_key_first($history);

foreach ($history as $quoteId => $quote) {

    /*
     * New system
     */
    if (!empty($quote['lifecycle_status'])) {

        $quoteStatuses[$quoteId] =
            $quote['lifecycle_status'];

        continue;
    }

    /*
     * Compatibility with old quotes
     */
    $status =
        strtolower(
            $quote['status'] ?? ''
        );

    if (
        strpos(
            $status,
            'accept'
        ) !== false
    ) {

        $quoteStatuses[$quoteId] =
            'accepted';

    } elseif ($quoteId === $latestQuoteId) {

        $quoteStatuses[$quoteId] =
            'current';

    } else {

        $quoteStatuses[$quoteId] =
            'superseded';
    }
}

$totalQuotes = count($history);

$clientName = '—';

$firstQuote = reset($history);

if (!empty($firstQuote['client']['name'])) {
    $clientName = $firstQuote['client']['name'];
}

?>

<!DOCTYPE html>
<html lang="fr">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Historique du dossier</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="../assets/css/admin-estimator.css">
<link rel="stylesheet" href="../assets/css/quote-history.css">

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

</head>
<body>

<header class="admin-topbar">

    <div class="admin-container">

        <div class="admin-title">
            <strong>Auger Rénovation</strong>
            — Portail Administratif
        </div>

        <div style="display:flex;gap:8px;">

            <a href="quote-audit.php" class="btn btn-outline">
                <i class="fa-solid fa-chart-column"></i>
                Audit
            </a>

            <a href="requests.php" class="btn btn-outline">
                <i class="fa-solid fa-envelope-open-text"></i>
                Demandes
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
        <h1>📜 Historique du dossier</h1>
    </div>

    <div class="info-card">

        <strong>Dossier :</strong>
        <?= htmlspecialchars($requestId) ?>

        <br><br>

        <strong>Client :</strong>
        <?= htmlspecialchars($clientName) ?>

    </div>

    <div class="stats">

        <div class="stat active">
            <div class="stat-value">
                <?= $totalQuotes ?>
            </div>
            <div class="stat-label">
                Versions enregistrées
            </div>
        </div>

    </div>

    <div class="card">

        <h2>Historique complet</h2>

        <table>

            <thead>

                <tr>
                    <th>Devis</th>
                    <th>Date</th>
                    <th>Total</th>
                    <th>Statut</th>
                    <th>Action</th>
                </tr>

            </thead>

            <tbody>

            <?php foreach ($history as $quoteId => $quote): ?>

                <?php

                $status =
                    $quoteStatuses[$quoteId]
                    ?? '';

                $total =
                    $quote['totals']['grand_total']
                    ?? null;

                ?>

                <tr>

                    <td>
                        <code><?= htmlspecialchars($quoteId) ?></code>
                    </td>

                    <td>
                        <?= htmlspecialchars(
                            $quote['created_at']
                            ?? '—'
                        ) ?>
                    </td>

                    <td>

                        <?php if ($total !== null): ?>

                            <?= number_format(
                                $total,
                                2,
                                '.',
                                ','
                            ) ?> $

                        <?php else: ?>

                            —

                        <?php endif; ?>

                    </td>

                    <td>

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

                    </td>

                    <td>

                        <a
                            href="../view-quote.php?quote_id=<?= urlencode($quoteId) ?>"
                            target="_blank"
                            class="btn btn-secondary">

                            Voir

                        </a>

                    </td>

                </tr>

            <?php endforeach; ?>

            </tbody>

        </table>

    </div>

</div>

</body>
</html>