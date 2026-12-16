<?php

require __DIR__ . '/../src/functions.php';

$reussites = 0;
$echecs = 0;

/**
 * Vérifie une condition et affiche son résultat.
 */
function verifier(string $libelle, bool $condition): void
{
    global $reussites, $echecs;

    if ($condition) {
        echo "OK  " . $libelle . PHP_EOL;
        $reussites++;
    } else {
        echo "KO  " . $libelle . PHP_EOL;
        $echecs++;
    }
}

/**
 * Vérifie qu'une action déclenche une exception du type attendu.
 */
function verifier_exception(
    string $libelle,
    callable $action,
    string $exceptionAttendue
): void {
    try {
        $action();
        verifier($libelle, false);
    } catch (Throwable $exception) {
        verifier(
            $libelle,
            $exception instanceof $exceptionAttendue
        );
    }
}


// ==================================================
// 1. TESTS DES JOURS DE LA SEMAINE
// ==================================================

echo PHP_EOL . "=== JOURS DE LA SEMAINE ===" . PHP_EOL;

// Vérification des sept jours.
verifier(
    'La semaine contient exactement 7 jours',
    count(JOURS) === 7
);

// Vérification de tous les jours autorisés.
$tousValides = true;

foreach (JOURS as $jour) {
    if (!jour_valide($jour)) {
        $tousValides = false;
        break;
    }
}

verifier(
    'Tous les jours de la semaine sont reconnus',
    $tousValides
);

// Vérification des entrées invalides.
verifier(
    'Les noms inconnus, vides ou mal écrits sont refusés',
    !jour_valide('blabla')
        && !jour_valide('')
        && !jour_valide('Lundi')
);

// Vérification de la correspondance entre numéro et jour.
verifier(
    'Le numéro 1 correspond à lundi',
    jour_courant(1) === 'lundi'
);

verifier(
    'Le numéro 4 correspond à jeudi',
    jour_courant(4) === 'jeudi'
);

verifier(
    'Le numéro 7 correspond à dimanche',
    jour_courant(7) === 'dimanche'
);

// Vérification automatique du jour actuel.
$numeroAujourdhui = (int) date('N');

verifier(
    'Sans argument, le jour courant correspond à la date actuelle',
    jour_courant() === JOURS[$numeroAujourdhui - 1]
);

// Vérification des limites.
verifier_exception(
    'Le numéro 0 déclenche une exception',
    fn() => jour_courant(0),
    InvalidArgumentException::class
);

verifier_exception(
    'Le numéro 8 déclenche une exception',
    fn() => jour_courant(8),
    InvalidArgumentException::class
);


// ==================================================
// 2. TESTS DE COHÉRENCE DU PROGRAMME
// ==================================================

echo PHP_EOL . "=== PROGRAMME HEBDOMADAIRE ===" . PHP_EOL;

$programme = programme();

// Vérification de la présence et de l'ordre des sept jours.
verifier(
    'Le programme contient les 7 jours dans le bon ordre',
    array_keys($programme) === JOURS
);

// Vérification de la structure des séances et des exercices.
$structureValide = true;

foreach (JOURS as $jour) {

    if (
        !isset($programme[$jour]['titre'], $programme[$jour]['exercices'])
        || !is_string($programme[$jour]['titre'])
        || trim($programme[$jour]['titre']) === ''
        || !is_array($programme[$jour]['exercices'])
    ) {
        $structureValide = false;
        break;
    }

    foreach ($programme[$jour]['exercices'] as $exercice) {

        if (
            !isset(
                $exercice['nom'],
                $exercice['series'],
                $exercice['reps'],
                $exercice['repos']
            )
            || !is_string($exercice['nom'])
            || trim($exercice['nom']) === ''
            || !is_int($exercice['series'])
            || $exercice['series'] <= 0
            || !is_int($exercice['reps'])
            || $exercice['reps'] <= 0
            || !is_int($exercice['repos'])
            || $exercice['repos'] < 0
        ) {
            $structureValide = false;
            break 2;
        }
    }
}

