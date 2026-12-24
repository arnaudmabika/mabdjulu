<?php
$type = 'controleur';
$contexte = [
    'classe' => isset($app) ? (string) $app->classe() : '?',
    'fichier' => isset($app) ? (string) $app->fichierControleur() : '',
];
require dirname(__FILE__) . '/template_erreur.php';
