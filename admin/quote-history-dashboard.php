<?php

session_start();

$loggedIn = false;

foreach (
    ['admin_logged_in', 'admin', 'logged_in', 'password_ok']
    as $k
) {
    if (!empty($_SESSION[$k]) && $_SESSION[$k] === true) {
        $loggedIn = true;
        break;
    }
}

if (!$loggedIn) {
    header('Location: admin.php');
    exit;
}

require_once __DIR__ . '/includes/quote-storage.php';

$requestFolders =
    getAllRequestHistoryFolders();

$items = [];

foreach ($requestFolders as $folder) {

    $requestId =
        basename($folder);

    $history =
        loadQuoteHistory(
            $requestId
        );

    $latest =
        getLatestQuote(
            $requestId
        );

    $items[] = [
        'request_id' => $requestId,
        'quote_count' => count($history),
        'latest_quote' => $latest['quote_id'] ?? '—',
        'client' => $latest['client']['name'] ?? '—',
        'created_at' => $latest['created_at'] ?? ''
    ];
}

usort(
    $items,
    fn($a, $b) =>
        strcmp(
            $b['created_at'],
            $a['created_at']
        )
);

?>
<!DOCTYPE html>
<html lang="fr">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Archives des soumissions</title>
<link rel="stylesheet" href="../assets/css/quote-history-dashboard.css">

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

</head>
<body>
<header class="admin-topbar">

    <div class="admin-container">

        <div>
            <strong style="color:#d1b06a;">
                Auger Rénovation
            </strong>
            — Archives des soumissions
        </div>

        <a href="admin.php" class="btn btn-dashboard"> <i class="fa-solid fa-arrow-left"></i>
            Retour au Tableau de bord
        </a> 

    </div>

</header>

<div class="container">

    <div class="card">

        <h1>📜 Archives des soumissions</h1>

        <table>

            <thead>

                <tr>
                    <th>Dossier</th>
                    <th>Client</th>
                    <th>Versions</th>
                    <th>Dernier devis</th>
                    <th>Action</th>
                </tr>

            </thead>

            <tbody>

            <?php foreach ($items as $item): ?>

                <tr>

                    <td>
                        <?= htmlspecialchars(
                            $item['request_id']
                        ) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars(
                            $item['client']
                        ) ?>
                    </td>

                    <td>
                        <?= $item['quote_count'] ?>
                    </td>

                    <td>
                        <?= htmlspecialchars(
                            $item['latest_quote']
                        ) ?>
                    </td>

                    <td>

                        <a
                            class="btn"
                            href="quote-history.php?request_id=<?= urlencode($item['request_id']) ?>">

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