<?php
$type = 'vue';
$contexte = ['vue' => isset($lien) ? (string) $lien : (string) ($type_erreur ?? '?')];
require dirname(__FILE__) . '/template_erreur.php';
