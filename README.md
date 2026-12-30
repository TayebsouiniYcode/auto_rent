# AutoRent — point de départ de la migration

Application locale de gestion pour un agent de location. La version de départ utilise des fonctions PHP et MySQL. Les classes métier et PostgreSQL font partie du travail à réaliser. L’authentification est facultative et absente de cette version. Gardez le serveur en local.

## Installation

1. Préparer PHP 8.1+ avec pdo_mysql et mbstring, et démarrer MySQL 8.0.16+ (service MySQL de Wamp sous Windows). Vérifier les extensions avec `php -m`. Une connexion Internet permet de charger Tailwind CSS via le CDN.
2. Dans phpMyAdmin, importer une seule fois `sql/autorent.sql` sur le serveur MySQL. Le script crée autorent, quatre tables, deux clients et trois voitures. Si une base du même nom existe déjà, la sauvegarder et utiliser une instance vierge pour cet exercice.
3. Par défaut, `traitements/commun.php` utilise 127.0.0.1, port 3306, utilisateur root sans mot de passe pour un poste local de formation. Adapter les variables d’environnement au besoin dans le terminal qui lancera PHP. Exemple PowerShell avec un compte existant disposant des droits de lecture et d’écriture sur autorent.

```powershell
$env:DB_PORT = '3306'
$env:DB_USER = 'mon_compte'
$env:DB_PASSWORD = 'mon_mot_de_passe_local'
```

4. À la racine du projet, exécuter `php -S 127.0.0.1:8000`. Ouvrir http://127.0.0.1:8000 puis arrêter avec Ctrl+C. Ne jamais publier de vrais identifiants.

## Premier exercice — suivre un client

1. Ouvrir Clients. Dans `vues/formulaire.php`, retrouver les trois attributs name et le champ caché action.
2. Dans `index.php`, suivre la branche POST puis le cas clients. Où se trouve l’identifiant quand on modifie une fiche ?
3. Lire `enregistrer_client` dans `traitements/clients.php`. Associer chaque ? du INSERT à sa valeur. Retrouver prepare et execute dans `traitements/commun.php`.
4. Après la redirection, suivre `lister_clients`, puis `vues/accueil.php` et `vues/fiche.php`. Expliquer pourquoi on appelle echapper_html() à l’affichage.
5. Refaire ce trajet dans `traitements/voitures.php` puis `traitements/reservations.php`. Identifier ce qui changera en passant à PostgreSQL, en particulier AUTO_INCREMENT, BOOLEAN, ENGINE et lastInsertId().

## Scénarios à refaire avant et après migration

Utiliser un même mois et les voitures de démonstration. Ajouter deux colonnes à ce tableau pour le résultat obtenu et le statut.

| Manipulation | Résultat attendu |
| --- | --- |
| Ajouter, rechercher, modifier puis supprimer un client sans réservation | Les changements persistent après actualisation |
| Ajouter une voiture puis réutiliser sa plaque ou saisir un tarif nul | Les deux saisies incorrectes sont refusées |
| Filtrer à 300 DH/j ou moins | Logan et Clio parmi les exemples |
| Réserver Logan et Clio du 10 au 13 | 3 jours × (200 + 300) = 1 500 DH |
| Modifier le retour au 15, puis enregistrer à nouveau | 2 500 DH, aucun conflit avec soi-même |
| Réserver la Logan du 8 au 10 et du 15 au 18 | Deux demandes acceptées |
| Essayer du 12 au 14 puis du 14 au 17 | Deux refus |
| Essayer sans voiture ou avec départ et retour identiques | Refus |
| Retirer la Clio du premier dossier | La Logan reste réservée pour 1 000 DH |
| Annuler ce dossier et réserver la Logan du 12 au 14 | Le dossier annulé reste visible et la nouvelle demande passe |
| Supprimer un client ou une voiture encore liés à un dossier | Refus, même pour un dossier annulé |

Les tarifs sont en DH entiers. Modifier le tarif d’une voiture conserve le montant des dossiers existants. Réenregistrer un dossier recalcule son montant aux tarifs du jour.

## Photos des voitures

Pour une base déjà installée avec l'ancien schéma, importer uniquement **sql/ajouter_photos.sql** une fois. Une nouvelle installation utilise uniquement **sql/autorent.sql**.

Déposer une image dans photos/ avec une extension en minuscules (.jpg, .jpeg, .png ou .webp). Ouvrir Voitures, choisir Modifier, sélectionner le fichier puis enregistrer. Pour retirer une photo de la fiche, sélectionner Sans photo. Le fichier reste disponible pour les autres voitures.

### Crédits des photos de démonstration sur Wikimedia Commons

- [Dacia Logan](https://commons.wikimedia.org/wiki/File%3ADacia_Logan_Mk3_-_Front_View.jpg) par (G)jabz, [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/).
- [Renault Clio](https://commons.wikimedia.org/wiki/File%3ARenault_Clio_V_1X7A0392.jpg) et [Hyundai Tucson](https://commons.wikimedia.org/wiki/File%3AHyundai_Tucson_%28NX4%29_IMG_3920.jpg) par Alexander Migl, [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/).
