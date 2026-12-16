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

    /* =====================================
       NOUVELLES FONCTIONNALITÉS
       ===================================== */

    /* Style commun des nouvelles cartes */
    .feature-panel {
      background: #111c30;
      border: 1px solid #1e293b;
      border-radius: 12px;
      padding: 22px;
      margin: 25px 0;
    }

    .feature-panel h3 {
      color: #f8fafc;
      font-size: 1.05rem;
      margin: 0 0 8px;
    }

    .feature-help {
      color: #64748b;
      font-size: 0.85rem;
      margin: 10px 0 0;
    }

    .feature-label {
      color: #84cc16;
      font-size: 0.75rem;
      font-weight: 700;
      letter-spacing: 1px;
      margin: 0 0 10px;
    }

    /* 1. Suivi de progression */
    .progress-heading {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 10px;
      margin-bottom: 17px;
    }

    .progress-heading h3 {
      margin: 0;
    }

    #progress-count {
      color: #a3e635;
      font-size: 0.85rem;
      font-weight: 700;
    }

    .progress-track {
      height: 10px;
      background: #1e293b;
      border-radius: 20px;
      overflow: hidden;
    }

    .progress-fill {
      height: 100%;
      width: 0%;
      background: #84cc16;
      border-radius: 20px;
      transition: width 0.3s ease;
    }

    /* Cases des exercices terminés */
    .done-control {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      cursor: pointer;
      color: #94a3b8;
      font-size: 0.85rem;
    }

    .done-control input {
      width: 17px;
      height: 17px;
      accent-color: #84cc16;
      cursor: pointer;
    }

    .done-control input:checked + span {
      color: #a3e635;
      font-weight: 700;
    }

    /* 2. Minuteur de repos */
    .timer-panel {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 20px;
    }

    .timer-display {
      color: #a3e635;
      font-size: 2.5rem;
      font-weight: 750;
      letter-spacing: 2px;
      margin: 5px 0;
      font-variant-numeric: tabular-nums;
    }

    .timer-start {
      background: #1e293b;
      color: #a3e635;
      border: 1px solid #334155;
      padding: 8px 12px;
      border-radius: 7px;
      cursor: pointer;
      font-weight: 600;
      transition: 0.2s;
    }

    .timer-start:hover {
      background: #334155;
      border-color: #84cc16;
    }

    .timer-stop {
      background: #1e293b;
      color: #f87171;
      border: 1px solid #334155;
      padding: 10px 16px;
      border-radius: 8px;
      cursor: pointer;
      font-weight: 600;
      transition: 0.2s;
    }

    .timer-stop:hover:not(:disabled) {
      background: #334155;
    }

    .timer-stop:disabled {
      opacity: 0.35;
      cursor: not-allowed;
    }

    /* 3. Journal d'entraînement */
    .journal-fields {
      display: grid;
      grid-template-columns: 1fr 2fr;
      gap: 16px;
      margin-top: 18px;
    }

    .journal-fields label {
      display: block;
      color: #94a3b8;
      font-size: 0.85rem;
      font-weight: 600;
      margin-bottom: 8px;
    }

    .journal-fields select,
    .journal-fields textarea {
      width: 100%;
      background: #0b1120;
      color: #e2e8f0;
      border: 1px solid #334155;
      border-radius: 8px;
      padding: 12px;
      font-family: inherit;
      font-size: 0.9rem;
      outline: none;
    }

    .journal-fields select:focus,
    .journal-fields textarea:focus {
      border-color: #84cc16;
    }

    .journal-fields textarea {
      resize: vertical;
      min-height: 100px;
    }

    .journal-save {
      margin-top: 16px;
      padding: 11px 20px;
      border: none;
      border-radius: 8px;
      background: #84cc16;
      color: #0b1120;
      font-weight: 750;
      cursor: pointer;
      transition: 0.2s;
    }

    .journal-save:hover {
      background: #a3e635;
      transform: translateY(-1px);
    }

    #journal-status {
      color: #a3e635;
      font-size: 0.85rem;
      margin-left: 10px;
    }

    .storage-info {
      color: #64748b;
      font-size: 0.78rem;
      margin-top: 14px;
    }

    /* Adaptation mobile des nouvelles fonctionnalités */
    @media (max-width: 600px) {
      .feature-panel {
        padding: 17px;
      }

      .timer-panel {
        align-items: flex-start;
        flex-direction: column;
      }

      .journal-fields {
        grid-template-columns: 1fr;
      }

      #journal-status {
        display: block;
        margin: 12px 0 0;
      }
    }
  </style>
</head>

<body
  data-jour="<?= htmlspecialchars($jour, ENT_QUOTES, 'UTF-8') ?>"
  data-date="<?= date('Y-m-d') ?>"
