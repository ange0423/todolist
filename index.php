<?php
// ============================================================
// CONFIGURATION BASE DE DONNÉES
// ============================================================
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'todolist');
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');

// ============================================================
// PARTIE BACK-END — Connexion + Actions
// ============================================================

// Connexion à la base de données
$pdo = new PDO(
    'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8',
    DB_USER,
    DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

// Traitement des actions POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id     = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if ($action === 'new') {
        // Ajouter une nouvelle tâche
        $title = trim($_POST['title'] ?? '');
        if ($title !== '') {
            $stmt = $pdo->prepare("INSERT INTO todo (title) VALUES (:title)");
            $stmt->execute([':title' => $title]);
        }

    } elseif ($action === 'delete' && $id > 0) {
        // Supprimer une tâche
        $stmt = $pdo->prepare("DELETE FROM todo WHERE id = :id");
        $stmt->execute([':id' => $id]);

    } elseif ($action === 'toggle' && $id > 0) {
        // Basculer l'état done / not done
        $stmt = $pdo->prepare("UPDATE todo SET done = 1 - done WHERE id = :id");
        $stmt->execute([':id' => $id]);
    }

    // Redirection pour éviter la re-soumission du formulaire (PRG pattern)
    header('Location: index.php');
    exit;
}

// Lire toutes les tâches triées du plus récent au plus ancien
$stmt   = $pdo->query("SELECT * FROM todo ORDER BY created_at DESC");
$taches = $stmt->fetchAll(PDO::FETCH_OBJ);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TodoList</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f4f6f9;
        }
        .task-title {
            font-size: 1rem;
        }
        .list-group-item {
            border-radius: 6px !important;
            margin-bottom: 6px;
        }
    </style>
</head>
<body>

<!-- ============================================================
     PARTIE FRONT-END
     ============================================================ -->

<!-- NAVBAR -->
<nav class="navbar navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">📝 TodoList</a>
    </div>
</nav>

<!-- CONTENU PRINCIPAL -->
<div class="container mt-4" style="max-width: 700px;">

    <!-- FORMULAIRE D'AJOUT D'UNE NOUVELLE TÂCHE -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <form method="post" action="index.php" class="d-flex gap-2">
                <input
                    type="text"
                    name="title"
                    class="form-control"
                    placeholder="Task Title"
                    required
                >
                <button
                    type="submit"
                    name="action"
                    value="new"
                    class="btn btn-primary px-4"
                >Add</button>
            </form>
        </div>
    </div>

    <!-- LISTE DES TÂCHES -->
    <ul class="list-group">
        <?php if (empty($taches)): ?>
            <li class="list-group-item text-center text-muted">Aucune tâche pour le moment.</li>
        <?php else: ?>
            <?php foreach ($taches as $tache): ?>
                <?php
                    // Classe Bootstrap selon l'état de la tâche
                    $classe = $tache->done ? 'list-group-item-success' : 'list-group-item-warning';
                    $label  = $tache->done ? 'Undo' : 'Done';
                    $btnToggle = $tache->done ? 'btn-secondary' : 'btn-success';
                ?>
                <li class="list-group-item <?= $classe ?> d-flex justify-content-between align-items-center">

                    <!-- Titre de la tâche -->
                    <span class="task-title"><?= htmlspecialchars($tache->title) ?></span>

                    <!-- Formulaire toggle + delete -->
                    <form method="post" action="index.php" class="d-flex gap-1 align-items-center">
                        <!-- ID caché de la tâche -->
                        <input type="hidden" name="id" value="<?= $tache->id ?>">

                        <!-- Bouton Toggle (Done / Undo) -->
                        <button
                            type="submit"
                            name="action"
                            value="toggle"
                            class="btn btn-sm <?= $btnToggle ?>"
                        ><?= $label ?></button>

                        <!-- Bouton Delete -->
                        <button
                            type="submit"
                            name="action"
                            value="delete"
                            class="btn btn-sm btn-danger"
                            onclick="return confirm('Supprimer cette tâche ?')"
                        >X</button>
                    </form>

                </li>
            <?php endforeach; ?>
        <?php endif; ?>
    </ul>

</div>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
