<?php
/**
 * Page de diagnostic pour vérifier la configuration du serveur
 * Téléversez ce fichier à la racine et accédez-y via votre navigateur
 * Supprimez-le après diagnostic pour des raisons de sécurité
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diagnostic du serveur</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        .header {
            background: #4f46e5;
            color: white;
            padding: 30px;
            text-align: center;
        }
        .header h1 {
            font-size: 28px;
            margin-bottom: 8px;
        }
        .section {
            padding: 30px;
            border-bottom: 1px solid #e5e7eb;
        }
        .section:last-child { border-bottom: none; }
        .section-title {
            font-size: 20px;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }
        .status.success {
            background: #dcfce7;
            color: #16a34a;
        }
        .status.error {
            background: #fee2e2;
            color: #dc2626;
        }
        .status.warning {
            background: #fef3c7;
            color: #ca8a04;
        }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 16px;
            margin-top: 16px;
        }
        .info-item {
            background: #f9fafb;
            padding: 16px;
            border-radius: 8px;
            border-left: 4px solid #4f46e5;
        }
        .info-label {
            font-size: 12px;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }
        .info-value {
            font-size: 16px;
            font-weight: 600;
            color: #1f2937;
        }
        .test-result {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .test-result.success {
            background: #dcfce7;
            border: 1px solid #86efac;
        }
        .test-result.error {
            background: #fee2e2;
            border: 1px solid #fca5a5;
        }
        .test-result.warning {
            background: #fef3c7;
            border: 1px solid #fde047;
        }
        .icon {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            flex-shrink: 0;
        }
        .icon.success { background: #16a34a; color: white; }
        .icon.error { background: #dc2626; color: white; }
        .icon.warning { background: #ca8a04; color: white; }
        .code {
            background: #1f2937;
            color: #10b981;
            padding: 16px;
            border-radius: 8px;
            font-family: 'Courier New', monospace;
            font-size: 13px;
            overflow-x: auto;
            margin-top: 12px;
        }
        .button {
            background: #4f46e5;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin-top: 16px;
        }
        .button:hover {
            background: #4338ca;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔍 Diagnostic du serveur</h1>
            <p>SDA Ambolakandrina - Vérification de la configuration</p>
        </div>

        <!-- PHP Configuration -->
        <div class="section">
            <div class="section-title">
                ⚙️ Configuration PHP
                <?php if (version_compare(PHP_VERSION, '7.0.0', '>=')): ?>
                    <span class="status success">✓ OK</span>
                <?php else: ?>
                    <span class="status error">✗ Problème</span>
                <?php endif; ?>
            </div>
            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Version PHP</div>
                    <div class="info-value"><?php echo PHP_VERSION; ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Serveur</div>
                    <div class="info-value"><?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Inconnu'; ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Système</div>
                    <div class="info-value"><?php echo PHP_OS; ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Mémoire limite</div>
                    <div class="info-value"><?php echo ini_get('memory_limit'); ?></div>
                </div>
            </div>
        </div>

        <!-- Extensions PHP -->
        <div class="section">
            <div class="section-title">📦 Extensions PHP requises</div>
            <?php
            $required_extensions = ['mysqli', 'session', 'json', 'mbstring'];
            foreach ($required_extensions as $ext):
                $loaded = extension_loaded($ext);
            ?>
                <div class="test-result <?php echo $loaded ? 'success' : 'error'; ?>">
                    <div class="icon <?php echo $loaded ? 'success' : 'error'; ?>">
                        <?php echo $loaded ? '✓' : '✗'; ?>
                    </div>
                    <div>
                        <strong><?php echo $ext; ?></strong>
                        <?php if (!$loaded): ?>
                            <span style="color: #dc2626;"> - Extension manquante</span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Database Connection -->
        <div class="section">
            <div class="section-title">🗄️ Connexion à la base de données</div>
            <?php
            $db_status = 'error';
            $db_message = '';
            $db_details = [];
            
            try {
                require __DIR__ . '/config.php';
                
                if ($mysqli->connect_errno) {
                    $db_status = 'error';
                    $db_message = 'Erreur de connexion: ' . $mysqli->connect_error;
                } else {
                    $db_status = 'success';
                    $db_message = 'Connexion établie avec succès';
                    
                    // Get database info
                    $result = $mysqli->query("SELECT DATABASE() as db_name");
                    if ($result) {
                        $row = $result->fetch_assoc();
                        $db_details['database'] = $row['db_name'];
                    }
                    
                    $result = $mysqli->query("SELECT VERSION() as version");
                    if ($result) {
                        $row = $result->fetch_assoc();
                        $db_details['version'] = $row['version'];
                    }
                    
                    // Check tables
                    $result = $mysqli->query("SHOW TABLES");
                    if ($result) {
                        $tables = [];
                        while ($row = $result->fetch_array()) {
                            $tables[] = $row[0];
                        }
                        $db_details['tables_count'] = count($tables);
                        $db_details['tables'] = $tables;
                    }
                    
                    // Check membres table
                    $result = $mysqli->query("SELECT COUNT(*) as count FROM membres");
                    if ($result) {
                        $row = $result->fetch_assoc();
                        $db_details['membres_count'] = $row['count'];
                    }
                }
            } catch (Exception $e) {
                $db_status = 'error';
                $db_message = 'Exception: ' . $e->getMessage();
            }
            ?>
            
            <div class="test-result <?php echo $db_status; ?>">
                <div class="icon <?php echo $db_status; ?>">
                    <?php echo $db_status === 'success' ? '✓' : '✗'; ?>
                </div>
                <div>
                    <strong><?php echo $db_message; ?></strong>
                </div>
            </div>

            <?php if ($db_status === 'success'): ?>
                <div class="info-grid" style="margin-top: 16px;">
                    <div class="info-item">
                        <div class="info-label">Base de données</div>
                        <div class="info-value"><?php echo $db_details['database'] ?? 'N/A'; ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Version MySQL</div>
                        <div class="info-value"><?php echo $db_details['version'] ?? 'N/A'; ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Nombre de tables</div>
                        <div class="info-value"><?php echo $db_details['tables_count'] ?? 0; ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Membres enregistrés</div>
                        <div class="info-value"><?php echo $db_details['membres_count'] ?? 0; ?></div>
                    </div>
                </div>

                <?php if (!empty($db_details['tables'])): ?>
                    <div style="margin-top: 16px;">
                        <strong>Tables disponibles :</strong>
                        <div class="code">
                            <?php echo implode(', ', $db_details['tables']); ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <!-- File Permissions -->
        <div class="section">
            <div class="section-title">📁 Fichiers et permissions</div>
            <?php
            $files_to_check = [
                'config.php',
                'membres.php',
                'dashboard.php',
                'index.php',
                'assets/styles.css'
            ];
            
            foreach ($files_to_check as $file):
                $exists = file_exists(__DIR__ . '/' . $file);
                $readable = $exists ? is_readable(__DIR__ . '/' . $file) : false;
            ?>
                <div class="test-result <?php echo $exists && $readable ? 'success' : ($exists ? 'warning' : 'error'); ?>">
                    <div class="icon <?php echo $exists && $readable ? 'success' : ($exists ? 'warning' : 'error'); ?>">
                        <?php echo $exists && $readable ? '✓' : ($exists ? '⚠' : '✗'); ?>
                    </div>
                    <div>
                        <strong><?php echo $file; ?></strong>
                        <?php if (!$exists): ?>
                            <span style="color: #dc2626;"> - Fichier introuvable</span>
                        <?php elseif (!$readable): ?>
                            <span style="color: #ca8a04;"> - Non lisible</span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Session Test -->
        <div class="section">
            <div class="section-title">🔐 Test de session</div>
            <?php
            $session_status = 'error';
            $session_message = '';
            
            try {
                if (session_status() === PHP_SESSION_NONE) {
                    session_start();
                }
                $_SESSION['test'] = 'diagnostic_' . time();
                
                if (isset($_SESSION['test'])) {
                    $session_status = 'success';
                    $session_message = 'Les sessions fonctionnent correctement';
                } else {
                    $session_status = 'error';
                    $session_message = 'Impossible d\'écrire dans la session';
                }
            } catch (Exception $e) {
                $session_status = 'error';
                $session_message = 'Erreur de session: ' . $e->getMessage();
            }
            ?>
            
            <div class="test-result <?php echo $session_status; ?>">
                <div class="icon <?php echo $session_status; ?>">
                    <?php echo $session_status === 'success' ? '✓' : '✗'; ?>
                </div>
                <div>
                    <strong><?php echo $session_message; ?></strong>
                </div>
            </div>

            <div class="info-grid" style="margin-top: 16px;">
                <div class="info-item">
                    <div class="info-label">Session ID</div>
                    <div class="info-value" style="font-size: 12px; word-break: break-all;">
                        <?php echo session_id() ?: 'N/A'; ?>
                    </div>
                </div>
                <div class="info-item">
                    <div class="info-label">Chemin de sauvegarde</div>
                    <div class="info-value" style="font-size: 12px; word-break: break-all;">
                        <?php echo session_save_path() ?: 'Par défaut'; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recommendations -->
        <div class="section">
            <div class="section-title">💡 Recommandations</div>
            
            <?php if (version_compare(PHP_VERSION, '7.0.0', '<')): ?>
                <div class="test-result error">
                    <div class="icon error">⚠</div>
                    <div>Mettez à jour PHP vers la version 7.4 ou supérieure</div>
                </div>
            <?php endif; ?>

            <?php if ($db_status === 'error'): ?>
                <div class="test-result error">
                    <div class="icon error">⚠</div>
                    <div>
                        <strong>Problème de connexion à la base de données</strong><br>
                        Vérifiez les identifiants dans config.php
                    </div>
                </div>
            <?php endif; ?>

            <div class="test-result success">
                <div class="icon success">✓</div>
                <div>
                    <strong>Supprimez ce fichier diagnostic.php après vérification</strong><br>
                    Pour des raisons de sécurité
                </div>
            </div>

            <a href="membres.php" class="button">Accéder à la page membres →</a>
        </div>
    </div>
</body>
</html>