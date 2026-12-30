<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $pages[$page] ?> · AutoRent</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style type="text/tailwindcss">
        @layer base {
            label { @apply block text-sm font-medium; }
            input:not([type=checkbox]), select { @apply w-full rounded-lg border border-slate-300 p-2.5 bg-white text-sm font-normal; }
            input[type=checkbox] { @apply accent-teal-700 size-4; }
        }
        @layer components {
            .carte { @apply rounded-2xl border border-slate-200 bg-white p-5 shadow-sm; }
            .bouton { @apply rounded-lg bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800; }
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-900">
<header class="bg-slate-950 text-white">
    <nav class="mx-auto max-w-6xl flex flex-wrap items-center gap-4 p-5 text-sm">
        <a href="?" class="mr-auto text-2xl font-black tracking-tight">Auto<span class="text-teal-300">Rent</span></a>
        <?php foreach ($pages as $cle => $titre): ?>
            <a class="<?= $page === $cle ? 'text-teal-300 font-bold' : 'text-slate-300' ?>" href="?page=<?= $cle ?>"><?= $titre ?></a>
        <?php endforeach ?>
    </nav>
</header>
<main class="mx-auto max-w-6xl p-5 py-9">
    <h1 class="mb-6 text-3xl font-bold tracking-tight"><?= $pages[$page] ?></h1>
    <?php if ($erreur || $message): ?>
        <p role="alert" class="mb-5 rounded-lg p-4 <?= $erreur ? 'bg-red-100 text-red-900' : 'bg-teal-100 text-teal-900' ?>">
            <?= echapper_html($erreur ?: $message) ?>
        </p>
    <?php endif ?>
    <div class="grid items-start gap-7 lg:grid-cols-[360px_1fr]">
        <?php require __DIR__ . '/formulaire.php' ?>
        <section class="min-w-0 space-y-4">
            <form method="get" class="flex flex-wrap gap-2">
                <input type="hidden" name="page" value="<?= $page ?>">
                <input class="flex-1 min-w-40" name="recherche" aria-label="Recherche" value="<?= echapper_html($recherche) ?>"
                       placeholder="<?= $page === 'voitures' ? 'Modèle ou plaque' : 'Nom du client' ?>">
                <?php if ($page !== 'clients'): ?>
                    <select class="sm:w-auto" name="etat" aria-label="Filtre">
                        <option value="">Toutes</option>
                        <?php if ($page === 'reservations'): ?>
                            <option value="actives" <?= $etat === 'actives' ? 'selected' : '' ?>>Confirmées</option>
                            <option value="annulees" <?= $etat === 'annulees' ? 'selected' : '' ?>>Annulées</option>
                        <?php else: ?>
                            <option value="economique" <?= $etat === 'economique' ? 'selected' : '' ?>>300 DH/j ou moins</option>
                        <?php endif ?>
                    </select>
                <?php endif ?>
                <button class="bouton">Rechercher</button>
            </form>
            <?php if (!$fiches): ?>
                <p class="carte text-slate-500">Aucun résultat. Ajoutez une fiche ou changez votre recherche.</p>
            <?php endif ?>
            <?php foreach ($fiches as $ficheListe): ?>
                <?php require __DIR__ . '/fiche.php' ?>
            <?php endforeach ?>
        </section>
    </div>
</main>
</body>
</html>
