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
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Planificateur de séances</title>

  <style>
    * {
      box-sizing: border-box;
    }

    body {
      font-family: 'Segoe UI', Arial, sans-serif;
      background: #0b1120;
      color: #e2e8f0;
      max-width: 900px;
      margin: 0 auto;
      padding: 50px 24px;
      min-height: 100vh;
    }

    /* En-tête */
    h1 {
      font-size: 2rem;
      font-weight: 750;
      color: #f8fafc;
      margin-bottom: 8px;
      letter-spacing: -1px;
    }

    h1::before {
      content: "◆";
      color: #84cc16;
      font-size: 1.3rem;
      margin-right: 12px;
    }

    /* Navigation des jours */
    nav {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
      margin: 30px 0;
      padding: 16px;
      background: #111c30;
      border: 1px solid #1e293b;
      border-radius: 14px;
    }

    nav a {
      text-decoration: none;
      color: #94a3b8;
      background: #1e293b;
      padding: 10px 18px;
      border-radius: 9px;
      font-size: 0.9rem;
      font-weight: 600;
      transition: all 0.2s ease;
    }

    nav a:hover {
      background: #334155;
      color: #f8fafc;
      transform: translateY(-2px);
    }

    nav a.actif {
      background: #84cc16;
      color: #0b1120;
      font-weight: 750;
      box-shadow: 0 4px 14px rgba(132, 204, 22, 0.2);
      text-decoration: none;
    }

    /* Titre de la séance */
    h2 {
      font-size: 1.45rem;
      color: #f8fafc;
      margin: 35px 0 20px;
      padding-left: 14px;
      border-left: 4px solid #84cc16;
    }

    /* Tableau des exercices */
    table {
      width: 100%;
      border-collapse: collapse;
      margin: 25px 0;
      background: #111c30;
      border-radius: 12px;
      overflow: hidden;
      border: 1px solid #1e293b;
    }

    th {
      background: #1e293b;
      color: #84cc16;
      text-align: left;
      padding: 17px 18px;
      font-size: 0.85rem;
      text-transform: uppercase;
      letter-spacing: 0.7px;
      font-weight: 700;
    }

    td {
      padding: 16px 18px;
      border-bottom: 1px solid #1e293b;
      color: #cbd5e1;
      font-size: 0.95rem;
    }

    tr:last-child td {
      border-bottom: none;
    }

    table tr:not(:first-child):hover {
      background: #1a2940;
    }

    /* Statistiques */
    p strong {
      color: #a3e635;
      font-size: 1.05rem;
    }

    body > p {
      background: #111c30;
      border: 1px solid #1e293b;
      padding: 18px 20px;
      border-radius: 12px;
      margin-top: 25px;
      color: #cbd5e1;
    }

    /* Pied de page */
    footer {
      margin-top: 50px;
      padding-top: 20px;
      border-top: 1px solid #1e293b;
      color: #64748b;
      font-size: 0.8rem;
      text-align: center;
    }

    /* Adaptation mobile */
    @media (max-width: 600px) {
      body {
        padding: 30px 15px;
      }

      h1 {
        font-size: 1.65rem;
      }

      nav {
        gap: 7px;
        padding: 12px;
      }

      nav a {
        padding: 9px 12px;
        font-size: 0.82rem;
      }

      h2 {
        font-size: 1.2rem;
      }

      table {
        display: block;
        overflow-x: auto;
        white-space: nowrap;
      }

      th, td {
        padding: 13px 12px;
        font-size: 0.85rem;
      }
    }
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
      <tr>
        <th>Exercice</th>
        <th>Séries</th>
        <th>Répétitions</th>
        <th>Repos (s)</th>
      </tr>

      <?php foreach ($exercices as $e): ?>
        <tr>
          <td><?= htmlspecialchars($e['nom']) ?></td>
          <td><?= $e['series'] ?></td>
          <td><?= $e['reps'] ?></td>
          <td><?= $e['repos'] ?></td>
        </tr>
      <?php endforeach; ?>
    </table>

    <p>
      <strong><?= $nbSeries ?></strong> séries au total,
      durée estimée : <strong><?= $duree ?> min</strong>.
    </p>
  <?php endif; ?>

  <footer>
    Version : <?= htmlspecialchars($version) ?> · Environnement : <?= htmlspecialchars($env) ?>
  </footer>
</body>
</html>