verifier(
    'Toutes les séances et tous les exercices possèdent des données cohérentes',
    $structureValide
);

// Vérification des jours de repos.
$joursRepos = [];

foreach (JOURS as $jour) {
    if ($programme[$jour]['exercices'] === []) {
        $joursRepos[] = $jour;
    }
}

verifier(
    'Les jours de repos sont mercredi, samedi et dimanche',
    $joursRepos === ['mercredi', 'samedi', 'dimanche']
);

// Vérification des jours d'entraînement.
$joursEntrainement = [];

foreach (JOURS as $jour) {
    if (count($programme[$jour]['exercices']) > 0) {
        $joursEntrainement[] = $jour;
    }
}

verifier(
    'Quatre jours de la semaine comportent des entraînements',
    count($joursEntrainement) === 4
);

// Vérification du nombre d'exercices par séance.
$nombreExercicesCorrect = true;

foreach ($joursEntrainement as $jour) {
    if (count($programme[$jour]['exercices']) !== 4) {
        $nombreExercicesCorrect = false;
        break;
    }
}

verifier(
    'Chaque séance contient 4 exercices',
    $nombreExercicesCorrect
);


// ==================================================
// 3. TESTS DES CALCULS ET STATISTIQUES
// ==================================================

echo PHP_EOL . "=== CALCULS ET STATISTIQUES ===" . PHP_EOL;

// Exemple indépendant pour tester les calculs.
$exemple = [
    ['series' => 4, 'reps' => 8,  'repos' => 60],
    ['series' => 3, 'reps' => 12, 'repos' => 60],
];

// 7 séries au total.
verifier(
    'Le total des séries est correctement calculé',
    total_series($exemple) === 7
);

// Une liste vide ne doit produire aucune série.
verifier(
    'Une séance vide contient 0 série',
    total_series([]) === 0
);

// 7 séries de 100 secondes = 700 secondes = 11,67 minutes.
// L'arrondi supérieur donne 12 minutes.
verifier(
    'La durée estimée est correctement arrondie à 12 minutes',
    duree_estimee($exemple) === 12
);

// Une séance vide a une durée nulle.
verifier(
    'Une séance vide a une durée estimée de 0 minute',
    duree_estimee([]) === 0
);

// Vérification sur une véritable séance du programme.
$lundi = $programme['lundi'];

verifier(
    'La séance du lundi contient bien 13 séries',
    total_series($lundi['exercices']) === 13
);

// 1465 secondes, soit 24,42 minutes, arrondies à 25 minutes.
verifier(
    'La séance du lundi est estimée à 25 minutes',
    duree_estimee($lundi['exercices']) === 25
);

// Vérification du volume total de la semaine.
$totalHebdomadaire = 0;

foreach ($programme as $seance) {
    $totalHebdomadaire += total_series($seance['exercices']);
}

verifier(
    'Le programme hebdomadaire contient 53 séries au total',
    $totalHebdomadaire === 53
);


// ==================================================
// BILAN FINAL
// ==================================================

echo PHP_EOL;
echo "====================================" . PHP_EOL;
echo "RÉSULTAT DES TESTS" . PHP_EOL;
echo "====================================" . PHP_EOL;

echo "Tests réussis : " . $reussites . PHP_EOL;
echo "Tests échoués : " . $echecs . PHP_EOL;
echo "Total         : " . ($reussites + $echecs) . PHP_EOL;

if ($echecs === 0) {
    echo PHP_EOL . "SUCCÈS : Tous les tests sont validés !" . PHP_EOL;
} else {
    echo PHP_EOL . "ÉCHEC : Certains tests ne sont pas validés." . PHP_EOL;
}

// Code de sortie utilisé par la CI.
// 0 = succès, 1 = échec.
exit($echecs > 0 ? 1 : 0);