<?php
require __DIR__ . '/config.php';
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Fetch all statistics
function fetch_dashboard_stats($mysqli) {
	$stats = [];
	
	// Total membres actifs
	$res = $mysqli->query("SELECT COUNT(*) as total FROM membres WHERE statut = 'Actif'");
	$stats['total_membres'] = $res ? $res->fetch_assoc()['total'] : 0;
	
	// Membres disponibles 2026
	$res = $mysqli->query("SELECT COUNT(*) as total FROM exigences_religieuses er JOIN membres m ON er.id_membre = m.id_membre WHERE m.statut = 'Actif' AND er.disponible_2026 = 'Oui'");
	$stats['disponibles_2026'] = $res ? $res->fetch_assoc()['total'] : 0;
	
	// Membres avec score assiduité >= 16
	$res = $mysqli->query("SELECT COUNT(*) as total FROM pratique_religieuse pr JOIN membres m ON pr.id_membre = m.id_membre WHERE m.statut = 'Actif' AND pr.score_assiduite >= 16");
	$stats['assidus'] = $res ? $res->fetch_assoc()['total'] : 0;
	
	// Moyenne ancienneté baptême
	$res = $mysqli->query("SELECT AVG(anciennete_bapteme) as moyenne FROM membres WHERE statut = 'Actif' AND anciennete_bapteme IS NOT NULL");
	$stats['moyenne_anciennete'] = $res ? round($res->fetch_assoc()['moyenne'], 1) : 0;
	
	// Top compétences
	$res = $mysqli->query("SELECT c.nom_competence_fr, COUNT(*) as nb_membres FROM membres_competences mc JOIN competences c ON mc.id_competence = c.id_competence JOIN membres m ON mc.id_membre = m.id_membre WHERE m.statut = 'Actif' GROUP BY c.id_competence ORDER BY nb_membres DESC LIMIT 10");
	$stats['top_competences'] = [];
	if ($res) {
		while ($row = $res->fetch_assoc()) {
			$stats['top_competences'][] = $row;
		}
	}
	
	// Distribution des niveaux de compétences
	$res = $mysqli->query("SELECT mc.niveau, COUNT(*) as count FROM membres_competences mc JOIN membres m ON mc.id_membre = m.id_membre WHERE m.statut = 'Actif' GROUP BY mc.niveau");
	$stats['niveaux_competences'] = [];
	if ($res) {
		while ($row = $res->fetch_assoc()) {
			$stats['niveaux_competences'][] = $row;
		}
	}
	
	// Distribution par score d'assiduité
	$res = $mysqli->query("SELECT pr.score_assiduite, COUNT(*) as count FROM pratique_religieuse pr JOIN membres m ON pr.id_membre = m.id_membre WHERE m.statut = 'Actif' AND pr.score_assiduite IS NOT NULL GROUP BY pr.score_assiduite ORDER BY pr.score_assiduite");
	$stats['distribution_assiduite'] = [];
	if ($res) {
		while ($row = $res->fetch_assoc()) {
			$stats['distribution_assiduite'][] = $row;
		}
	}
	
	// Membres par ancienneté
	$res = $mysqli->query("SELECT CASE WHEN anciennete_bapteme < 5 THEN '0-5 ans' WHEN anciennete_bapteme < 10 THEN '5-10 ans' WHEN anciennete_bapteme < 20 THEN '10-20 ans' ELSE '20+ ans' END as tranche, COUNT(*) as count FROM membres WHERE statut = 'Actif' AND anciennete_bapteme IS NOT NULL GROUP BY tranche");
	$stats['distribution_anciennete'] = [];
	if ($res) {
		while ($row = $res->fetch_assoc()) {
			$stats['distribution_anciennete'][] = $row;
		}
	}
	
	return $stats;
}

