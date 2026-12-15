<?php
require __DIR__ . '/../src/functions.php';

$echecs = 0;

function verifier(string $libelle, bool $condition): void
{
    global $echecs;
    echo ($condition ? 'OK  ' : 'KO  ') . $libelle . PHP_EOL;
    if (!$condition) {
        $echecs++;
    }
}

// Tests des jours
verifier('lundi est un jour valide', jour_valide('lundi'));
verifier('"blabla" n\'est pas un jour valide', !jour_valide('blabla'));
verifier('jour_courant(1) = lundi', jour_courant(1) === 'lundi');
verifier('jour_courant(7) = dimanche', jour_courant(7) === 'dimanche');

// Tests des calculs
$exemple = [
    ['series' => 4, 'repos' => 60],
    ['series' => 3, 'repos' => 60],
];
verifier('total_series = 7', total_series($exemple) === 7);
verifier('duree_estimee = 12 min', duree_estimee($exemple) === 12);   // 7 x 100 s = 700 s = 11,67 -> 12

// Tests du programme
verifier('mercredi est un jour de repos', programme()['mercredi']['exercices'] === []);
verifier('lundi contient des exercices', count(programme()['lundi']['exercices']) > 0);

// Code de sortie : 0 = succès, 1 = échec (c'est ce que lit la CI)
exit($echecs > 0 ? 1 : 0);