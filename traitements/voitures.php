<?php
// La base conserve le nom du fichier. Les images restent dans photos/.
// Le formulaire et la validation utilisent la même liste de fichiers locaux.
function lister_photos_voitures(): array
{
    $chemins = glob(__DIR__ . '/../photos/*.{jpg,jpeg,png,webp}', GLOB_BRACE);
    $nomsPhotos = [];
    foreach ($chemins as $chemin) {
        $nomsPhotos[] = basename($chemin);
    }
    return $nomsPhotos;
}

function lister_voitures(PDO $pdo, string $recherche): array
{
    // Les deux signes % permettent de trouver un fragment du texte.
    $motifRecherche = '%' . $recherche . '%';
    return executer_requete($pdo,
        'SELECT * FROM voitures WHERE modele LIKE ? OR immatriculation LIKE ? ORDER BY modele',
        [$motifRecherche, $motifRecherche]
    )->fetchAll();
}

function trouver_voiture(PDO $pdo, int $idVoiture): array
{
    $voiture = executer_requete($pdo, 'SELECT * FROM voitures WHERE id = ?', [$idVoiture])->fetch();
    if (!$voiture) {
        throw new DomainException('Fiche introuvable.');
    }
    return $voiture;
}

function enregistrer_voiture(PDO $pdo, array $formulaire, ?int $idVoiture): void
{
    // Même validation pour une création et une modification.
    $modele = valider_champ_obligatoire($formulaire, 'modele', 100);
    $immatriculation = valider_champ_obligatoire($formulaire, 'immatriculation', 30);
    $tarif = filter_var(lire_champ($formulaire, 'tarif'), FILTER_VALIDATE_INT);
    if (!$tarif || $tarif < 1 || $tarif > 1000000) {
        throw new DomainException('Saisissez un tarif entier entre 1 et 1 000 000 DH.');
    }

    // Un utilisateur peut modifier le HTML. Vérifier le nom côté serveur
    // empêche de sélectionner un chemin extérieur au dossier des photos.
    $photo = lire_champ($formulaire, 'photo');
    if ($photo === '') {
        $photo = null;
    } elseif (!in_array($photo, lister_photos_voitures(), true)) {
        throw new DomainException('Choisissez une photo disponible dans la liste.');
    }

    // Sans identifiant, MySQL attribue une nouvelle clé primaire.
    if ($idVoiture === null) {
        executer_requete($pdo, 'INSERT INTO voitures (modele, immatriculation, tarif, photo) VALUES (?, ?, ?, ?)',
            [$modele, $immatriculation, $tarif, $photo]);
    } else {
        trouver_voiture($pdo, $idVoiture);
        executer_requete($pdo, 'UPDATE voitures SET modele = ?, immatriculation = ?, tarif = ?, photo = ? WHERE id = ?',
            [$modele, $immatriculation, $tarif, $photo, $idVoiture]);
    }
}

function supprimer_voiture(PDO $pdo, int $idVoiture): void
{
    // La clé étrangère protège aussi les réservations annulées.
    executer_requete($pdo, 'DELETE FROM voitures WHERE id = ?', [$idVoiture]);
}
