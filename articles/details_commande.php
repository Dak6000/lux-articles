<?php
session_start();
include '../connexion/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../connexion/login.php");
    exit();
}

// Vérifier si l'ID de commande est fourni
if (!isset($_GET['id'])) {
    header("Location: commandes.php");
    exit();
}

$commande_id = intval($_GET['id']);

// Récupérer les détails de la commande
$sql = "SELECT c.*, u.nom as user_nom, u.prenom as user_prenom, u.email as user_email, 
               u.telephone as user_telephone, u.adresse as user_adresse
        FROM commandes c 
        LEFT JOIN utilisateurs u ON c.utilisateur_id = u.id 
        WHERE c.id = ? AND (c.utilisateur_id = ? OR ? = 'admin')";
$stmt = mysqli_prepare($conn, $sql);
$is_admin = ($_SESSION['user_status'] == 'admin') ? 'admin' : 'user';
mysqli_stmt_bind_param($stmt, "iis", $commande_id, $_SESSION['user_id'], $is_admin);
mysqli_stmt_execute($stmt);
$commande = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$commande) {
    header("Location: commandes.php");
    exit();
}

// Récupérer les items de la commande
$items_sql = "SELECT ci.*, a.nom as article_nom, a.description as article_description, 
                     a.image as article_image, a.materiaux as article_materiaux
              FROM commande_items ci 
              LEFT JOIN articles a ON ci.article_id = a.id 
              WHERE ci.commande_id = ?";
$stmt_items = mysqli_prepare($conn, $items_sql);
mysqli_stmt_bind_param($stmt_items, "i", $commande_id);
mysqli_stmt_execute($stmt_items);
$items = mysqli_fetch_all(mysqli_stmt_get_result($stmt_items), MYSQLI_ASSOC);

// Actions admin sur la commande
if (isset($_POST['action']) && $_SESSION['user_status'] == 'admin') {
    switch ($_POST['action']) {
        case 'changer_statut':
            $nouveau_statut = mysqli_real_escape_string($conn, $_POST['nouveau_statut']);
            $update_sql = "UPDATE commandes SET statut = ? WHERE id = ?";
            $stmt = mysqli_prepare($conn, $update_sql);
            mysqli_stmt_bind_param($stmt, "si", $nouveau_statut, $commande_id);
            mysqli_stmt_execute($stmt);
            $commande['statut'] = $nouveau_statut;
            $_SESSION['success'] = "Statut de la commande mis à jour!";
            break;
            
        case 'ajouter_notes':
            $notes = mysqli_real_escape_string($conn, $_POST['notes']);
            $update_sql = "UPDATE commandes SET notes = ? WHERE id = ?";
            $stmt = mysqli_prepare($conn, $update_sql);
            mysqli_stmt_bind_param($stmt, "si", $notes, $commande_id);
            mysqli_stmt_execute($stmt);
            $commande['notes'] = $notes;
            $_SESSION['success'] = "Notes mises à jour!";
            break;
    }
    
    header("Location: details_commande.php?id=" . $commande_id);
    exit();
}

$statuts = [
    'en_attente' => '⏳ En attente',
    'confirmee' => '✅ Confirmée',
    'en_preparation' => '📦 En préparation',
    'pret' => '🎯 Prête',
    'livree' => '🚚 Livrée',
    'annulee' => '❌ Annulée'
];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détails de la Commande - Sacs Togolais</title>
    <link rel="stylesheet" href="../css/details_commande.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
