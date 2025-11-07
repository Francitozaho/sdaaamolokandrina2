<?php
/**
 * FICHIER 1: edit_membre.php
 * Page de modification d'un membre
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require __DIR__ . '/config.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}

$id_membre = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id_membre <= 0) {
    header('Location: membres.php');
    exit();
}

// Récupérer les données du membre
$sql = "SELECT * FROM membres WHERE id_membre = ?";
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

// Récupérer les autres données
$pratique = $mysqli->query("SELECT * FROM pratique_religieuse WHERE id_membre = $id_membre")->fetch_assoc();
$exigences = $mysqli->query("SELECT * FROM exigences_religieuses WHERE id_membre = $id_membre")->fetch_assoc();
$consentement = $mysqli->query("SELECT * FROM consentements WHERE id_membre = $id_membre")->fetch_assoc();

// Récupérer les compétences du membre
$competences_membre = [];
$sql = "SELECT id_competence, niveau, note_auto_evaluation FROM membres_competences WHERE id_membre = ?";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param('i', $id_membre);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $competences_membre[$row['id_competence']] = $row;
}
$stmt->close();

// Récupérer les responsabilités
$responsabilites = [];
$sql = "SELECT * FROM responsabilites WHERE id_membre = ? ORDER BY annee_debut DESC";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param('i', $id_membre);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $responsabilites[] = $row;
}
$stmt->close();

// Récupérer les références
$references = [];
$sql = "SELECT * FROM `references` WHERE id_membre = ? ORDER BY date_ajout DESC";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param('i', $id_membre);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $references[] = $row;
}
$stmt->close();

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    $mysqli->begin_transaction();
    
    try {
        // Mise à jour des informations de base
        $sql = "UPDATE membres SET 
                nom_complet = ?, date_naissance = ?, annee_bapteme = ?, 
                souvenir_date_bapteme = ?, date_exacte_bapteme = ?, sexe = ?,
                adresse = ?, telephone = ?, email = ?, eglise_actuelle = ?,
                eglise_precedente = ?, statut = ?
                WHERE id_membre = ?";
        
        $stmt = $mysqli->prepare($sql);
        $date_bapteme = !empty($_POST['date_exacte_bapteme']) ? $_POST['date_exacte_bapteme'] : null;
        
        $stmt->bind_param('ssisssssssssi',
            $_POST['nom_complet'],
            $_POST['date_naissance'],
            $_POST['annee_bapteme'],
            $_POST['souvenir_date_bapteme'],
            $date_bapteme,
            $_POST['sexe'],
            $_POST['adresse'],
            $_POST['telephone'],
            $_POST['email'],
            $_POST['eglise_actuelle'],
            $_POST['eglise_precedente'],
            $_POST['statut'],
            $id_membre
        );
        $stmt->execute();
        $stmt->close();

        // Mise à jour de la pratique religieuse
        $sql = "UPDATE pratique_religieuse SET 
                mercredi_soir = ?, vendredi_soir = ?, samedi_matin = ?, samedi_soir = ?
                WHERE id_membre = ?";
        $stmt = $mysqli->prepare($sql);
        $stmt->bind_param('ssssi',
            $_POST['mercredi_soir'],
            $_POST['vendredi_soir'],
            $_POST['samedi_matin'],
            $_POST['samedi_soir'],
            $id_membre
        );
        $stmt->execute();
        $stmt->close();

        // Mise à jour des exigences religieuses
        $sql = "UPDATE exigences_religieuses SET 
                actif_vie_religieuse = ?, conformite_principes = ?, 
                disponible_2026 = ?, facilement_joignable = ?, observations = ?
                WHERE id_membre = ?";
        $stmt = $mysqli->prepare($sql);
        $stmt->bind_param('sssssi',
            $_POST['actif_vie_religieuse'],
            $_POST['conformite_principes'],
            $_POST['disponible_2026'],
            $_POST['facilement_joignable'],
            $_POST['observations'],
            $id_membre
        );
        $stmt->execute();
        $stmt->close();

        // Mise à jour du consentement
        $sql = "UPDATE consentements SET consentement = ? WHERE id_membre = ?";
        $stmt = $mysqli->prepare($sql);
        $stmt->bind_param('si', $_POST['consentement'], $id_membre);
        $stmt->execute();
        $stmt->close();

        // Mise à jour des compétences
        $mysqli->query("DELETE FROM membres_competences WHERE id_membre = $id_membre");
        
        if (!empty($_POST['competences'])) {
            $sql = "INSERT INTO membres_competences (id_membre, id_competence, niveau, note_auto_evaluation) 
                    VALUES (?, ?, ?, ?)";
            $stmt = $mysqli->prepare($sql);
            
            foreach ($_POST['competences'] as $id_comp) {
                $niveau = $_POST['niveau_' . $id_comp] ?? 'Intermédiaire';
                $note = !empty($_POST['note_' . $id_comp]) ? (int)$_POST['note_' . $id_comp] : null;
                $stmt->bind_param('iisi', $id_membre, $id_comp, $niveau, $note);
                $stmt->execute();
            }
            $stmt->close();
        }

        $mysqli->commit();
        header('Location: membres.php?success=modification_reussie&id=' . $id_membre);
        exit();
        
    } catch (Exception $e) {
        $mysqli->rollback();
        $error = "Erreur lors de la modification: " . $e->getMessage();
    }
}

// Récupérer toutes les compétences disponibles
$competences_disponibles = [];
$result = $mysqli->query("SELECT * FROM competences ORDER BY categorie, nom_competence_fr");
while ($row = $result->fetch_assoc()) {
    $competences_disponibles[] = $row;
}

// Récupérer tous les postes
$postes_disponibles = [];
$result = $mysqli->query("SELECT * FROM postes WHERE actif = 'Oui' ORDER BY categorie, nom_poste_fr");
while ($row = $result->fetch_assoc()) {
    $postes_disponibles[] = $row;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Modifier - <?php echo htmlspecialchars($membre['nom_complet']); ?></title>
    <link rel="stylesheet" href="assets/styles.css">
    <style>
        .edit-form {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .form-section {
            background: white;
            padding: 24px;
            margin-bottom: 24px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        body[data-theme="dark"] .form-section {
            background: rgba(30, 41, 59, 0.95);
        }
        
        .form-section h3 {
            margin-top: 0;
            color: #4f46e5;
            border-bottom: 2px solid #4f46e5;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }
        
        body[data-theme="dark"] .form-section h3 {
            color: #818cf8;
            border-bottom-color: #818cf8;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        
        .form-group label {
            font-weight: 600;
            color: #374151;
        }
        
        body[data-theme="dark"] .form-group label {
            color: #e2e8f0;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 10px 12px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 1em;
        }
        
        body[data-theme="dark"] .form-group input,
        body[data-theme="dark"] .form-group select,
        body[data-theme="dark"] .form-group textarea {
            background: #1e293b;
            border-color: #475569;
            color: #e2e8f0;
        }
        
        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }
        
        .checkbox-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 12px;
        }
        
        .checkbox-item {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            padding: 8px;
            border-radius: 6px;
            background: rgba(0,0,0,0.02);
        }
        
        body[data-theme="dark"] .checkbox-item {
            background: rgba(255,255,255,0.05);
        }
        
        .checkbox-item input[type="checkbox"] {
            margin-top: 4px;
        }
        
        .competence-details {
            display: none;
            margin-top: 8px;
            padding-left: 28px;
            gap: 8px;
        }
        
        .competence-details.active {
            display: flex;
            flex-direction: column;
        }
        
        .button-group {
            display: flex;
            gap: 12px;
            justify-content: flex-end;
            margin-top: 24px;
        }
        
        .btn {
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: #4f46e5;
            color: white;
        }
        
        .btn-primary:hover {
            background: #4338ca;
        }
        
        .btn-secondary {
            background: #6b7280;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #4b5563;
        }
        
        .btn-danger {
            background: #ef4444;
            color: white;
        }
        
        .btn-danger:hover {
            background: #dc2626;
        }
        
        .alert {
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }
        
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #6ee7b7;
        }
        
        @media (max-width: 767px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .button-group {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <nav class="nav">
        <div class="logo">SDA Ambolokandrina</div>
        <div style="display:flex; gap:10px; align-items:center;">
            <a href="membres.php">← Retour à la liste</a>
            <a href="dashboard.php">Dashboard</a>
        </div>
    </nav>

    <div class="edit-form">
        <h1>Modifier le membre: <?php echo htmlspecialchars($membre['nom_complet']); ?></h1>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="update">
            
            <!-- Informations de base -->
            <div class="form-section">
                <h3>Informations de base</h3>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="nom_complet">Nom complet *</label>
                        <input type="text" id="nom_complet" name="nom_complet" 
                               value="<?php echo htmlspecialchars($membre['nom_complet']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="sexe">Sexe *</label>
                        <select id="sexe" name="sexe" required>
                            <option value="Homme" <?php echo $membre['sexe'] === 'Homme' ? 'selected' : ''; ?>>Homme</option>
                            <option value="Femme" <?php echo $membre['sexe'] === 'Femme' ? 'selected' : ''; ?>>Femme</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="date_naissance">Date de naissance *</label>
                        <input type="date" id="date_naissance" name="date_naissance" 
                               value="<?php echo htmlspecialchars($membre['date_naissance']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="telephone">Téléphone</label>
                        <input type="tel" id="telephone" name="telephone" 
                               value="<?php echo htmlspecialchars($membre['telephone'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" 
                               value="<?php echo htmlspecialchars($membre['email'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="statut">Statut *</label>
                        <select id="statut" name="statut" required>
                            <option value="Actif" <?php echo $membre['statut'] === 'Actif' ? 'selected' : ''; ?>>Actif</option>
                            <option value="Inactif" <?php echo $membre['statut'] === 'Inactif' ? 'selected' : ''; ?>>Inactif</option>
                            <option value="Transfere" <?php echo $membre['statut'] === 'Transfere' ? 'selected' : ''; ?>>Transféré</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-grid" style="margin-top: 20px;">
                    <div class="form-group" style="grid-column: 1 / -1;">
                        <label for="adresse">Adresse</label>
                        <textarea id="adresse" name="adresse"><?php echo htmlspecialchars($membre['adresse'] ?? ''); ?></textarea>
                    </div>
                </div>
            </div>

            <!-- Informations religieuses -->
            <div class="form-section">
                <h3>Informations religieuses</h3>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="annee_bapteme">Année de baptême *</label>
                        <input type="number" id="annee_bapteme" name="annee_bapteme" 
                               value="<?php echo htmlspecialchars($membre['annee_bapteme']); ?>" 
                               min="1900" max="<?php echo date('Y'); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="souvenir_date_bapteme">Se souvient de la date exacte ?</label>
                        <select id="souvenir_date_bapteme" name="souvenir_date_bapteme">
                            <option value="Oui" <?php echo $membre['souvenir_date_bapteme'] === 'Oui' ? 'selected' : ''; ?>>Oui</option>
                            <option value="Non" <?php echo $membre['souvenir_date_bapteme'] === 'Non' ? 'selected' : ''; ?>>Non</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="date_exacte_bapteme">Date exacte de baptême</label>
                        <input type="date" id="date_exacte_bapteme" name="date_exacte_bapteme" 
                               value="<?php echo htmlspecialchars($membre['date_exacte_bapteme'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="eglise_actuelle">Église actuelle *</label>
                        <input type="text" id="eglise_actuelle" name="eglise_actuelle" 
                               value="<?php echo htmlspecialchars($membre['eglise_actuelle']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="eglise_precedente">Église précédente</label>
                        <input type="text" id="eglise_precedente" name="eglise_precedente" 
                               value="<?php echo htmlspecialchars($membre['eglise_precedente'] ?? ''); ?>">
                    </div>
                </div>
            </div>

            <!-- Pratique religieuse -->
            <div class="form-section">
                <h3>Pratique religieuse</h3>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="mercredi_soir">Mercredi soir</label>
                        <select id="mercredi_soir" name="mercredi_soir">
                            <option value="Fréquente" <?php echo ($pratique['mercredi_soir'] ?? '') === 'Fréquente' ? 'selected' : ''; ?>>Fréquente</option>
                            <option value="Régulièrement" <?php echo ($pratique['mercredi_soir'] ?? '') === 'Régulièrement' ? 'selected' : ''; ?>>Régulièrement</option>
                            <option value="Rarement" <?php echo ($pratique['mercredi_soir'] ?? '') === 'Rarement' ? 'selected' : ''; ?>>Rarement</option>
                            <option value="N'y va jamais" <?php echo ($pratique['mercredi_soir'] ?? '') === "N'y va jamais" ? 'selected' : ''; ?>>N'y va jamais</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="vendredi_soir">Vendredi soir</label>
                        <select id="vendredi_soir" name="vendredi_soir">
                            <option value="Fréquente" <?php echo ($pratique['vendredi_soir'] ?? '') === 'Fréquente' ? 'selected' : ''; ?>>Fréquente</option>
                            <option value="Régulièrement" <?php echo ($pratique['vendredi_soir'] ?? '') === 'Régulièrement' ? 'selected' : ''; ?>>Régulièrement</option>
                            <option value="Rarement" <?php echo ($pratique['vendredi_soir'] ?? '') === 'Rarement' ? 'selected' : ''; ?>>Rarement</option>
                            <option value="N'y va jamais" <?php echo ($pratique['vendredi_soir'] ?? '') === "N'y va jamais" ? 'selected' : ''; ?>>N'y va jamais</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="samedi_matin">Samedi matin</label>
                        <select id="samedi_matin" name="samedi_matin">
                            <option value="Fréquente" <?php echo ($pratique['samedi_matin'] ?? '') === 'Fréquente' ? 'selected' : ''; ?>>Fréquente</option>
                            <option value="Régulièrement" <?php echo ($pratique['samedi_matin'] ?? '') === 'Régulièrement' ? 'selected' : ''; ?>>Régulièrement</option>
                            <option value="Rarement" <?php echo ($pratique['samedi_matin'] ?? '') === 'Rarement' ? 'selected' : ''; ?>>Rarement</option>
                            <option value="N'y va jamais" <?php echo ($pratique['samedi_matin'] ?? '') === "N'y va jamais" ? 'selected' : ''; ?>>N'y va jamais</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="samedi_soir">Samedi soir</label>
                        <select id="samedi_soir" name="samedi_soir">
                            <option value="Fréquente" <?php echo ($pratique['samedi_soir'] ?? '') === 'Fréquente' ? 'selected' : ''; ?>>Fréquente</option>
                            <option value="Régulièrement" <?php echo ($pratique['samedi_soir'] ?? '') === 'Régulièrement' ? 'selected' : ''; ?>>Régulièrement</option>
                            <option value="Rarement" <?php echo ($pratique['samedi_soir'] ?? '') === 'Rarement' ? 'selected' : ''; ?>>Rarement</option>
                            <option value="N'y va jamais" <?php echo ($pratique['samedi_soir'] ?? '') === "N'y va jamais" ? 'selected' : ''; ?>>N'y va jamais</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Exigences religieuses -->
            <div class="form-section">
                <h3>Exigences religieuses</h3>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="actif_vie_religieuse">Actif dans la vie religieuse</label>
                        <select id="actif_vie_religieuse" name="actif_vie_religieuse">
                            <option value="Oui" <?php echo ($exigences['actif_vie_religieuse'] ?? '') === 'Oui' ? 'selected' : ''; ?>>Oui</option>
                            <option value="Non" <?php echo ($exigences['actif_vie_religieuse'] ?? '') === 'Non' ? 'selected' : ''; ?>>Non</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="conformite_principes">Conformité aux principes</label>
                        <select id="conformite_principes" name="conformite_principes">
                            <option value="Oui" <?php echo ($exigences['conformite_principes'] ?? '') === 'Oui' ? 'selected' : ''; ?>>Oui</option>
                            <option value="Non" <?php echo ($exigences['conformite_principes'] ?? '') === 'Non' ? 'selected' : ''; ?>>Non</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="disponible_2026">Disponible en 2026</label>
                        <select id="disponible_2026" name="disponible_2026">
                            <option value="Oui" <?php echo ($exigences['disponible_2026'] ?? '') === 'Oui' ? 'selected' : ''; ?>>Oui</option>
                            <option value="Non" <?php echo ($exigences['disponible_2026'] ?? '') === 'Non' ? 'selected' : ''; ?>>Non</option>
                            <option value="Je ne sais pas" <?php echo ($exigences['disponible_2026'] ?? '') === 'Je ne sais pas' ? 'selected' : ''; ?>>Je ne sais pas</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="facilement_joignable">Facilement joignable</label>
                        <select id="facilement_joignable" name="facilement_joignable">
                            <option value="Oui" <?php echo ($exigences['facilement_joignable'] ?? '') === 'Oui' ? 'selected' : ''; ?>>Oui</option>
                            <option value="Non" <?php echo ($exigences['facilement_joignable'] ?? '') === 'Non' ? 'selected' : ''; ?>>Non</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group" style="margin-top: 20px;">
                    <label for="observations">Observations</label>
                    <textarea id="observations" name="observations"><?php echo htmlspecialchars($exigences['observations'] ?? ''); ?></textarea>
                </div>
            </div>

            <!-- Compétences -->
            <div class="form-section">
                <h3>Compétences</h3>
                <div class="checkbox-grid">
                    <?php foreach ($competences_disponibles as $comp): 
                        $est_selectionnee = isset($competences_membre[$comp['id_competence']]);
                        $niveau_actuel = $est_selectionnee ? $competences_membre[$comp['id_competence']]['niveau'] : 'Intermédiaire';
                        $note_actuelle = $est_selectionnee ? $competences_membre[$comp['id_competence']]['note_auto_evaluation'] : '';
                    ?>
                        <div class="checkbox-item">
                            <div style="flex: 1;">
                                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                                    <input type="checkbox" 
                                           name="competences[]" 
                                           value="<?php echo $comp['id_competence']; ?>"
                                           <?php echo $est_selectionnee ? 'checked' : ''; ?>
                                           onchange="toggleCompetenceDetails(this, <?php echo $comp['id_competence']; ?>)">
                                    <span><?php echo htmlspecialchars($comp['nom_competence_fr']); ?></span>
                                </label>
                                
                                <div id="details_<?php echo $comp['id_competence']; ?>" 
                                     class="competence-details <?php echo $est_selectionnee ? 'active' : ''; ?>">
                                    <select name="niveau_<?php echo $comp['id_competence']; ?>" style="font-size: 0.9em;">
                                        <option value="Débutant" <?php echo $niveau_actuel === 'Débutant' ? 'selected' : ''; ?>>Débutant</option>
                                        <option value="Intermédiaire" <?php echo $niveau_actuel === 'Intermédiaire' ? 'selected' : ''; ?>>Intermédiaire</option>
                                        <option value="Avancé" <?php echo $niveau_actuel === 'Avancé' ? 'selected' : ''; ?>>Avancé</option>
                                        <option value="Expert" <?php echo $niveau_actuel === 'Expert' ? 'selected' : ''; ?>>Expert</option>
                                    </select>
                                    
                                    <input type="number" 
                                           name="note_<?php echo $comp['id_competence']; ?>" 
                                           placeholder="Note (1-10)"
                                           value="<?php echo htmlspecialchars($note_actuelle); ?>"
                                           min="1" max="10"
                                           style="font-size: 0.9em;">
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Consentement -->
            <div class="form-section">
                <h3>Consentement</h3>
                <div class="form-group">
                    <label for="consentement">Consentement pour l'utilisation des données</label>
                    <select id="consentement" name="consentement">
                        <option value="Accepté" <?php echo ($consentement['consentement'] ?? '') === 'Accepté' ? 'selected' : ''; ?>>Accepté</option>
                        <option value="Refusé" <?php echo ($consentement['consentement'] ?? '') === 'Refusé' ? 'selected' : ''; ?>>Refusé</option>
                    </select>
                </div>
            </div>

            <!-- Boutons d'action -->
            <div class="button-group">
                <a href="membres.php" class="btn btn-secondary">Annuler</a>
                <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
            </div>
        </form>
    </div>

    <script>
        function toggleCompetenceDetails(checkbox, id) {
            const details = document.getElementById('details_' + id);
            if (checkbox.checked) {
                details.classList.add('active');
            } else {
                details.classList.remove('active');
            }
        }

        // Theme management
        (function(){
            var saved = null;
            try { saved = localStorage.getItem('theme'); } catch(e) {}
            if (saved === 'dark') { document.body.setAttribute('data-theme', 'dark'); }
            else if (!saved) {
                var prefersDark = false;
                try { prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches; } catch(e) {}
                if (prefersDark) document.body.setAttribute('data-theme','dark');
            }
        })();
    </script>
</body>
</html>