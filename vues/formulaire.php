<form method="post" class="carte space-y-4" action="?page=<?= $page ?><?= $idFiche ? '&amp;id=' . $idFiche : '' ?>">
    <h2 class="text-xl font-bold"><?= $idFiche ? "Modifier la fiche n° $idFiche" : 'Ajouter une fiche' ?></h2>
    <input type="hidden" name="jeton" value="<?= echapper_html($_SESSION['jeton']) ?>">
    <input type="hidden" name="action" value="enregistrer">

    <?php if ($page === 'clients'): ?>
        <label>Nom complet
            <input required name="nom" maxlength="100" value="<?= echapper_html(lire_champ($fiche, 'nom')) ?>">
        </label>
        <label>E-mail
            <input required type="email" name="email" value="<?= echapper_html(lire_champ($fiche, 'email')) ?>">
        </label>
        <label>Téléphone
            <input required type="tel" name="telephone" value="<?= echapper_html(lire_champ($fiche, 'telephone')) ?>">
        </label>
    <?php elseif ($page === 'voitures'): ?>
        <label>Marque et modèle
            <input required name="modele" value="<?= echapper_html(lire_champ($fiche, 'modele')) ?>">
        </label>
        <label>Immatriculation
            <input required name="immatriculation" value="<?= echapper_html(lire_champ($fiche, 'immatriculation')) ?>">
        </label>
        <label>Tarif journalier (DH)
            <input required type="number" min="1" name="tarif" value="<?= echapper_html(lire_champ($fiche, 'tarif')) ?>">
        </label>
        <label>Photo de la voiture
            <select name="photo">
                <option value="">Sans photo</option>
                <?php foreach ($photosDisponibles as $nomPhoto): ?>
                    <option value="<?= echapper_html($nomPhoto) ?>"
                        <?= lire_champ($fiche, 'photo') === $nomPhoto ? 'selected' : '' ?>>
                        <?= echapper_html($nomPhoto) ?>
                    </option>
                <?php endforeach ?>
            </select>
        </label>
        <p class="text-xs text-slate-500">Pour ajouter une image, placez-la dans photos/ puis rechargez cette page.</p>
    <?php else: ?>
        <label>Client
            <select required name="client_id">
                <option value="">Choisir un client</option>
                <?php foreach ($clients as $client): ?>
                    <option value="<?= $client['id'] ?>" <?= ($fiche['client_id'] ?? '') == $client['id'] ? 'selected' : '' ?>>
                        <?= echapper_html($client['nom']) ?> · <?= echapper_html($client['telephone']) ?>
                    </option>
                <?php endforeach ?>
            </select>
        </label>
        <label>Départ inclus
            <input required type="date" name="debut" value="<?= echapper_html(lire_champ($fiche, 'debut')) ?>">
        </label>
        <label>Retour exclu
            <input required type="date" name="fin" value="<?= echapper_html(lire_champ($fiche, 'fin')) ?>">
        </label>
        <fieldset class="space-y-2">
            <legend class="text-sm font-semibold">Voitures · une ou plusieurs</legend>
            <!-- Les crochets regroupent les cases cochées dans un tableau PHP. -->
            <?php foreach ($voitures as $voiture): ?>
                <label class="flex flex-wrap gap-2 items-center rounded-lg bg-slate-50 p-3">
                    <input type="checkbox" name="voiture_ids[]" value="<?= $voiture['id'] ?>"
                        <?= in_array($voiture['id'], $voituresCochees) ? 'checked' : '' ?>>
                    <?php if (!empty($voiture['photo'])): ?>
                        <img class="h-12 w-16 rounded-md object-cover" loading="lazy"
                             src="photos/<?= rawurlencode($voiture['photo']) ?>" alt="">
                    <?php endif ?>
                    <span><?= echapper_html($voiture['modele']) ?><br><small><?= echapper_html($voiture['immatriculation']) ?></small></span>
                    <span class="ml-auto"><?= formater_montant_dh($voiture['tarif']) ?>/j</span>
                </label>
            <?php endforeach ?>
        </fieldset>
        <p class="text-xs text-slate-500">Chaque enregistrement recalcule le montant aux tarifs actuels.</p>
    <?php endif ?>
    <button class="bouton w-full">Enregistrer</button>
    <?php if ($idFiche): ?>
        <a class="block text-center text-sm" href="?page=<?= $page ?>">Quitter la modification</a>
    <?php endif ?>
</form>
