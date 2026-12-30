<?php
function valider_date_location(string $texte): DateTimeImmutable
{
    // PHP peut transformer le 31 février en mars. On compare donc le résultat
    // à la saisie initiale. Le ! fixe l'heure à minuit.
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $texte);
    if (!$date || $date->format('Y-m-d') !== $texte || $texte < '1000-01-01') {
        throw new DomainException('Date incorrecte.');
    }
    return $date;
}

function trouver_reservation(PDO $pdo, int $idReservation): array
{
    $fiche = executer_requete($pdo, 'SELECT * FROM reservations WHERE id = ? AND annulee = 0', [$idReservation])->fetch();
    if (!$fiche) {
        throw new DomainException('Réservation annulée ou introuvable.');
    }
    // Une seule colonne suffit pour recocher les voitures dans le formulaire.
    $fiche['voiture_ids'] = executer_requete($pdo,
        'SELECT voiture_id FROM reservation_voiture WHERE reservation_id = ?', [$idReservation]
    )->fetchAll(PDO::FETCH_COLUMN);
    return $fiche;
}

function lister_reservations(PDO $pdo, string $recherche, string $etat): array
{
    // Une jointure produit une ligne par voiture. On les regroupe par numéro
    // de réservation pour afficher toutes les voitures sur la même fiche.
    $sql = 'SELECT reservations.*, clients.nom, voitures.modele, voitures.immatriculation
            FROM reservations
            JOIN clients ON clients.id = reservations.client_id
            JOIN reservation_voiture AS association ON association.reservation_id = reservations.id
            JOIN voitures ON voitures.id = association.voiture_id
            WHERE clients.nom LIKE ?';
    if ($etat === 'actives') {
        $sql .= ' AND reservations.annulee = 0';
    } elseif ($etat === 'annulees') {
        $sql .= ' AND reservations.annulee = 1';
    }
    // La clé du tableau est le numéro du dossier. Deux lignes SQL avec
    // le même numéro ajoutent deux voitures dans un seul dossier.
    $reservationsParId = [];
    $sql .= ' ORDER BY reservations.id DESC';
    $requete = executer_requete($pdo, $sql, ["%$recherche%"]);

    foreach ($requete as $ligneReservation) {
        $idReservation = $ligneReservation['id'];
        $reservationsParId[$idReservation] ??= $ligneReservation;
        $reservationsParId[$idReservation]['vehicules'][] = $ligneReservation['modele'] . ' · ' . $ligneReservation['immatriculation'];
    }
    return $reservationsParId;
}

function verifier_disponibilite(PDO $pdo, int $idVoiture, string $debut, string $fin, ?int $idReservation): void
{
    // Le retour est exclu. Une voiture rendue le 15 peut repartir le 15.
    // En modification on ignore la réservation elle-même. Pour un ajout,
    // zéro ne correspond à aucun identifiant généré par MySQL.
    $conflit = executer_requete($pdo,
        'SELECT reservations.id FROM reservations
         JOIN reservation_voiture AS association ON reservations.id = association.reservation_id
         WHERE association.voiture_id = ? AND reservations.annulee = 0 AND reservations.id <> ?
         AND reservations.debut < ? AND reservations.fin > ?',
        [$idVoiture, $idReservation ?? 0, $fin, $debut]
    )->fetchColumn();
    if ($conflit) {
        throw new DomainException("Voiture déjà réservée sur cette période (dossier n° $conflit).");
    }
}

function enregistrer_reservation(PDO $pdo, array $formulaire, ?int $idReservation): void
{
    $idClient = valider_identifiant($formulaire['client_id'] ?? null);
    $debut = lire_champ($formulaire, 'debut');
    $fin = lire_champ($formulaire, 'fin');
    $depart = valider_date_location($debut);
    $retour = valider_date_location($fin);
    if ($retour <= $depart) {
        throw new DomainException('Le retour doit être après le départ.');
    }
    $jours = $depart->diff($retour)->days;

    $casesCochees = $formulaire['voiture_ids'] ?? [];
    if (!is_array($casesCochees) || !$casesCochees) {
        throw new DomainException('Cochez au moins une voiture.');
    }
    // Chaque case envoie une chaîne. Convertir chaque valeur avant de la
    // comparer évite de compter deux fois la même voiture dans le montant.
    $identifiantsVoitures = [];
    foreach ($casesCochees as $valeurCochee) {
        $identifiantsVoitures[] = valider_identifiant($valeurCochee);
    }

    // Verrouiller dans le même ordre, même si les cases arrivent dans le désordre.
    $identifiantsVoitures = array_unique($identifiantsVoitures);
    sort($identifiantsVoitures);

    // Une réservation et ses liens forment un tout. commit valide toutes
    // les écritures ensemble. rollBack les abandonne si une étape échoue.
    $pdo->beginTransaction();
    try {
        // Les lectures verrouillantes précèdent la première lecture simple.
        // Deux agents demandant la même voiture attendent leur tour.
        if ($idReservation !== null) {
            $requeteReservation = executer_requete($pdo,
                'SELECT id FROM reservations WHERE id = ? AND annulee = 0 FOR UPDATE', [$idReservation]);
            if (!$requeteReservation->fetchColumn()) {
                throw new DomainException('Réservation annulée ou introuvable.');
            }
        }
        $totalJournalier = 0;
        foreach ($identifiantsVoitures as $idVoiture) {
            $tarif = executer_requete($pdo, 'SELECT tarif FROM voitures WHERE id = ? FOR UPDATE', [$idVoiture])->fetchColumn();
            if ($tarif === false) {
                throw new DomainException('Voiture introuvable.');
            }
            $totalJournalier += $tarif;
        }
        trouver_client($pdo, $idClient);
        foreach ($identifiantsVoitures as $idVoiture) {
            verifier_disponibilite($pdo, $idVoiture, $debut, $fin, $idReservation);
        }

        // Le navigateur ne fournit aucun prix. Exemple : (200 + 300) × 3.
        $montant = $totalJournalier * $jours;
        if ($idReservation === null) {
            executer_requete($pdo, 'INSERT INTO reservations (client_id, debut, fin, montant) VALUES (?, ?, ?, ?)',
                [$idClient, $debut, $fin, $montant]);
            $idReservation = (int) $pdo->lastInsertId();
        } else {
            executer_requete($pdo, 'UPDATE reservations SET client_id = ?, debut = ?, fin = ?, montant = ? WHERE id = ?',
                [$idClient, $debut, $fin, $montant, $idReservation]);
            // On remplace la sélection complète sans supprimer la réservation.
            executer_requete($pdo, 'DELETE FROM reservation_voiture WHERE reservation_id = ?', [$idReservation]);
        }
        foreach ($identifiantsVoitures as $idVoiture) {
            executer_requete($pdo, 'INSERT INTO reservation_voiture (reservation_id, voiture_id) VALUES (?, ?)', [$idReservation, $idVoiture]);
        }
        $pdo->commit();
    } catch (Throwable $erreur) {
        // En cas de problème, même les anciennes associations sont restaurées.
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $erreur;
    }
}

// Conserver le dossier dans l’historique. La recherche de conflits
// ignore les dossiers dont annulee vaut 1.
function annuler_reservation(PDO $pdo, int $idReservation): void
{
    executer_requete($pdo, 'UPDATE reservations SET annulee = 1 WHERE id = ?', [$idReservation]);
}