// Fetch membres filtrés
function fetch_filtered_membres($mysqli, $filters = []) {
	$where = ["m.statut = 'Actif'"];
	
	if (!empty($filters['anciennete_min'])) {
		$where[] = "m.anciennete_bapteme >= " . (int)$filters['anciennete_min'];
	}
	if (!empty($filters['assiduite_min'])) {
		$where[] = "pr.score_assiduite >= " . (int)$filters['assiduite_min'];
	}
	if (!empty($filters['disponible_2026'])) {
		$where[] = "er.disponible_2026 = 'Oui'";
	}
	
	$sql = "SELECT m.id_membre, m.nom_complet, m.telephone, m.email, m.anciennete_bapteme, 
			pr.score_assiduite, er.disponible_2026,
			GROUP_CONCAT(DISTINCT c.nom_competence_fr SEPARATOR ', ') as competences
			FROM membres m
			LEFT JOIN pratique_religieuse pr ON m.id_membre = pr.id_membre
			LEFT JOIN exigences_religieuses er ON m.id_membre = er.id_membre
			LEFT JOIN membres_competences mc ON m.id_membre = mc.id_membre
			LEFT JOIN competences c ON mc.id_competence = c.id_competence
			WHERE " . implode(' AND ', $where) . "
			GROUP BY m.id_membre
			ORDER BY pr.score_assiduite DESC, m.anciennete_bapteme DESC";
	
	$res = $mysqli->query($sql);
	$membres = [];
	if ($res) {
		while ($row = $res->fetch_assoc()) {
			$membres[] = $row;
		}
	}
	return $membres;
}

// Fetch membres pour modal avec photos
function fetch_membres_for_modal($mysqli, $type = 'disponibles_2026') {
	$sql = "";
	
	switch($type) {
		case 'disponibles_2026':
			$sql = "SELECT m.id_membre, m.nom_complet, m.photo, m.telephone, m.email, 
					pr.score_assiduite, m.anciennete_bapteme
					FROM membres m
					LEFT JOIN exigences_religieuses er ON m.id_membre = er.id_membre
					LEFT JOIN pratique_religieuse pr ON m.id_membre = pr.id_membre
					WHERE m.statut = 'Actif' AND er.disponible_2026 = 'Oui'
					ORDER BY m.nom_complet";
			break;
		
		case 'assidus':
			$sql = "SELECT m.id_membre, m.nom_complet, m.photo, m.telephone, m.email, 
					pr.score_assiduite, m.anciennete_bapteme
					FROM membres m
					JOIN pratique_religieuse pr ON m.id_membre = pr.id_membre
					WHERE m.statut = 'Actif' AND pr.score_assiduite >= 16
					ORDER BY pr.score_assiduite DESC, m.nom_complet";
			break;
		
		case 'anciens':
			$sql = "SELECT m.id_membre, m.nom_complet, m.photo, m.telephone, m.email, 
					pr.score_assiduite, m.anciennete_bapteme
					FROM membres m
					LEFT JOIN pratique_religieuse pr ON m.id_membre = pr.id_membre
					WHERE m.statut = 'Actif' AND m.anciennete_bapteme IS NOT NULL
					ORDER BY m.anciennete_bapteme DESC, m.nom_complet
					LIMIT 50";
			break;
	}
	
	$res = $mysqli->query($sql);
	$membres = [];
	if ($res) {
		while ($row = $res->fetch_assoc()) {
			$membres[] = $row;
		}
	}
	return $membres;
}

$stats = fetch_dashboard_stats($mysqli);

// Handle AJAX requests for modal data
if (isset($_GET['ajax']) && isset($_GET['type'])) {
	header('Content-Type: application/json');
	$membres = fetch_membres_for_modal($mysqli, $_GET['type']);
	echo json_encode($membres);
	exit;
}

