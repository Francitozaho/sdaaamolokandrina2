<?php
/**
 * FICHIER 2: delete_membre.php
 * Gestion de la suppression des membres
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require __DIR__ . '/config.php';
session_start();

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}

// Récupérer l'ID du membre
$id_membre = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_membre <= 0) {
    header('Location: membres.php?error=id_invalide');
    exit();
}

// Confirmation de suppression (GET request)
if (!isset($_POST['confirm_delete'])) {
    // Récupérer les informations du membre
    $sql = "SELECT nom_complet, photo FROM membres WHERE id_membre = ?";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param('i', $id_membre);
    $stmt->execute();
    $result = $stmt->get_result();
    $membre = $result->fetch_assoc();
    $stmt->close();

    if (!$membre) {
        header('Location: membres.php?error=membre_introuvable');
        exit();
    }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Confirmer la suppression</title>
    <link rel="stylesheet" href="assets/styles.css">
    <style>
        .delete-confirmation {
            max-width: 600px;
            margin: 100px auto;
            padding: 32px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
        }

        body[data-theme="dark"] .delete-confirmation {
            background: rgba(30, 41, 59, 0.95);
        }

        .delete-confirmation h2 {
            color: #dc2626;
            margin-bottom: 20px;
        }

        body[data-theme="dark"] .delete-confirmation h2 {
            color: #fca5a5;
        }

        .warning-box {
            background: #fee2e2;
            border: 2px solid #dc2626;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }

        body[data-theme="dark"] .warning-box {
            background: rgba(239, 68, 68, 0.2);
            border-color: #ef4444;
        }

        .warning-box strong {
            color: #991b1b;
            display: block;
            margin-bottom: 12px;
            font-size: 1.1em;
        }

        body[data-theme="dark"] .warning-box strong {
            color: #fca5a5;
        }

        .warning-box ul {
            margin: 12px 0;
            padding-left: 24px;
        }

        .warning-box li {
            margin: 8px 0;
            color: #7f1d1d;
        }

        body[data-theme="dark"] .warning-box li {
            color: #fecaca;
        }

        .member-info {
            background: rgba(0,0,0,0.05);
            padding: 16px;
            border-radius: 8px;
            margin: 20px 0;
        }

        body[data-theme="dark"] .member-info {
            background: rgba(255,255,255,0.05);
        }

        .button-group {
            display: flex;
            gap: 12px;
            margin-top: 24px;
        }

        .btn {
            flex: 1;
            padding: 14px 24px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            font-size: 1em;
            transition: all 0.3s ease;
        }

        .btn-cancel {
            background: #6b7280;
            color: white;
        }

        .btn-cancel:hover {
            background: #4b5563;
        }

        .btn-delete {
            background: #dc2626;
            color: white;
        }

        .btn-delete:hover {
            background: #b91c1c;
        }

        @media (max-width: 767px) {
            .delete-confirmation {
                margin: 20px;
                padding: 20px;
            }

            .button-group {
                flex-direction: column-reverse;
            }
        }
    </style>
</head>
<body>
    <div class="delete-confirmation">
        <h2>⚠️ Confirmation de suppression</h2>
        
        <div class="member-info">
            <strong>Membre à supprimer:</strong><br>
            <?php echo htmlspecialchars($membre['nom_complet']); ?>
        </div>

        <div class="warning-box">
            <strong>⚠️ ATTENTION : Cette action est IRRÉVERSIBLE !</strong>
            <p>La suppression de ce membre entraînera la suppression définitive de :</p>
            <ul>
                <li>Toutes les informations personnelles</li>
                <li>La pratique religieuse</li>
                <li>Les exigences religieuses</li>
                <li>Les compétences enregistrées</li>
                <li>Les responsabilités assumées</li>
                <li>Les références</li>
                <li>Le consentement</li>
                <li>La photo (si présente)</li>
            </ul>
            <p style="margin-top: 12px; font-weight: 600;">Êtes-vous absolument certain de vouloir continuer ?</p>
        </div>

        <form method="POST">
            <input type="hidden" name="confirm_delete" value="1">
            <input type="hidden" name="id_membre" value="<?php echo $id_membre; ?>">
            
            <div class="button-group">
                <a href="membres.php" class="btn btn-cancel">Non, annuler</a>
                <button type="submit" class="btn btn-delete">Oui, supprimer définitivement</button>
            </div>
        </form>
    </div>

    <script>
        // Theme management
        (function(){
            var saved = null;
            try { saved = localStorage.getItem('theme'); } catch(e) {}
            if (saved === 'dark') { document.body.setAttribute('data-theme', 'dark'); }
        })();
    </script>
</body>
</html>
<?php
    exit();
}

// Traitement de la suppression (POST request)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete'])) {
    $id_membre = isset($_POST['id_membre']) ? (int)$_POST['id_membre'] : 0;
    
    if ($id_membre <= 0) {
        header('Location: membres.php?error=id_invalide');
        exit();
    }

    $mysqli->begin_transaction();
    
    try {
        // Récupérer le chemin de la photo avant suppression
        $sql = "SELECT photo FROM membres WHERE id_membre = ?";
        $stmt = $mysqli->prepare($sql);
        $stmt->bind_param('i', $id_membre);
        $stmt->execute();
        $result = $stmt->get_result();
        $membre = $result->fetch_assoc();
        $stmt->close();

        if (!$membre) {
            throw new Exception("Membre introuvable");
        }

        // Supprimer dans l'ordre (les clés étrangères avec CASCADE le font automatiquement)
        // Mais on le fait manuellement pour être sûr et pour le logging
        
        $tables = [
            'membres_competences',
            'responsabilites',
            '`references`',
            'pratique_religieuse',
            'exigences_religieuses',
            'consentements'
        ];

        foreach ($tables as $table) {
            $sql = "DELETE FROM $table WHERE id_membre = ?";
            $stmt = $mysqli->prepare($sql);
            $stmt->bind_param('i', $id_membre);
            $stmt->execute();
            $stmt->close();
        }

        // Supprimer le membre lui-même
        $sql = "DELETE FROM membres WHERE id_membre = ?";
        $stmt = $mysqli->prepare($sql);
        $stmt->bind_param('i', $id_membre);
        $stmt->execute();
        $stmt->close();

        // Supprimer la photo physique si elle existe
        if (!empty($membre['photo']) && file_exists($membre['photo'])) {
            @unlink($membre['photo']);
        }

        $mysqli->commit();
        
        // Redirection avec message de succès
        header('Location: membres.php?success=suppression_reussie');
        exit();
        
    } catch (Exception $e) {
        $mysqli->rollback();
        header('Location: membres.php?error=suppression_echouee&message=' . urlencode($e->getMessage()));
        exit();
    }
}
?>