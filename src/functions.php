<?php

const JOURS = ['lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche'];

/**
 * Retourne le programme complet de la semaine.
 * Chaque exercice contient son nom, ses séries, ses répétitions et son temps de repos.
 */
function programme(): array
{
    return [
        'lundi' => ['titre' => 'Pectoraux / Triceps', 'exercices' => [
            ['nom' => 'Développé couché',              'series' => 4, 'reps' => 8,  'repos' => 90],
            ['nom' => 'Développé incliné haltères',    'series' => 3, 'reps' => 10, 'repos' => 75],
            ['nom' => 'Dips',                          'series' => 3, 'reps' => 10, 'repos' => 60],
            ['nom' => 'Extension triceps à la poulie', 'series' => 3, 'reps' => 12, 'repos' => 60],
        ]],

        'mardi' => ['titre' => 'Dos / Biceps', 'exercices' => [
            ['nom' => 'Tractions',         'series' => 4, 'reps' => 8,  'repos' => 90],
            ['nom' => 'Rowing barre',      'series' => 4, 'reps' => 10, 'repos' => 75],
            ['nom' => 'Tirage horizontal', 'series' => 3, 'reps' => 12, 'repos' => 60],
            ['nom' => 'Curl barre',        'series' => 3, 'reps' => 12, 'repos' => 60],
        ]],

        'mercredi' => ['titre' => 'Repos', 'exercices' => []],

        'jeudi' => ['titre' => 'Jambes', 'exercices' => [
            ['nom' => 'Squat',             'series' => 4, 'reps' => 8,  'repos' => 120],
            ['nom' => 'Presse à cuisses',  'series' => 3, 'reps' => 12, 'repos' => 90],
            ['nom' => 'Fentes',            'series' => 3, 'reps' => 10, 'repos' => 60],
            ['nom' => 'Leg curl',          'series' => 3, 'reps' => 12, 'repos' => 60],
        ]],

        'vendredi' => ['titre' => 'Épaules / Abdos', 'exercices' => [
            ['nom' => 'Développé militaire',  'series' => 4, 'reps' => 8,  'repos' => 90],
            ['nom' => 'Élévations latérales', 'series' => 3, 'reps' => 15, 'repos' => 45],
            ['nom' => 'Oiseau',               'series' => 3, 'reps' => 15, 'repos' => 45],
            ['nom' => 'Crunch',               'series' => 3, 'reps' => 20, 'repos' => 30],
        ]],

        'samedi'   => ['titre' => 'Repos', 'exercices' => []],
        'dimanche' => ['titre' => 'Repos', 'exercices' => []],
    ];
}

/**
 * Vérifie si un nom correspond à un jour de la semaine.
 */
function jour_valide(string $jour): bool
{
    return in_array($jour, JOURS, true);
}

/**
 * Retourne le jour correspondant à son numéro ISO :
 * 1 = lundi, 7 = dimanche.
 *
 * Sans argument, utilise le jour actuel.
 *
 * @throws InvalidArgumentException Si le numéro est inférieur à 1 ou supérieur à 7.
 */
function jour_courant(?int $numero = null): string
{
    $numero ??= (int) date('N');

    if ($numero < 1 || $numero > count(JOURS)) {
        throw new InvalidArgumentException(
            'Le numéro du jour doit être compris entre 1 et 7.'
        );
    }

    return JOURS[$numero - 1];
}

/**
 * Calcule le nombre total de séries d'une séance.
 */
function total_series(array $exercices): int
{
    $total = 0;

    foreach ($exercices as $exercice) {
        $total += $exercice['series'];
    }

    return $total;
}

/**
 * Estime la durée d'une séance en minutes.
 * Chaque série représente 40 secondes d'effort
 * auxquelles s'ajoute le temps de repos indiqué.
 *
 * Le résultat est arrondi à la minute supérieure.
 */
function duree_estimee(array $exercices): int
{
    $secondes = 0;

    foreach ($exercices as $exercice) {
        $secondes += $exercice['series'] * (40 + $exercice['repos']);
    }

    return (int) ceil($secondes / 60);
}