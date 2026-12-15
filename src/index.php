<?php
require __DIR__ . '/functions.php';
date_default_timezone_set('Europe/Paris');

// 1. Quel jour afficher ? ?jour=mardi dans l'URL, sinon aujourd'hui.
$demande = $_GET['jour'] ?? '';
$jour = (is_string($demande) && jour_valide($demande)) ? $demande : jour_courant();

// 2. Les données du jour et les calculs.
$seance    = programme()[$jour];
$exercices = $seance['exercices'];
$nbSeries  = total_series($exercices);
$duree     = duree_estimee($exercices);

// 3. Infos techniques (utiles pour la démo du pipeline).
$version = getenv('APP_VERSION') ?: 'dev';
$conf    = @parse_ini_file('/var/www/.env') ?: [];
$env     = $conf['APP_ENV'] ?? 'non configuré';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <title>Planificateur de séances</title>
  <style>
    body { font-family: sans-serif; max-width: 720px; margin: 2rem auto; padding: 0 1rem; }
    nav a { margin-right: .6rem; text-decoration: none; }
    nav a.actif { font-weight: bold; text-decoration: underline; }
    table { border-collapse: collapse; width: 100%; margin: 1rem 0; }
    th, td { border: 1px solid #ccc; padding: .4rem .6rem; text-align: left; }
    footer { margin-top: 2rem; color: #666; font-size: .85rem; }
  </style>
</head>
<body>
  <h1>Planificateur de séances</h1>

  <nav>
    <?php foreach (JOURS as $j): ?>
      <a href="?jour=<?= $j ?>" class="<?= $j === $jour ? 'actif' : '' ?>"><?= ucfirst($j) ?></a>
    <?php endforeach; ?>
  </nav>

  <h2><?= ucfirst($jour) ?> : <?= htmlspecialchars($seance['titre']) ?></h2>

  <?php if (count($exercices) === 0): ?>
    <p>Jour de repos : récupération et sommeil !</p>
  <?php else: ?>
    <table>
      <tr><th>Exercice</th><th>Séries</th><th>Répétitions</th><th>Repos (s)</th></tr>
      <?php foreach ($exercices as $e): ?>
        <tr>
          <td><?= htmlspecialchars($e['nom']) ?></td>
          <td><?= $e['series'] ?></td>
          <td><?= $e['reps'] ?></td>
          <td><?= $e['repos'] ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
    <p><strong><?= $nbSeries ?></strong> séries au total, durée estimée : <strong><?= $duree ?> min</strong>.</p>
  <?php endif; ?>

  <footer>
    Version : <?= htmlspecialchars($version) ?> · Environnement : <?= htmlspecialchars($env) ?>
  </footer>
</body>
</html>