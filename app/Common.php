<?php

/**
 * « Master helper » du framework.
 *
 * Ce fichier est chargé au démarrage et permet d'ajouter des fonctions
 * procédurales globales, ou de remplacer une fonction du CORE par la vôtre
 * (chaque définition est protégée par function_exists()).
 *
 * ZONE PERSONNALISABLE : c'est l'emplacement prévu pour les helpers d'une
 * application. Les helpers de framework additionnels vont dans app/Extras/.
 */

//======================================================
if (!function_exists('nombreEnLettres')) {
	/**
	 * Convertit un nombre en toutes lettres (français).
	 *
	 * @param float|int|string $montant Nombre à convertir.
	 * @return string Ex. : « deux millions cinq cent mille »
	 */
	function nombreEnLettres(float|int|string $montant): string
	{
		return service(\App\Extras\Services\Formatteur::class)->nombreEnLettres($montant);
	}
}

//======================================================
if (!function_exists('montant')) {
	/**
	 * Formate un nombre : séparateur de milliers (espace) et virgule
	 * décimale, selon le format attendu par formatMil().
	 */
	function montant(float|int|string|null $valeur, int $decimales = 0): string
	{
		return service(\App\Extras\Services\Formatteur::class)->montant($valeur, $decimales);
	}
}

//======================================================
if (!function_exists('deviseActive')) {
	/**
	 * Devise d'affichage : préférence de session, puis APP_DEVISE (.env),
	 * puis « EUR » par défaut.
	 */
	function deviseActive(): string
	{
		return service(\App\Extras\Services\Formatteur::class)->deviseActive();
	}
}

//======================================================
if (!function_exists('montantDevise')) {
	/** Montant suivi de la devise active (ex. « 1 250 000 EUR »). */
	function montantDevise(float|int|string|null $valeur, int $decimales = 0): string
	{
		return service(\App\Extras\Services\Formatteur::class)->montantDevise($valeur, $decimales);
	}
}
