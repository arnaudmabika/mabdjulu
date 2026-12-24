<?php 
namespace App\Perso;
use \PDO;

/**
 * Traits communs pour les contrôleurs et modèles.
 * 
 * Fournit les propriétés de base (validité), les helpers de session et les
 * utilitaires de formatage. Aucune notion métier ici.
 */
trait TraitsCommuns {
  public string $validite = 'Y';
  public string $invalidite = 'N';
  public string $annule = 'A';
  
	public string $mois_fr2 = 'Janvier';
	  public string $end_ligne = "\n";
  public string $photo = 'defaut.png';
	public string $non = 'NON';
	public string $oui = 'OUI';
	public int $valeur_zero = 0;
	public mixed $valeur_null = null;
	public mixed $null = null;
	public int $valeur_un = 1;

	public mixed $formulaire = null;
	public mixed $validation = null;
	public mixed $pagination = null;

	public mixed $sess = null;
	public mixed $file = null;
	public mixed $post = null;
	public mixed $form = null;
	public mixed $valid = null;
	public mixed $get = null;
	public mixed $col = null;
	protected mixed $tab = null;

	public int $limit_debut = 0;
	public int $limit_fin = 5000;

	public string $inconnu = 'Inconnu';

	// ── Accesseurs ────────────────────────────────────────────────

	public function pdo(): ?PDO
	{
		return \App\Models\BaseModels::sqlite();
	}

	public function sess(): SessionManager
	{
		return $this->sess = new SessionManager();
	}

	public function post(): PostRequest
	{
		return $this->post = new PostRequest();
	}

	public function form(): FormValidationPerso
	{
		return $this->form = new FormValidationPerso();
	}

	public function moisFr2(): ?string
	{
		return $this->mois_fr2;
	}

	/**
	 * Limite une chaîne à $n caractères en préservant les mots.
	 */
	public function Character_limiter(string $str, int $n = 500, string $end_char = ' &#8230;'): string
	{
		if (strlen($str) < $n) {
			return $str;
		}
		$str = preg_replace('/ {2,}/', ' ', str_replace(array("\r", "\n", "\r\n", "\t", "\x0B", "\x0C"), ' ', $str)) ?? $str;
		if (strlen($str) <= $n) {
			return $str;
		}
		$out = '';
		foreach (explode(' ', trim($str)) as $val) {
			$out .= $val.' ';
			if (strlen($out) >= $n) {
				$out = trim($out);
				return (strlen($out) === strlen($str)) ? $out : $out.' '.$end_char;
			}
		}
		return $out;
	}

	// ── Debug ─────────────────────────────────────────────────────

	/**
	 * Affichage formaté pour debug tableau.
	 */
	public function affichage_pre_array(mixed $variable, bool $vardump = false): void
	{
		\preuve($variable, $vardump);
	}

	// ── Flash / Notifications ─────────────────────────────────────

	/**
	 * Notification de succès après rechargement.
	 */
	public function recharge_notification(?string $notification = null): void
	{
		$notification = $notification ?? (new \App\Perso\Language())->laLang('flash_succes_enregistrement');
		if (function_exists('setFlash')) {
			setFlash('notifs_gritter', $notification);
			return;
		}
		$_SESSION["notifs_gritter"]['num'] = 1;
		$_SESSION["notifs_gritter"]['msg'] = $notification;
	}

	// ── Erreurs ───────────────────────────────────────────────────

	/**
	 * Wrapper ErreursPerso::catchError().
	 */
	public function catchError(mixed $e = null, bool $jumelage = false): ?string
	{
		return \App\Perso\ErreursPerso::catchError($e, $jumelage);
	}
}
