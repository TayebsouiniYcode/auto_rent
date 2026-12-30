<?php
session_start();
require_once __DIR__ . '/traitements/commun.php';
require_once __DIR__ . '/traitements/clients.php';
require_once __DIR__ . '/traitements/voitures.php';
require_once __DIR__ . '/traitements/reservations.php';

// 1. GET indique ce que l'on veut consulter. Seules ces pages existent.
$pages = ['reservations' => 'Réservations', 'clients' => 'Clients', 'voitures' => 'Voitures'];
$page = lire_champ($_GET, 'page');
if (!isset($pages[$page])) {
    $page = 'reservations';
}
$recherche = lire_champ($_GET, 'recherche');
$etat = lire_champ($_GET, 'etat');
$fiche = [];
$idFiche = null;
$erreur = '';
// Le message de succès ne doit apparaître qu’une fois après la redirection.
$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']);
$_SESSION['jeton'] ??= bin2hex(random_bytes(32));

try {
    $pdo = ouvrir_connexion_mysql();

    try {
        $idFiche = isset($_GET['id']) ? valider_identifiant($_GET['id']) : null;

        // 2. POST change les données. Le jeton relie le formulaire à la session.
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!hash_equals($_SESSION['jeton'], lire_champ($_POST, 'jeton'))) {
                throw new DomainException('Formulaire expiré. Rechargez la page.');
            }
            $action = lire_champ($_POST, 'action');
            if ($action === 'enregistrer') {
                // En cas de saisie invalide, réafficher les champs déjà remplis.
                $fiche = $_POST;
                switch ($page) {
                    case 'clients':
                        enregistrer_client($pdo, $fiche, $idFiche);
                        break;
                    case 'voitures':
                        enregistrer_voiture($pdo, $fiche, $idFiche);
                        break;
                    case 'reservations':
                        enregistrer_reservation($pdo, $fiche, $idFiche);
                        break;
                }
                $_SESSION['message'] = 'Enregistrement effectué.';
            } elseif ($action === 'retirer' && $idFiche !== null) {
                match ($page) {
                    'clients' => supprimer_client($pdo, $idFiche),
                    'voitures' => supprimer_voiture($pdo, $idFiche),
                    'reservations' => annuler_reservation($pdo, $idFiche)
                };
                $_SESSION['message'] = $page === 'reservations' ? 'Réservation annulée.' : 'Fiche supprimée.';
            } else {
                throw new DomainException('Action inconnue.');
            }
            // Rediriger évite de renvoyer le formulaire lors d'un rafraîchissement.
            header("Location: ?page=$page", true, 303);
            exit;
        }

        // Un clic sur Modifier préremplit le même formulaire que pour un ajout.
        if ($idFiche !== null) {
            $fiche = match ($page) {
                'clients' => trouver_client($pdo, $idFiche),
                'voitures' => trouver_voiture($pdo, $idFiche),
                'reservations' => trouver_reservation($pdo, $idFiche)
            };
        }
    } catch (DomainException $exception) {
        $erreur = $exception->getMessage();
    } catch (PDOException $exception) {
        $erreur = match ($exception->errorInfo[1] ?? null) {
            1062 => 'Cet e-mail ou cette immatriculation existe déjà.',
            1451 => 'Suppression impossible. Une réservation utilise cette fiche.',
            default => 'Opération impossible. Réessayez.'
        };
        error_log($exception->getMessage());
    }

    // 3. Préparer toutes les données avant de charger le HTML.
    if (!$fiche) {
        $idFiche = null;
    }
    $fiches = match ($page) {
        'clients' => lister_clients($pdo, $recherche),
        'voitures' => lister_voitures($pdo, $recherche),
        'reservations' => lister_reservations($pdo, $recherche, $etat)
    };
    if ($page === 'voitures') {
        $photosDisponibles = lister_photos_voitures();
    }

    if ($page === 'reservations') {
        $clients = lister_clients($pdo, '');
        $voitures = lister_voitures($pdo, '');
        $voituresCochees = (array) ($fiche['voiture_ids'] ?? []);
    }
    if ($page === 'voitures' && $etat === 'economique') {
        $fiches = array_filter($fiches, fn($voiture) => $voiture['tarif'] <= 300);
    }
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    http_response_code(503);
    exit('Base indisponible. Vérifiez MySQL, les paramètres PDO et l’import de sql/autorent.sql.');
}

require __DIR__ . '/vues/accueil.php';
