<?php
function lister_clients(PDO $pdo, string $recherche): array
{
    // Les deux signes % permettent de trouver un fragment du texte.
    $motifRecherche = '%' . $recherche . '%';
    return executer_requete($pdo,
        'SELECT * FROM clients WHERE nom LIKE ? OR email LIKE ? ORDER BY nom',
        [$motifRecherche, $motifRecherche]
    )->fetchAll();
}

// Une clé primaire correspond au maximum à une seule fiche.
// fetch renvoie false si le client a été supprimé entre deux requêtes.
function trouver_client(PDO $pdo, int $idClient): array
{
    $client = executer_requete($pdo, 'SELECT * FROM clients WHERE id = ?', [$idClient])->fetch();
    if (!$client) {
        throw new DomainException('Fiche introuvable.');
    }
    return $client;
}

function enregistrer_client(PDO $pdo, array $formulaire, ?int $idClient): void
{
    // Même validation pour une création et une modification.
    $nom = valider_champ_obligatoire($formulaire, 'nom', 100);
    $email = valider_champ_obligatoire($formulaire, 'email', 150);
    $telephone = valider_champ_obligatoire($formulaire, 'telephone', 25);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new DomainException('Adresse e-mail incorrecte.');
    }
    // Un téléphone reste du texte pour conserver le zéro initial.
    if (!preg_match('/^[+]?[0-9][0-9 .-]{5,23}$/', $telephone)) {
        throw new DomainException('Téléphone incorrect.');
    }

    // L’ordre des valeurs correspond exactement à celui des ? du SQL.
    // La clause WHERE limite la modification au client choisi.
    // Sans identifiant, MySQL attribue une nouvelle clé primaire.
    if ($idClient === null) {
        executer_requete($pdo, 'INSERT INTO clients (nom, email, telephone) VALUES (?, ?, ?)',
            [$nom, $email, $telephone]);
    } else {
        trouver_client($pdo, $idClient);
        executer_requete($pdo, 'UPDATE clients SET nom = ?, email = ?, telephone = ? WHERE id = ?',
            [$nom, $email, $telephone, $idClient]);
    }
}

function supprimer_client(PDO $pdo, int $idClient): void
{
    // La clé étrangère protège aussi les réservations annulées.
    executer_requete($pdo, 'DELETE FROM clients WHERE id = ?', [$idClient]);
}