>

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

    <!-- FONCTIONNALITÉ 1 : SUIVI DE PROGRESSION -->

    <section class="feature-panel progress-panel">

      <div class="progress-heading">
        <h3>Progression de la séance</h3>
        <span id="progress-count">
          0 / <?= count($exercices) ?> exercices terminés
        </span>
      </div>

      <div class="progress-track">
        <div class="progress-fill" id="progress-fill"></div>
      </div>

      <p class="feature-help" id="progress-status">
        Coche les exercices au fur et à mesure de ton entraînement.
      </p>

    </section>


    <!-- FONCTIONNALITÉ 2 : MINUTEUR DE REPOS -->

    <section class="feature-panel timer-panel">

      <div>
        <p class="feature-label">MINUTEUR DE REPOS</p>

        <div class="timer-display" id="timer-display">
          00:00
        </div>

        <p class="feature-help" id="timer-message" aria-live="polite">
          Sélectionne un exercice et lance son temps de repos.
        </p>
      </div>

      <button type="button" class="timer-stop" id="timer-stop" disabled>
        Arrêter le minuteur
      </button>

    </section>


    <!-- TABLEAU DES EXERCICES -->

    <table>

      <tr>
        <th>Exercice</th>
        <th>Séries</th>
        <th>Répétitions</th>
        <th>Repos (s)</th>
        <th>Minuteur</th>
        <th>Terminé</th>
      </tr>

      <?php foreach ($exercices as $e): ?>

        <tr>
          <td><?= htmlspecialchars($e['nom']) ?></td>
          <td><?= $e['series'] ?></td>
          <td><?= $e['reps'] ?></td>
          <td><?= $e['repos'] ?></td>

          <td>
            <button
              type="button"
              class="timer-start"
              data-seconds="<?= (int) $e['repos'] ?>"
            >
              Démarrer
            </button>
          </td>

          <td>
            <label class="done-control">
              <input type="checkbox" class="exercise-done">
              <span>Fait</span>
            </label>
          </td>
        </tr>

      <?php endforeach; ?>

    </table>

    <p>
      <strong><?= $nbSeries ?></strong> séries au total,
      durée estimée : <strong><?= $duree ?> min</strong>.
    </p>


    <!-- FONCTIONNALITÉ 3 : JOURNAL D'ENTRAÎNEMENT -->

    <section class="feature-panel journal-panel">

      <p class="feature-label">SUIVI PERSONNEL</p>

      <h3>Journal d'entraînement</h3>

      <p class="feature-help">
        Garde une trace de tes sensations et de tes performances après cette séance.
      </p>

      <div class="journal-fields">

        <div>
          <label for="effort-select">
            Difficulté ressentie (sur 10)
          </label>

          <select id="effort-select">
            <option value="">Non renseignée</option>
            <option value="1">1 - Très facile</option>
            <option value="2">2 - Facile</option>
            <option value="3">3 - Plutôt facile</option>
            <option value="4">4 - Modérée</option>
            <option value="5">5 - Moyenne</option>
            <option value="6">6 - Assez difficile</option>
            <option value="7">7 - Difficile</option>
            <option value="8">8 - Très difficile</option>
            <option value="9">9 - Extrêmement difficile</option>
            <option value="10">10 - Effort maximal</option>
          </select>
        </div>

        <div>
          <label for="journal-note">
            Notes personnelles
          </label>

          <textarea
            id="journal-note"
            maxlength="1000"
            placeholder="Exemple : bonnes sensations aujourd'hui, augmenter légèrement la charge la prochaine fois..."
          ></textarea>
        </div>

      </div>

      <button type="button" class="journal-save" id="journal-save">
        Enregistrer ma séance
      </button>

      <span id="journal-status" aria-live="polite"></span>

      <p class="storage-info">
        Les informations sont enregistrées localement dans ton navigateur.
        Aucune base de données n'est nécessaire.
      </p>

    </section>

  <?php endif; ?>

  <footer>
    Version : <?= htmlspecialchars($version) ?> · Environnement : <?= htmlspecialchars($env) ?>
  </footer>


  <!-- JAVASCRIPT DES TROIS FONCTIONNALITÉS -->

  <script>
    document.addEventListener('DOMContentLoaded', function () {

      // Les données sont associées au jour sélectionné et à la date actuelle.
      // Cela permet de conserver un suivi différent pour chaque séance.

      const jour = document.body.dataset.jour;
      const date = document.body.dataset.date;

      const storagePrefix = 'planificateur-seances:' + date + ':' + jour;

      const progressKey = storagePrefix + ':progress';
      const journalKey = storagePrefix + ':journal';


      // Fonctions communes de stockage local.

      function loadStorage(key, fallback) {
        try {
          const value = localStorage.getItem(key);
          return value !== null ? JSON.parse(value) : fallback;
        } catch (error) {
          return fallback;
        }
      }

      function saveStorage(key, value) {
        try {
          localStorage.setItem(key, JSON.stringify(value));
          return true;
        } catch (error) {
          return false;
        }
      }


      // =========================================
      // 1. SUIVI DE PROGRESSION
      // =========================================

      const checkboxes = Array.from(
        document.querySelectorAll('.exercise-done')
      );

      const progressCount = document.getElementById('progress-count');
      const progressFill = document.getElementById('progress-fill');
      const progressStatus = document.getElementById('progress-status');

      if (checkboxes.length > 0) {

        // Récupération des exercices déjà cochés.
        const savedProgress = loadStorage(progressKey, []);

        if (Array.isArray(savedProgress)) {
          checkboxes.forEach(function (checkbox, index) {
            checkbox.checked = savedProgress[index] === true;
          });
        }

        // Calcul et actualisation de la progression.
        function updateProgress(save = false) {

          const total = checkboxes.length;

          const completed = checkboxes.filter(function (checkbox) {
            return checkbox.checked;
          }).length;

          const percentage = total > 0
            ? (completed / total) * 100
            : 0;

          progressCount.textContent =
            completed + ' / ' + total + ' exercices terminés';

          progressFill.style.width = percentage + '%';

          // Sauvegarde des cases cochées.
          if (save) {

            const values = checkboxes.map(function (checkbox) {
              return checkbox.checked;
            });

            const saved = saveStorage(progressKey, values);

            progressStatus.textContent = saved
              ? 'Progression enregistrée sur cet appareil.'
              : 'Impossible de sauvegarder la progression.';
          }
        }

        // Actualisation initiale.
        updateProgress();

        // Mise à jour à chaque exercice terminé.
        checkboxes.forEach(function (checkbox) {

          checkbox.addEventListener('change', function () {
            updateProgress(true);
          });

        });
      }


      // =========================================
      // 2. MINUTEUR DE REPOS
      // =========================================

      const timerDisplay = document.getElementById('timer-display');
      const timerMessage = document.getElementById('timer-message');
      const timerStop = document.getElementById('timer-stop');

      let timerInterval = null;
      let remainingSeconds = 0;

      // Conversion des secondes au format MM:SS.
      function formatTime(seconds) {

        const minutes = Math.floor(seconds / 60);
        const remaining = seconds % 60;

        return String(minutes).padStart(2, '0')
          + ':'
          + String(remaining).padStart(2, '0');
      }

      // Arrêt du minuteur.
      function stopTimer() {

        if (timerInterval !== null) {
          clearInterval(timerInterval);
          timerInterval = null;
        }

        remainingSeconds = 0;

        timerDisplay.textContent = '00:00';
        timerStop.disabled = true;

        timerMessage.textContent = 'Minuteur arrêté.';
      }

      // Lancement du compte à rebours.
      function startTimer(seconds, exerciseName) {

        // Si un autre minuteur fonctionne, on l'arrête.
        if (timerInterval !== null) {
          clearInterval(timerInterval);
          timerInterval = null;
        }

        remainingSeconds = Math.max(0, seconds);

        timerDisplay.textContent = formatTime(remainingSeconds);

        if (remainingSeconds <= 0) {

          timerMessage.textContent =
            'Aucun temps de repos indiqué pour cet exercice.';

          timerStop.disabled = true;
          return;
        }

        timerMessage.textContent =
          'Repos après : ' + exerciseName;

        timerStop.disabled = false;

        timerInterval = setInterval(function () {

          remainingSeconds--;

          timerDisplay.textContent = formatTime(remainingSeconds);

          // Fin du compte à rebours.
          if (remainingSeconds <= 0) {

            clearInterval(timerInterval);
            timerInterval = null;

            timerDisplay.textContent = '00:00';

            timerMessage.textContent =
              'Repos terminé ! Tu peux reprendre ton exercice.';

            timerStop.disabled = true;
          }

        }, 1000);
      }

      // Récupération des boutons de chaque exercice.
      const timerButtons = document.querySelectorAll('.timer-start');

      timerButtons.forEach(function (button) {

        button.addEventListener('click', function () {

          const seconds = Number(button.dataset.seconds);

          const row = button.closest('tr');

          const exerciseName = row.querySelector('td').textContent.trim();

          startTimer(seconds, exerciseName);

        });

      });

      // Bouton d'arrêt manuel.
      if (timerStop) {
        timerStop.addEventListener('click', stopTimer);
      }


      // =========================================
      // 3. JOURNAL D'ENTRAÎNEMENT
      // =========================================

      const journalNote = document.getElementById('journal-note');
      const effortSelect = document.getElementById('effort-select');
      const journalSave = document.getElementById('journal-save');
      const journalStatus = document.getElementById('journal-status');

      if (journalNote && effortSelect && journalSave) {

        // Récupération du journal déjà enregistré.
        const savedJournal = loadStorage(journalKey, null);

        if (savedJournal && typeof savedJournal === 'object') {

          if (typeof savedJournal.note === 'string') {
            journalNote.value = savedJournal.note;
          }

          if (typeof savedJournal.effort === 'string') {
            effortSelect.value = savedJournal.effort;
          }
        }

        // Enregistrement des informations de la séance.
        journalSave.addEventListener('click', function () {

          const journal = {
            note: journalNote.value,
            effort: effortSelect.value
          };

          const saved = saveStorage(journalKey, journal);

          journalStatus.textContent = saved
            ? 'Séance enregistrée avec succès !'
            : 'Erreur : impossible d’enregistrer les informations.';
        });
      }

    });
  </script>

</body>
</html>