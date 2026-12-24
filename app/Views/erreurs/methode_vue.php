<?php
$type = 'methode';
$contexte = ['methode' => isset($app) ? (string) $app->methode() : '?'];
require dirname(__FILE__) . '/template_erreur.php';
