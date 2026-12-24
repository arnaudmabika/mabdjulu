# Exemple d'application métier

Les 54 migrations qui se trouvaient dans `app/Database/Migrations/` sont ici.
Elles appartiennent à l'application GRH/comptabilité d'origine et ne font pas
partie du cadre générique.

Pour les réutiliser dans une application métier, copiez-les dans
`app/Database/Migrations/` puis lancez `php mabika app`. Le namespace
`App\Database\Migrations` reste inchangé.

Une application vierge n'a aucune migration dans `app/Database/Migrations/`.