</head>
<body>

    <?php include '../navbar.php'; ?>

    <div class="container main-container">
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <div class="commande-header">
            <div class="header-left">
                <h1>📋 Détails de la Commande</h1>
                <div class="commande-info">
                    <div class="info-item">
                        <span class="info-label">Numéro de commande:</span>
                        <span class="info-value">#<?php echo $commande['numero_commande']; ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Date de commande:</span>
                        <span class="info-value"><?php echo date('d/m/Y à H:i', strtotime($commande['created_at'])); ?></span>
                    </div>
                </div>
            </div>
            <div class="header-right">
                <div class="statut-commande status-<?php echo $commande['statut']; ?>">
                    <?php echo $statuts[$commande['statut']]; ?>
                </div>
                <?php if ($_SESSION['user_status'] == 'admin'): ?>
                    <form method="POST" class="statut-form">
                        <select name="nouveau_statut" class="statut-select" onchange="this.form.submit()">
                            <option value="en_attente" <?php echo $commande['statut'] == 'en_attente' ? 'selected' : ''; ?>>⏳ En attente</option>
                            <option value="confirmee" <?php echo $commande['statut'] == 'confirmee' ? 'selected' : ''; ?>>✅ Confirmée</option>
                            <option value="en_preparation" <?php echo $commande['statut'] == 'en_preparation' ? 'selected' : ''; ?>>📦 En préparation</option>
                            <option value="pret" <?php echo $commande['statut'] == 'pret' ? 'selected' : ''; ?>>🎯 Prête</option>
                            <option value="livree" <?php echo $commande['statut'] == 'livree' ? 'selected' : ''; ?>>🚚 Livrée</option>
                            <option value="annulee" <?php echo $commande['statut'] == 'annulee' ? 'selected' : ''; ?>>❌ Annulée</option>
                        </select>
                        <input type="hidden" name="action" value="changer_statut">
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="commande-content">
            <!-- Informations client -->
            <div class="info-section">
                <h2>👤 Informations Client</h2>
                <div class="info-grid">
                    <div class="info-card">
                        <h3>Coordonnées</h3>
                        <div class="info-details">
                            <div class="detail-item">
                                <span class="detail-label">Nom:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($commande['user_prenom'] . ' ' . $commande['user_nom']); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Email:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($commande['user_email']); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Téléphone:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($commande['user_telephone']); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Adresse:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($commande['user_adresse']); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="info-card">
                        <h3>📝 Notes de commande</h3>
                        <?php if ($_SESSION['user_status'] == 'admin'): ?>
                            <form method="POST" class="notes-form">
                                <textarea name="notes" rows="4" placeholder="Ajoutez des notes internes pour cette commande..."><?php echo htmlspecialchars($commande['notes'] ?? ''); ?></textarea>
                                <button type="submit" name="action" value="ajouter_notes" class="btn btn-primary">
                                    💾 Enregistrer les notes
                                </button>
                            </form>
                        <?php else: ?>
                            <div class="notes-content">
                                <?php if (!empty($commande['notes'])): ?>
                                    <p><?php echo htmlspecialchars($commande['notes']); ?></p>
                                <?php else: ?>
                                    <p class="text-muted">Aucune note pour cette commande.</p>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Détails des articles -->
            <div class="items-section">
                <h2>👜 Articles Commandés</h2>
                <div class="items-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Article</th>
                                <th>Prix unitaire</th>
                                <th>Quantité</th>
                                <th>Sous-total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                                <tr class="item-row">
                                    <td class="item-info">
                                        <div class="item-image">
                                            <?php if ($item['article_image']): ?>
                                                <img src="./images/articles/<?php echo $item['article_image']; ?>" alt="<?php echo htmlspecialchars($item['article_nom']); ?>">
                                            <?php else: ?>
                                                <div class="no-image">👜</div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="item-details">
                                            <h4><?php echo htmlspecialchars($item['article_nom']); ?></h4>
                                            <?php if ($item['article_description']): ?>
                                                <p class="item-description"><?php echo htmlspecialchars($item['article_description']); ?></p>
                                            <?php endif; ?>
                                            <?php if ($item['article_materiaux']): ?>
                                                <p class="item-materiaux"><strong>Matériaux:</strong> <?php echo htmlspecialchars($item['article_materiaux']); ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="item-prix"><?php echo number_format($item['prix_unitaire'], 2, ',', ' '); ?> FCFA</td>
                                    <td class="item-quantite"><?php echo $item['quantite']; ?></td>
                                    <td class="item-sous-total"><?php echo number_format($item['sous_total'], 2, ',', ' '); ?> FCFA</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Récapitulatif et Historique sur la même ligne -->
            <div class="summary-timeline-row">
                <!-- Récapitulatif -->
                <div class="summary-section">
                    <div class="summary-card">
                        <h3>💰 Récapitulatif</h3>
                        <div class="summary-line">
                            <span>Sous-total:</span>
                            <span><?php echo number_format($commande['total'], 2, ',', ' '); ?> FCFA</span>
                        </div>
                        <div class="summary-line">
                            <span>Frais de service:</span>
                            <span>Gratuit</span>
                        </div>
                        <div class="summary-line">
                            <span>Frais de livraison:</span>
                            <span>Gratuit</span>
                        </div>
                        <div class="summary-line total">
                            <span>Total:</span>
                            <span><?php echo number_format($commande['total'], 2, ',', ' '); ?> FCFA</span>
                        </div>
                        
                        <?php if ($_SESSION['user_status'] == 'admin'): ?>
                            <div class="admin-actions">
                                <button class="btn btn-warning" onclick="openExportModal()">
                                    📄 Exporter/Imprimer
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Timeline de la commande -->
                <div class="timeline-section">
                    <h2>⏱️ Historique de la commande</h2>
                    <div class="timeline">
                        <div class="timeline-item <?php echo in_array($commande['statut'], ['confirmee', 'en_preparation', 'pret', 'livree']) ? 'completed' : ''; ?>">
                            <div class="timeline-dot"></div>
                            <div class="timeline-content">
                                <h4>✅ Commande confirmée</h4>
                                <span class="timeline-date"><?php echo date('d/m/Y à H:i', strtotime($commande['created_at'])); ?></span>
                                <p>La commande a été passée et confirmée.</p>
                            </div>
                        </div>
                        
                        <div class="timeline-item <?php echo in_array($commande['statut'], ['en_preparation', 'pret', 'livree']) ? 'completed' : ''; ?>">
                            <div class="timeline-dot"></div>
                            <div class="timeline-content">
                                <h4>📦 En préparation</h4>
                                <span class="timeline-date">
                                    <?php echo in_array($commande['statut'], ['en_preparation', 'pret', 'livree']) ? date('d/m/Y à H:i', strtotime($commande['updated_at'])) : 'En attente'; ?>
                                </span>
                                <p>Vos articles sont en cours de préparation.</p>
                            </div>
                        </div>
                        
                        <div class="timeline-item <?php echo in_array($commande['statut'], ['pret', 'livree']) ? 'completed' : ''; ?>">
                            <div class="timeline-dot"></div>
                            <div class="timeline-content">
                                <h4>🎯 Prête</h4>
                                <span class="timeline-date">
                                    <?php echo in_array($commande['statut'], ['pret', 'livree']) ? date('d/m/Y à H:i', strtotime($commande['updated_at'])) : 'En attente'; ?>
                                </span>
                                <p>La commande est prête à être expédiée.</p>
                            </div>
                        </div>
                        
                        <div class="timeline-item <?php echo $commande['statut'] == 'livree' ? 'completed' : ''; ?>">
                            <div class="timeline-dot"></div>
                            <div class="timeline-content">
                                <h4>🚚 Livrée</h4>
                                <span class="timeline-date">
                                    <?php echo $commande['statut'] == 'livree' ? date('d/m/Y à H:i', strtotime($commande['updated_at'])) : 'En attente'; ?>
                                </span>
                                <p>La commande a été livrée au client.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="commande-actions">
            <a href="commandes.php" class="btn btn-secondary">↩️ Retour aux commandes</a>
            <?php if ($_SESSION['user_status'] == 'admin'): ?>
                <a href="../utilisateurs/gestion_commandes.php" class="btn btn-primary">📊 Gestion des commandes</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal d'exportation -->
    <div id="exportModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>📄 Exporter le Reçu</h3>
                <span class="close">&times;</span>
            </div>
            <div class="modal-body">
                <div class="export-options">
                    <button onclick="exporterPDF()" class="btn btn-primary btn-export">
                        📊 Exporter en PDF
                    </button>
                    <button onclick="imprimerReçu()" class="btn btn-warning btn-export">
                        🖨️ Imprimer le Reçu
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Reçu caché pour l'impression/export -->
    <div id="receipt" style="display: none;">
        <div class="receipt-container">
            <div class="receipt-header">
                <div class="receipt-logo">
                    <h1>👜 LUX ARTICLES</h1>
                    <p class="receipt-subtitle">Votre boutique de sacs artisanaux</p>
                </div>
                <div class="receipt-info">
                    <div class="receipt-number">
                        <strong>REÇU DE COMMANDE</strong><br>
                        <span class="receipt-number-code">#<?php echo $commande['numero_commande']; ?></span>
                    </div>
                    <div class="receipt-date">
                        <strong>Date:</strong><br>
                        <?php echo date('d/m/Y à H:i', strtotime($commande['created_at'])); ?>
                    </div>
                </div>
            </div>
            
            <div class="receipt-client">
                <h3>INFORMATIONS CLIENT</h3>
                <div class="client-details">
                    <div><strong>Nom:</strong> <?php echo htmlspecialchars($commande['user_prenom'] . ' ' . $commande['user_nom']); ?></div>
                    <div><strong>Email:</strong> <?php echo htmlspecialchars($commande['user_email']); ?></div>
                    <div><strong>Téléphone:</strong> <?php echo htmlspecialchars($commande['user_telephone']); ?></div>
                    <div><strong>Adresse:</strong> <?php echo htmlspecialchars($commande['user_adresse']); ?></div>
                </div>
            </div>
            
            <div class="receipt-items">
                <h3>ARTICLES COMMANDÉS</h3>
                <table class="receipt-table">
                    <thead>
                        <tr>
                            <th style="width: 50%;">Article</th>
                            <th style="width: 20%;">Prix Unitaire</th>
                            <th style="width: 10%;">Qté</th>
                            <th style="width: 20%;">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($item['article_nom']); ?></strong>
                                <?php if ($item['article_materiaux']): ?>
                                <br><small>Matériaux: <?php echo htmlspecialchars($item['article_materiaux']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?php echo number_format($item['prix_unitaire'], 0, ',', ' '); ?> FCFA</td>
                            <td><?php echo $item['quantite']; ?></td>
                            <td><?php echo number_format($item['sous_total'], 0, ',', ' '); ?> FCFA</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="receipt-summary">
                <table class="summary-table">
                    <tr>
                        <td><strong>Sous-total:</strong></td>
                        <td><?php echo number_format($commande['total'], 0, ',', ' '); ?> FCFA</td>
                    </tr>
                    <tr>
                        <td><strong>Frais de livraison:</strong></td>
                        <td>GRATUIT</td>
                    </tr>
                    <tr class="total-line">
                        <td><strong>TOTAL:</strong></td>
                        <td><strong><?php echo number_format($commande['total'], 0, ',', ' '); ?> FCFA</strong></td>
                    </tr>
                </table>
            </div>
            
            <div class="receipt-footer">
                <div class="receipt-status">
                    <strong>Statut:</strong> <?php echo $statuts[$commande['statut']]; ?>
                </div>
                <?php if (!empty($commande['notes'])): ?>
                <div class="receipt-notes">
                    <strong>Notes:</strong> <?php echo htmlspecialchars($commande['notes']); ?>
                </div>
                <?php endif; ?>
                <div class="receipt-signature">
                    <p><strong>Merci pour votre confiance !</strong></p>
                    <p>👜 LUX ARTICLES - Votre satisfaction est notre priorité</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Modal functions
        const modal = document.getElementById('exportModal');
        const closeBtn = document.querySelector('.close');

        function openExportModal() {
            modal.style.display = 'block';
        }

        function closeExportModal() {
            modal.style.display = 'none';
        }

        // Close modal when clicking on X
        closeBtn.addEventListener('click', closeExportModal);

        // Close modal when clicking outside
        window.addEventListener('click', function(event) {
            if (event.target === modal) {
                closeExportModal();
            }
        });

        // Auto-submit du formulaire de statut
        document.querySelector('.statut-select')?.addEventListener('change', function() {
            this.form.submit();
        });

        // Impression du reçu optimisé
        function imprimerReçu() {
            closeExportModal();
            
            const receiptContent = document.getElementById('receipt').innerHTML;
            const printWindow = window.open('', '_blank', 'width=800,height=600');
            
            printWindow.document.write(`
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Reçu Commande #<?php echo $commande['numero_commande']; ?></title>
                    <style>
                        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
                        * {
                            margin: 0;
                            padding: 0;
                            box-sizing: border-box;
                        }
                        body {
                            font-family: 'Inter', Arial, sans-serif;
                            margin: 0;
                            padding: 15px;
                            color: #333;
                            line-height: 1.3;
                            font-size: 12px;
                            background: white;
                        }
                        .receipt-container {
                            max-width: 700px;
                            margin: 0 auto;
                            background: white;
                            padding: 20px;
                        }
                        .receipt-header {
                            display: flex;
                            justify-content: space-between;
                            align-items: flex-start;
                            border-bottom: 2px solid #8B4513;
                            padding-bottom: 15px;
                            margin-bottom: 15px;
                        }
                        .receipt-logo h1 {
                            color: #8B4513;
                            font-size: 20px;
                            margin-bottom: 5px;
                        }
                        .receipt-subtitle {
                            color: #666;
                            font-size: 11px;
                        }
                        .receipt-info {
                            text-align: right;
                        }
                        .receipt-number-code {
                            font-size: 14px;
                            font-weight: bold;
                            color: #8B4513;
                        }
                        .receipt-date {
                            margin-top: 5px;
                            font-size: 11px;
                        }
                        .receipt-client {
                            margin-bottom: 15px;
                            padding: 12px;
                            background: #f8f9fa;
                            border-radius: 5px;
                            border-left: 3px solid #8B4513;
                        }
                        .receipt-client h3 {
                            color: #8B4513;
                            font-size: 13px;
                            margin-bottom: 8px;
                            border-bottom: 1px solid #ddd;
                            padding-bottom: 5px;
                        }
                        .client-details div {
                            margin-bottom: 3px;
                            font-size: 11px;
                        }
                        .receipt-items {
                            margin-bottom: 15px;
                        }
                        .receipt-items h3 {
                            color: #8B4513;
                            font-size: 13px;
                            margin-bottom: 8px;
                            border-bottom: 1px solid #ddd;
                            padding-bottom: 5px;
                        }
                        .receipt-table {
                            width: 100%;
                            border-collapse: collapse;
                            font-size: 10px;
                        }
                        .receipt-table th {
                            background: #8B4513;
                            color: white;
                            padding: 8px 5px;
                            text-align: left;
                            font-weight: 600;
                            border: 1px solid #7a3c10;
                        }
                        .receipt-table td {
                            padding: 6px 5px;
                            border: 1px solid #ddd;
                            vertical-align: top;
                        }
                        .receipt-table tr:nth-child(even) {
                            background: #f8f9fa;
                        }
                        .receipt-summary {
                            margin-bottom: 15px;
                        }
                        .summary-table {
                            width: 100%;
                            border-collapse: collapse;
                            font-size: 11px;
                        }
                        .summary-table td {
                            padding: 5px 0;
                            border-bottom: 1px solid #ddd;
                        }
                        .total-line {
                            border-top: 2px solid #8B4513 !important;
                            font-weight: bold;
                            font-size: 12px;
                        }
                        .total-line td {
                            padding-top: 8px;
                        }
                        .receipt-footer {
                            border-top: 2px solid #8B4513;
                            padding-top: 15px;
                            text-align: center;
                            font-size: 11px;
                        }
                        .receipt-status {
                            margin-bottom: 8px;
                            padding: 5px;
                            background: #e9ecef;
                            border-radius: 3px;
                        }
                        .receipt-notes {
                            margin-bottom: 8px;
                            padding: 5px;
                            background: #fff3cd;
                            border-radius: 3px;
                            border-left: 3px solid #ffc107;
                        }
                        .receipt-signature {
                            margin-top: 15px;
                            padding: 10px;
                            background: #f8f9fa;
                            border-radius: 5px;
                        }
                        .receipt-signature p {
                            margin-bottom: 3px;
                        }
                        @media print {
                            body {
                                margin: 0;
                                padding: 10px;
                                font-size: 11px;
                            }
                            .receipt-container {
                                padding: 15px;
                                box-shadow: none;
                                border: 1px solid #ddd;
                            }
                            .no-print {
                                display: none !important;
                            }
                            @page {
                                margin: 0.5cm;
                                size: A4 portrait;
                            }
                        }
                    </style>
                </head>
                <body>
                    ${receiptContent}
                    <script>
                        window.onload = function() {
                            window.print();
                            // Fermer la fenêtre après impression (optionnel)
                            // setTimeout(() => window.close(), 1000);
                        };
                    <\/script>
                </body>
                </html>
            `);
            
            printWindow.document.close();
        }

        // Export PDF optimisé
        function exporterPDF() {
            closeExportModal();
            
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF({
                orientation: 'portrait',
                unit: 'mm',
                format: 'a4'
            });
            
            const receiptElement = document.getElementById('receipt');
            
            html2canvas(receiptElement, {
                scale: 2,
                useCORS: true,
                logging: false,
                width: receiptElement.scrollWidth,
                height: receiptElement.scrollHeight,
                windowWidth: receiptElement.scrollWidth,
                windowHeight: receiptElement.scrollHeight
            }).then(canvas => {
                const imgData = canvas.toDataURL('image/png');
                const imgWidth = doc.internal.pageSize.getWidth();
                const imgHeight = (canvas.height * imgWidth) / canvas.width;
                
                // Vérifier si l'image dépasse une page A4
                if (imgHeight > doc.internal.pageSize.getHeight()) {
                    // Ajuster l'échelle pour tenir sur une page
                    const scale = doc.internal.pageSize.getHeight() / imgHeight;
                    const scaledWidth = imgWidth * scale * 0.95;
                    const scaledHeight = imgHeight * scale * 0.95;
                    
                    doc.addImage(imgData, 'PNG', 
                        (doc.internal.pageSize.getWidth() - scaledWidth) / 2, 
                        10, 
                        scaledWidth, 
                        scaledHeight
                    );
                } else {
                    doc.addImage(imgData, 'PNG', 10, 10, imgWidth - 20, imgHeight - 20);
                }
                
                doc.save(`reçu-commande-<?php echo $commande['numero_commande']; ?>.pdf`);
            }).catch(error => {
                console.error('Erreur génération PDF:', error);
                alert('Erreur lors de la génération du PDF. Utilisez l\'impression standard.');
                imprimerReçu();
            });
        }
    </script>
</body>
</html>