// Handle filter requests
$filtered_membres = [];
if (isset($_GET['filter'])) {
	$filters = [
		'anciennete_min' => $_GET['anciennete'] ?? null,
		'assiduite_min' => $_GET['assiduite'] ?? null,
		'disponible_2026' => $_GET['disponible'] ?? null
	];
	$filtered_membres = fetch_filtered_membres($mysqli, $filters);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Dashboard - SDA Ambolakandrina</title>
	<link rel="stylesheet" href="assets/styles.css">
	<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css">
	<style>
		* { box-sizing: border-box; }
		
		body {
			margin: 0;
			font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
			/* background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); */
            background: linear-gradient(135deg, 
                #0a0e27 0%, 
                #1a2456 20%,
                #2d4a8e 40%,
                #1e3c72 60%,
                #0f1923 80%,
                #1a1a2e 100%);
			min-height: 100vh;
			color: #1a202c;
			box-shadow: 0 10px 40px rgba(0, 0, 0, 0.5);
            animation: fadeInUp 1s ease 0.6s backwards;

		}

         @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        @keyframes float {
            0%, 100% { transform: translateY(0) scale(1); }
            50% { transform: translateY(-40px) scale(1.1); }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes sparkle {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        @keyframes goldShine {
            0%, 100% { filter: brightness(1); }
            50% { filter: brightness(1.3); }
        }

        @keyframes shimmer {
            0% { transform: translate(-50%, -50%) rotate(0deg); }
            100% { transform: translate(-50%, -50%) rotate(360deg); }
        }

		.dashboard-container {
			max-width: 1400px;
			margin: 0 auto;
			padding: 20px;
		}

		.dashboard-header {
			background: rgba(178, 168, 168, 0.72);
			backdrop-filter: blur(60px);
			border-radius: 50px;
            border: 7px solid rgba(255, 255, 255, 0.49);
			padding: 30px;
			margin-bottom: 30px;
			box-shadow: 0 10px 40px rgba(0, 0, 0, 0.5);
		}

		.dashboard-header h1 {
			margin: 0 0 10px 0;
			font-size: 2.5em;
			font-weight: 800;
			background: linear-gradient(135deg, #3a3f57ff 0%, #3e1af5ff 100%);
			-webkit-background-clip: text;
			-webkit-text-fill-color: transparent;
			background-clip: text;
			box-shadow: 0 10px 40px rgba(0, 0, 0, 0.5);
            text-align: center;
            border-radius: 60px;
		}
        .dashboard-header p {
			font-size: 1rem;
            color: black;
        }

		.dashboard-nav {
			display: flex;
			gap: 15px;
			margin-top: 20px;
			flex-wrap: wrap;
		}

		.nav-btn {
			padding: 12px 24px;
			border-radius: 30px;
			text-decoration: none;
			font-weight: 600;
			transition: all 0.3s ease;
			border: 2px solid transparent;
		}

		.nav-btn.primary {
			background: linear-gradient(135deg, #424348ff 0%, #1c2aa8ff 100%);
			color: white;
		}

		.nav-btn.secondary {
			background: rgba(38, 49, 101, 0.89);
			color: #a6b2e6ff;
		}

		.nav-btn:hover {
			transform: translateY(-2px);
			box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
		}

		.stats-grid {
			display: grid;
			grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
			gap: 20px;
			margin-bottom: 30px;
		}

		.stat-card {
			background: linear-gradient(135deg, #292a2cff 0%, #0c1883cd 100%);
			backdrop-filter: blur(20px);
			border-radius: 50px;
			padding: 25px;
			box-shadow: 0 10px 40px rgba(0, 0, 0, 0.81);
			transition: all 0.3s ease;
			position: relative;
			overflow: hidden;
		}

		.stat-card::before {
			content: '';
			position: absolute;
			top: 0;
			left: 0;
			right: 0;
			height: 4px;
			background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
		}

		.stat-card:hover {
			transform: translateY(-5px);
			box-shadow: 0 15px 50px rgba(0, 0, 0, 0.15);
		}

		.stat-card.clickable {
			cursor: pointer;
		}

		.stat-card.clickable:active {
			transform: translateY(-3px);
		}

		.stat-icon {
			width: 60px;
			height: 60px;
			border-radius: 15px;
			display: flex;
			align-items: center;
			justify-content: center;
			font-size: 28px;
			margin-bottom: 15px;
		}

		.stat-icon.purple { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
		.stat-icon.blue { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
		.stat-icon.green { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); }
		.stat-icon.orange { background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); }

		.stat-value {
			font-size: 2.5em;
			font-weight: 800;
			margin: 10px 0 5px 0;
			background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
			-webkit-background-clip: text;
			-webkit-text-fill-color: transparent;
			background-clip: text;
		}

		.stat-label {
			color: #718096;
			font-size: 0.95em;
			font-weight: 500;
		}

		.charts-grid {
			display: grid;
			grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
			gap: 25px;
			margin-bottom: 30px;
		}

		.chart-card {
			background: rgba(255, 255, 255, 0.95);
			backdrop-filter: blur(10px);
			border-radius: 50px;
			padding: 25px;
			box-shadow: 0 10px 40px rgba(0, 0, 0, 0.42);
		}

		.chart-title {
			font-size: 1.3em;
			font-weight: 700;
			margin-bottom: 20px;
			color: #2d3748;
		}

		.filter-section {
			background: rgba(255, 255, 255, 0.95);
			backdrop-filter: blur(10px);
			border-radius: 20px;
			padding: 25px;
			margin-bottom: 30px;
			box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
		}

		.filter-grid {
			display: grid;
			grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
			gap: 20px;
			margin-bottom: 20px;
		}

		.filter-item label {
			display: block;
			font-weight: 600;
			margin-bottom: 8px;
			color: #2d3748;
		}

		.filter-item input, .filter-item select {
			width: 100%;
			padding: 12px;
			border: 2px solid #e2e8f0;
			border-radius: 10px;
			font-size: 1em;
			transition: all 0.3s ease;
		}

		.filter-item input:focus, .filter-item select:focus {
			outline: none;
			border-color: #667eea;
			box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
		}

		.filter-btn {
			background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
			color: white;
			padding: 14px 30px;
			border: none;
			border-radius: 12px;
			font-weight: 600;
			font-size: 1em;
			cursor: pointer;
			transition: all 0.3s ease;
		}

		.filter-btn:hover {
			transform: translateY(-2px);
			box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
		}

		.results-table {
			background: rgba(255, 255, 255, 0.95);
			backdrop-filter: blur(10px);
			border-radius: 20px;
			padding: 25px;
			box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
			overflow-x: auto;
		}

		table {
			width: 100%;
			border-collapse: separate;
			border-spacing: 0;
		}

		th {
			background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
			color: white;
			padding: 15px;
			text-align: left;
			font-weight: 600;
			white-space: nowrap;
		}

		th:first-child { border-top-left-radius: 10px; }
		th:last-child { border-top-right-radius: 10px; }

		td {
			padding: 15px;
			border-bottom: 1px solid #e2e8f0;
		}

		tr:hover {
			background: rgba(102, 126, 234, 0.05);
		}

		.badge {
			display: inline-block;
			padding: 5px 12px;
			border-radius: 20px;
			font-size: 0.85em;
			font-weight: 600;
		}

		.badge.success {
			background: #c6f6d5;
			color: #22543d;
		}

		.badge.warning {
			background: #feebc8;
			color: #7c2d12;
		}

		.badge.info {
			background: #bee3f8;
			color: #2c5282;
		}

		@media (max-width: 768px) {
			.dashboard-header h1 {
				font-size: 1.8em;
			}

			.stats-grid {
				grid-template-columns: 1fr;
			}

			.charts-grid {
				grid-template-columns: 1fr;
			}

			.filter-grid {
				grid-template-columns: 1fr;
			}

			.stat-value {
				font-size: 2em;
			}
		}

		.loading {
			display: inline-block;
			width: 20px;
			height: 20px;
			border: 3px solid rgba(255, 255, 255, 0.3);
			border-radius: 50%;
			border-top-color: white;
			animation: spin 1s ease-in-out infinite;
		}

		@keyframes spin {
			to { transform: rotate(360deg); }
		}

		.empty-state {
			text-align: center;
			padding: 60px 20px;
			color: #718096;
		}

		.empty-state-icon {
			font-size: 4em;
			margin-bottom: 20px;
			opacity: 0.5;
		}

		canvas {
			max-height: 300px;
		}

		/* Modal Styles */
		.modal-overlay {
			position: fixed;
			top: 0;
			left: 0;
			right: 0;
			bottom: 0;
			background: rgba(0, 0, 0, 0.75);
			backdrop-filter: blur(5px);
			display: none;
			align-items: center;
			justify-content: center;
			z-index: 1000;
			padding: 20px;
			animation: fadeIn 0.3s ease;
		}

		.modal-overlay.active {
			display: flex;
		}

		@keyframes fadeIn {
			from { opacity: 0; }
			to { opacity: 1; }
		}

		.modal-content {
			background: white;
			border-radius: 24px;
			max-width: 900px;
			width: 100%;
			max-height: 85vh;
			overflow-y: auto;
			box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
			animation: slideUp 0.3s ease;
			position: relative;
		}

		@keyframes slideUp {
			from { transform: translateY(30px); opacity: 0; }
			to { transform: translateY(0); opacity: 1; }
		}

		.modal-header {
			background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
			color: white;
			padding: 25px 30px;
			border-radius: 24px 24px 0 0;
			display: flex;
			justify-content: space-between;
			align-items: center;
			position: sticky;
			top: 0;
			z-index: 10;
		}

		.modal-title {
			font-size: 1.5em;
			font-weight: 700;
			margin: 0;
		}

		.modal-close {
			background: rgba(255, 255, 255, 0.2);
			border: none;
			color: white;
			width: 40px;
			height: 40px;
			border-radius: 50%;
			font-size: 1.5em;
			cursor: pointer;
			transition: all 0.3s ease;
			display: flex;
			align-items: center;
			justify-content: center;
		}

		.modal-close:hover {
			background: rgba(255, 255, 255, 0.3);
			transform: rotate(90deg);
		}

		.modal-body {
			padding: 30px;
		}

		.members-grid {
			display: grid;
			grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
			gap: 20px;
		}

		.member-card {
			background: linear-gradient(135deg, rgba(102, 126, 234, 0.05) 0%, rgba(118, 75, 162, 0.05) 100%);
			border: 2px solid rgba(102, 126, 234, 0.1);
			border-radius: 16px;
			padding: 20px;
			transition: all 0.3s ease;
			text-align: center;
		}

		.member-card:hover {
			transform: translateY(-5px);
			box-shadow: 0 10px 30px rgba(102, 126, 234, 0.2);
			border-color: rgba(102, 126, 234, 0.3);
		}

		.member-avatar {
			width: 100px;
			height: 100px;
			border-radius: 50%;
			object-fit: cover;
			margin: 0 auto 15px;
			border: 4px solid white;
			box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
		}

		.member-avatar-placeholder {
			width: 100px;
			height: 100px;
			border-radius: 50%;
			margin: 0 auto 15px;
			background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
			display: flex;
			align-items: center;
			justify-content: center;
			font-size: 2.5em;
			color: white;
			border: 4px solid white;
			box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
		}

		.member-name {
			font-weight: 700;
			font-size: 1.1em;
			margin: 10px 0 5px;
			color: #2d3748;
		}

		.member-info {
			color: #718096;
			font-size: 0.9em;
			margin: 5px 0;
		}

		.member-badges {
			display: flex;
			gap: 8px;
			justify-content: center;
			flex-wrap: wrap;
			margin-top: 12px;
		}

		.member-badge {
			padding: 4px 10px;
			border-radius: 12px;
			font-size: 0.75em;
			font-weight: 600;
		}

		.empty-state-modal {
			text-align: center;
			padding: 40px 20px;
			color: #718096;
		}

		.empty-state-modal-icon {
			font-size: 3em;
			margin-bottom: 15px;
			opacity: 0.5;
		}

		.view-details-btn {
			background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
			color: white;
			padding: 8px 16px;
			border-radius: 8px;
			text-decoration: none;
			display: inline-block;
			margin-top: 10px;
			font-size: 0.9em;
			font-weight: 600;
			transition: all 0.3s ease;
		}

		.view-details-btn:hover {
			transform: translateY(-2px);
			box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
		}

		.stat-card-footer {
			margin-top: 15px;
			padding-top: 15px;
			border-top: 2px solid rgba(0, 0, 0, 0.05);
		}

		.view-members-link {
			color: #667eea;
			font-size: 0.9em;
			font-weight: 600;
			text-decoration: none;
			display: inline-flex;
			align-items: center;
			gap: 5px;
			transition: all 0.3s ease;
		}

		.view-members-link:hover {
			gap: 8px;
		}

		@media (max-width: 768px) {
			.members-grid {
				grid-template-columns: 1fr;
			}

			.modal-content {
				border-radius: 20px;
				max-height: 90vh;
			}

			.modal-header {
				padding: 20px;
			}

			.modal-body {
				padding: 20px;
			}

			.member-avatar, .member-avatar-placeholder {
				width: 80px;
				height: 80px;
			}
		}
	</style>
</head>
<body>
	<div class="dashboard-container">
		<div class="dashboard-header">
			<h1><i class="fa-solid fa-gauge"></i>Dashboard SDA Ambolakandrina</h1>
			<p>Statistiques et analyses des membres</p>
			<div class="dashboard-nav">
				<a href="membres.php" class="nav-btn primary"><i class="fa-solid fa-users-viewfinder"></i> Voir tous les membres</a>
				<a href="index.php" class="nav-btn secondary"><i class="fa-solid fa-user-plus"></i> Nouvelle inscription</a>
			</div>
		</div>

		<!-- Stats Cards -->
		<div class="stats-grid">
			<div class="stat-card">
				<div class="stat-icon purple"><i class="fa-solid fa-users"></i></div>
				<div class="stat-value"><?php echo number_format($stats['total_membres']); ?></div>
				<div class="stat-label">Membres actifs</div>
			</div>

			<div class="stat-card clickable" data-modal="disponibles_2026">
				<div class="stat-icon blue"><i class="fa-solid fa-calendar-days"></i></div>
				<div class="stat-value"><?php echo number_format($stats['disponibles_2026']); ?></div>
				<div class="stat-label">Disponibles 2026</div>
				<div class="stat-card-footer">
					<a href="#" class="view-members-link" onclick="event.preventDefault();">
						Voir les profils →
					</a>
				</div>
			</div>

			<div class="stat-card clickable" data-modal="assidus">
				<div class="stat-icon green"><i class="fa-solid fa-heart-circle-check"></i></div>
				<div class="stat-value"><?php echo number_format($stats['assidus']); ?></div>
				<div class="stat-label">Score assiduité ≥ 16</div>
				<div class="stat-card-footer">
					<a href="#" class="view-members-link" onclick="event.preventDefault();">
						Voir les profils →
					</a>
				</div>
			</div>

			<div class="stat-card clickable" data-modal="anciens">
				<div class="stat-icon orange"><i class="fa-solid fa-hat-cowboy"></i></div>
				<div class="stat-value"><?php echo number_format($stats['moyenne_anciennete'], 1); ?></div>
				<div class="stat-label">Ancienneté moyenne (ans)</div>
				<div class="stat-card-footer">
					<a href="#" class="view-members-link" onclick="event.preventDefault();">
						Voir les plus anciens →
					</a>
				</div>
			</div>
		</div>

		<!-- Charts -->
		<div class="charts-grid">
			<div class="chart-card">
				<div class="chart-title"><i class="fa-solid fa-chart-simple"></i> Top 10 Compétences</div>
				<canvas id="topCompetencesChart"></canvas>
			</div>

			<div class="chart-card">
				<div class="chart-title"><i class="fa-solid fa-chart-pie"></i> Distribution des niveaux</div>
				<canvas id="niveauxChart"></canvas>
			</div>

			<div class="chart-card">
				<div class="chart-title"><i class="fa-solid fa-chart-line"></i> Score d'assiduité</div>
				<canvas id="assiduitChart"></canvas>
			</div>

			<div class="chart-card">
				<div class="chart-title"><i class="fa-solid fa-hourglass-start"></i> Ancienneté de baptême</div>
				<canvas id="ancienneteChart"></canvas>
			</div>
		</div>

		<!-- Filters -->
		<div class="filter-section">
			<div class="chart-title"><i class="fa-solid fa-magnifying-glass"></i> Filtrer les membres qualifiés</div>
			<form method="GET" action="">
				<input type="hidden" name="filter" value="1">
				<div class="filter-grid">
					<div class="filter-item">
						<label>Ancienneté minimale (ans)</label>
						<input type="number" name="anciennete" min="0" placeholder="Ex: 10" value="<?php echo $_GET['anciennete'] ?? ''; ?>">
					</div>
					<div class="filter-item">
						<label>Score assiduité minimum</label>
						<input type="number" name="assiduite" min="0" max="20" placeholder="Ex: 16" value="<?php echo $_GET['assiduite'] ?? ''; ?>">
					</div>
					<div class="filter-item">
						<label>Disponible en 2026</label>
						<select name="disponible">
							<option value="">Tous</option>
							<option value="1" <?php echo (isset($_GET['disponible']) && $_GET['disponible'] == '1') ? 'selected' : ''; ?>>Oui</option>
						</select>
					</div>
				</div>
				<button type="submit" class="filter-btn"><i class="fa-solid fa-magnifying-glass"></i> Appliquer les filtres</button>
			</form>
		</div>

		<!-- Results -->
		<?php if (isset($_GET['filter'])): ?>
		<div class="results-table">
			<div class="chart-title"><i class="fa-solid fa-square-poll-horizontal"></i> Résultats de la recherche (<?php echo count($filtered_membres); ?> membres)</div>
			<?php if (count($filtered_membres) > 0): ?>
			<table>
				<thead>
					<tr>
						<th>ID</th>
						<th>Nom complet</th>
						<th>Téléphone</th>
						<th>Email</th>
						<th>Ancienneté</th>
						<th>Assiduité</th>
						<th>Dispo 2026</th>
						<th>Compétences</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($filtered_membres as $m): ?>
					<tr>
						<td><strong>#<?php echo $m['id_membre']; ?></strong></td>
						<td><?php echo htmlspecialchars($m['nom_complet']); ?></td>
						<td><?php echo htmlspecialchars($m['telephone'] ?? '-'); ?></td>
						<td><?php echo htmlspecialchars($m['email'] ?? '-'); ?></td>
						<td><span class="badge info"><?php echo $m['anciennete_bapteme'] ?? '-'; ?> ans</span></td>
						<td><span class="badge <?php echo ($m['score_assiduite'] ?? 0) >= 16 ? 'success' : 'warning'; ?>"><?php echo $m['score_assiduite'] ?? '-'; ?>/20</span></td>
						<td><span class="badge <?php echo $m['disponible_2026'] == 'Oui' ? 'success' : 'warning'; ?>"><?php echo $m['disponible_2026'] ?? '-'; ?></span></td>
						<td style="max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?php echo htmlspecialchars($m['competences'] ?? '-'); ?>"><?php echo htmlspecialchars($m['competences'] ?? '-'); ?></td>
					</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?php else: ?>
			<div class="empty-state">
				<div class="empty-state-icon"><i class="fa-brands fa-searchengin"></i></div>
				<p>Aucun membre ne correspond aux critères de filtrage.</p>
			</div>
			<?php endif; ?>
		</div>
		<?php endif; ?>
	</div>

	<!-- Modal pour afficher les profils -->
	<div id="membersModal" class="modal-overlay">
		<div class="modal-content">
			<div class="modal-header">
				<h2 class="modal-title" id="modalTitle">Membres</h2>
				<button class="modal-close" id="closeModal" aria-label="Fermer">×</button>
			</div>
			<div class="modal-body">
				<div id="modalLoading" style="text-align: center; padding: 40px;">
					<div class="loading" style="display: inline-block;"></div>
					<p style="margin-top: 15px; color: #718096;">Chargement des profils...</p>
				</div>
				<div id="modalContent" style="display: none;"></div>
			</div>
		</div>
	</div>

	<script>
		// Modal functionality
		const modal = document.getElementById('membersModal');
		const modalTitle = document.getElementById('modalTitle');
		const modalContent = document.getElementById('modalContent');
		const modalLoading = document.getElementById('modalLoading');
		const closeModal = document.getElementById('closeModal');

		const modalTitles = {
			'disponibles_2026': '📅 Membres disponibles en 2026',
			'assidus': '⭐ Membres avec score d\'assiduité ≥ 16',
			'anciens': '⛪ Membres les plus anciens (Top 50)'
		};

		// Open modal
		document.querySelectorAll('.stat-card[data-modal]').forEach(card => {
			card.addEventListener('click', function() {
				const type = this.getAttribute('data-modal');
				openModal(type);
			});
		});

		function openModal(type) {
			modal.classList.add('active');
			modalTitle.textContent = modalTitles[type] || 'Membres';
			modalContent.style.display = 'none';
			modalLoading.style.display = 'block';
			
			// Fetch data
			fetch(`?ajax=1&type=${type}`)
				.then(response => response.json())
				.then(data => {
					displayMembers(data, type);
					modalLoading.style.display = 'none';
					modalContent.style.display = 'block';
				})
				.catch(error => {
					console.error('Error:', error);
					modalContent.innerHTML = `
						<div class="empty-state-modal">
							<div class="empty-state-modal-icon">⚠️</div>
							<p>Une erreur s'est produite lors du chargement des données.</p>
						</div>
					`;
					modalLoading.style.display = 'none';
					modalContent.style.display = 'block';
				});
		}

		function displayMembers(members, type) {
			if (members.length === 0) {
				modalContent.innerHTML = `
					<div class="empty-state-modal">
						<div class="empty-state-modal-icon">👤</div>
						<p>Aucun membre trouvé.</p>
					</div>
				`;
				return;
			}

			let html = '<div class="members-grid">';
			
			members.forEach(member => {
				const initials = member.nom_complet.split(' ')
					.map(n => n[0])
					.join('')
					.toUpperCase()
					.slice(0, 2);

				html += `
					<div class="member-card">
						${member.photo ? 
							`<img src="${member.photo}" alt="${member.nom_complet}" class="member-avatar">` :
							`<div class="member-avatar-placeholder">${initials}</div>`
						}
						<div class="member-name">${member.nom_complet}</div>
						<div class="member-info">ID #${member.id_membre}</div>
						${member.telephone ? `<div class="member-info">📱 ${member.telephone}</div>` : ''}
						<div class="member-badges">
							${member.anciennete_bapteme ? 
								`<span class="member-badge badge info">${member.anciennete_bapteme} ans</span>` : ''}
							${member.score_assiduite ? 
								`<span class="member-badge badge ${member.score_assiduite >= 16 ? 'success' : 'warning'}">${member.score_assiduite}/20</span>` : ''}
						</div>
						<a href="membres.php#details_${member.id_membre}" class="view-details-btn">
							Voir détails →
						</a>
					</div>
				`;
			});
			
			html += '</div>';
			modalContent.innerHTML = html;
		}

		// Close modal
		closeModal.addEventListener('click', () => {
			modal.classList.remove('active');
		});

		modal.addEventListener('click', (e) => {
			if (e.target === modal) {
				modal.classList.remove('active');
			}
		});

		document.addEventListener('keydown', (e) => {
			if (e.key === 'Escape' && modal.classList.contains('active')) {
				modal.classList.remove('active');
			}
		});

		// Colors
		const colors = {
			purple: 'rgba(102, 126, 234, 0.8)',
			blue: 'rgba(79, 172, 254, 0.8)',
			green: 'rgba(67, 233, 123, 0.8)',
			orange: 'rgba(250, 112, 154, 0.8)',
			pink: 'rgba(254, 225, 64, 0.8)',
			gradient: ['#667eea', '#764ba2', '#4facfe', '#00f2fe', '#43e97b', '#38f9d7', '#fa709a', '#fee140']
		};

		// Top Compétences Chart
		<?php if (!empty($stats['top_competences'])): ?>
		const topCompetences = <?php echo json_encode(array_map(function($c) { return $c['nom_competence_fr']; }, $stats['top_competences'])); ?>;
		const topCompetencesData = <?php echo json_encode(array_map(function($c) { return (int)$c['nb_membres']; }, $stats['top_competences'])); ?>;

		new Chart(document.getElementById('topCompetencesChart'), {
			type: 'bar',
			data: {
				labels: topCompetences,
				datasets: [{
					label: 'Nombre de membres',
					data: topCompetencesData,
					backgroundColor: colors.gradient,
					borderRadius: 8
				}]
			},
			options: {
				responsive: true,
				maintainAspectRatio: true,
				plugins: {
					legend: { display: false }
				},
				scales: {
					y: { beginAtZero: true, ticks: { precision: 0 } }
				}
			}
		});
		<?php endif; ?>

		// Niveaux Chart
		<?php if (!empty($stats['niveaux_competences'])): ?>
		const niveauxLabels = <?php echo json_encode(array_map(function($n) { return $n['niveau'] ?: 'Non spécifié'; }, $stats['niveaux_competences'])); ?>;
		const niveauxData = <?php echo json_encode(array_map(function($n) { return (int)$n['count']; }, $stats['niveaux_competences'])); ?>;

		new Chart(document.getElementById('niveauxChart'), {
			type: 'doughnut',
			data: {
				labels: niveauxLabels,
				datasets: [{
					data: niveauxData,
					backgroundColor: colors.gradient,
					borderWidth: 2,
					borderColor: '#fff'
				}]
			},
			options: {
				responsive: true,
				maintainAspectRatio: true,
				plugins: {
					legend: { position: 'bottom' }
				}
			}
		});
		<?php endif; ?>

		// Assiduité Chart
		<?php if (!empty($stats['distribution_assiduite'])): ?>
		const assiduitLabels = <?php echo json_encode(array_map(function($a) { return $a['score_assiduite'] . '/20'; }, $stats['distribution_assiduite'])); ?>;
		const assiduitData = <?php echo json_encode(array_map(function($a) { return (int)$a['count']; }, $stats['distribution_assiduite'])); ?>;

		new Chart(document.getElementById('assiduitChart'), {
			type: 'line',
			data: {
				labels: assiduitLabels,
				datasets: [{
					label: 'Nombre de membres',
					data: assiduitData,
					borderColor: colors.purple,
					backgroundColor: 'rgba(102, 126, 234, 0.1)',
					tension: 0.4,
					fill: true
				}]
			},
			options: {
				responsive: true,
				maintainAspectRatio: true,
				plugins: {
					legend: { display: false }
				},
				scales: {
					y: { beginAtZero: true, ticks: { precision: 0 } }
				}
			}
		});
		<?php endif; ?>

		// Ancienneté Chart
		<?php if (!empty($stats['distribution_anciennete'])): ?>
		const ancienneteLabels = <?php echo json_encode(array_map(function($a) { return $a['tranche']; }, $stats['distribution_anciennete'])); ?>;
		const ancienneteData = <?php echo json_encode(array_map(function($a) { return (int)$a['count']; }, $stats['distribution_anciennete'])); ?>;

		new Chart(document.getElementById('ancienneteChart'), {
			type: 'pie',
			data: {
				labels: ancienneteLabels,
				datasets: [{
					data: ancienneteData,
					backgroundColor: [colors.purple, colors.blue, colors.green, colors.orange],
					borderWidth: 2,
					borderColor: '#fff'
				}]
			},
			options: {
				responsive: true,
				maintainAspectRatio: true,
				plugins: {
					legend: { position: 'bottom' }
				}
			}
		});
		<?php endif; ?>
	</script>
    <?php include 'footer.php'; ?>
</body>
</html>