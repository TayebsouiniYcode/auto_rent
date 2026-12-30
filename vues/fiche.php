<article class="carte break-words">
    <?php if ($page === 'clients'): ?>
        <h3 class="font-bold"><?= echapper_html($ficheListe['nom']) ?></h3>
        <p><?= echapper_html($ficheListe['email']) ?> · <?= echapper_html($ficheListe['telephone']) ?></p>
    <?php elseif ($page === 'voitures'): ?>
        <?php if (!empty($ficheListe['photo'])): ?>
            <img class="mb-4 w-full rounded-xl bg-slate-100 max-h-72 object-contain"
                 src="photos/<?= rawurlencode($ficheListe['photo']) ?>"
                 alt="<?= echapper_html($ficheListe['modele']) ?>" loading="lazy">
        <?php endif ?>
        <h3 class="font-bold"><?= echapper_html($ficheListe['modele']) ?></h3>
        <p><?= echapper_html($ficheListe['immatriculation']) ?> · <?= formater_montant_dh($ficheListe['tarif']) ?>/jour</p>
    <?php else: ?>
        <div class="flex flex-wrap justify-between gap-2 font-bold">
            <h3>N° <?= $ficheListe['id'] ?> · <?= echapper_html($ficheListe['nom']) ?></h3>
            <span class="text-teal-700"><?= formater_montant_dh($ficheListe['montant']) ?></span>
        </div>
        <p class="my-2 text-sm text-slate-500">
            <?= $ficheListe['annulee'] ? 'Annulée' : 'Confirmée' ?> ·
            <?= echapper_html($ficheListe['debut']) ?> → <?= echapper_html($ficheListe['fin']) ?>
        </p>
        <?php foreach ($ficheListe['vehicules'] as $vehicule): ?>
            <p><?= echapper_html($vehicule) ?></p>
        <?php endforeach ?>
    <?php endif ?>

    <?php if (empty($ficheListe['annulee'])): ?>
        <form method="post" action="?page=<?= $page ?>&amp;id=<?= $ficheListe['id'] ?>"
              class="mt-4 flex gap-5 border-t pt-3 text-sm font-semibold"
              onsubmit="return confirm('Confirmer cette action ?')">
            <input type="hidden" name="jeton" value="<?= echapper_html($_SESSION['jeton']) ?>">
            <a class="text-teal-700" href="?page=<?= $page ?>&amp;id=<?= $ficheListe['id'] ?>">Modifier</a>
            <button class="text-red-700" name="action" value="retirer">
                <?= $page === 'reservations' ? 'Annuler la réservation' : 'Supprimer' ?>
            </button>
        </form>
    <?php endif ?>
</article>
