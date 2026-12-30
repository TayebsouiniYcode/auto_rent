<?php
// Une seule connexion par requête HTTP. Les fonctions reçoivent $pdo en paramètre.
function ouvrir_connexion_mysql(): PDO
{
    $port = getenv('DB_PORT') ?: '3306';
    return new PDO(
        "mysql:host=127.0.0.1;port=$port;dbname=autorent;charset=utf8mb4",
        getenv('DB_USER') ?: 'root',
        getenv('DB_PASSWORD') === false ? '' : getenv('DB_PASSWORD'),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
         PDO::ATTR_EMULATE_PREPARES => false]
    );
}

// Les valeurs restent séparées du SQL, même si un nom contient une apostrophe.
function executer_requete(PDO $pdo, string $sql, array $valeurs = []): PDOStatement
{
    $requete = $pdo->prepare($sql);
    $requete->execute($valeurs);
    return $requete;
}

// Un champ absent ou transmis sous forme de tableau donne une chaîne vide.
// trim retire les espaces en début et en fin de saisie.
function lire_champ(array $source, string $cle): string
{
    $valeur = $source[$cle] ?? '';
    return is_scalar($valeur) ? trim((string) $valeur) : '';
}

// mb_strlen compte les caractères accentués correctement. La limite suit
// la taille de la colonne VARCHAR dans le script de création des tables.
function valider_champ_obligatoire(array $source, string $cle, int $longueurMaximale): string
{
    $texte = lire_champ($source, $cle);
    if ($texte === '' || mb_strlen($texte) > $longueurMaximale) {
        throw new DomainException("Champ $cle obligatoire, $longueurMaximale caractères maximum.");
    }
    return $texte;
}

// Un identifiant reçu par URL ou formulaire doit tenir dans un INT MySQL.
// Une valeur valide ne garantit pas encore que la fiche existe en base.
function valider_identifiant($valeur): int
{
    $idFiche = filter_var($valeur, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
    if (!$idFiche) {
        throw new DomainException('Sélection incorrecte.');
    }
    return $idFiche;
}

// À utiliser dans la vue, au moment précis où une valeur entre dans le HTML.
function echapper_html($valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Réserver la mise en forme à la vue pour garder des entiers dans les calculs.
function formater_montant_dh(int $montant): string
{
    return number_format($montant, 0, ',', ' ') . ' DH';
}
