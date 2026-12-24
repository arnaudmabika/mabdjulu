<?php

declare(strict_types=1);

namespace App\Perso;

use DateTime;
use InvalidArgumentException;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Générateur de fausses données autonome, sans dépendance Composer.
 *
 * Remplace l'usage de fakerphp/faker dans les seeders. Le hasard passe par un
 * Randomizer local (Mt19937) : aucune graine globale n'est modifiée, plusieurs
 * instances peuvent coexister et un seed reproductible est possible.
 *
 * Les propriétés magiques ($faker->userName) restent disponibles pour le
 * confort. unique() s'applique à tous les générateurs aléatoires publics : il
 * rend la prochaine valeur unique pour le type du générateur appelé, puis se
 * désactive automatiquement. Les appels non aléatoires (asciify(), locale())
 * ou invalides annulent aussi l'état unique en attente.
 */
final class FakerPerso
{
    /** @var array<string, list<string>> */
    private const PRENOMS = [
        'fr_FR' => [
            'Adrien', 'Amélie', 'Antoine', 'Camille', 'Chloé', 'Claire', 'Élodie',
            'Emma', 'Gabriel', 'Hugo', 'Inès', 'Julien', 'Léa', 'Lucas', 'Manon',
            'Marie', 'Maxime', 'Nathan', 'Nicolas', 'Pauline', 'Quentin', 'Sophie',
            'Thomas', 'Valentin', 'Zoé',
        ],
        'en_US' => [
            'Alice', 'Andrew', 'Anna', 'Benjamin', 'Charlotte', 'Daniel', 'Emily',
            'Ethan', 'Grace', 'Henry', 'Isabella', 'Jack', 'James', 'Lily', 'Michael',
            'Olivia', 'Samuel', 'Sophia', 'William', 'Zoe',
        ],
    ];

    /** @var array<string, list<string>> */
    private const NOMS = [
        'fr_FR' => [
            'Bernard', 'Blanc', 'Bonnet', 'Chevalier', 'Dubois', 'Dupont', 'Durand',
            'Fontaine', 'Fournier', 'Garcia', 'Girard', 'Lambert', 'Laurent',
            'Lefebvre', 'Leroy', 'Martin', 'Mercier', 'Michel', 'Moreau', 'Petit',
            'Richard', 'Robert', 'Roux', 'Simon', 'Thomas',
        ],
        'en_US' => [
            'Anderson', 'Brown', 'Clark', 'Davis', 'Evans', 'Garcia', 'Harris',
            'Jackson', 'Johnson', 'Lewis', 'Martin', 'Miller', 'Moore', 'Robinson',
            'Smith', 'Taylor', 'Thomas', 'Thompson', 'Walker', 'White', 'Wilson',
            'Wright',
        ],
    ];

    /** @var array<string, list<string>> */
    private const VILLES = [
        'fr_FR' => [
            'Paris', 'Lyon', 'Marseille', 'Toulouse', 'Nice', 'Nantes', 'Montpellier',
            'Strasbourg', 'Bordeaux', 'Lille', 'Rennes', 'Reims', 'Toulon', 'Grenoble',
            'Dijon', 'Angers', 'Nîmes', 'Tours',
        ],
        'en_US' => [
            'New York', 'Los Angeles', 'Chicago', 'Houston', 'Phoenix', 'Philadelphia',
            'San Antonio', 'San Diego', 'Dallas', 'Austin', 'Boston', 'Seattle',
            'Denver', 'Miami', 'Atlanta', 'Portland',
        ],
    ];

    /** @var array<string, list<string>> */
    private const PAYS = [
        'fr_FR' => [
            'France', 'Belgique', 'Suisse', 'Canada', 'Luxembourg', 'Espagne',
            'Italie', 'Allemagne', 'Maroc', 'Sénégal', 'Côte d’Ivoire', 'Tunisie',
        ],
        'en_US' => [
            'United States', 'Canada', 'United Kingdom', 'France', 'Germany',
            'Spain', 'Italy', 'Belgium', 'Morocco', 'Senegal', 'Tunisia', 'Australia',
        ],
    ];

    /** @var array<string, list<string>> */
    private const RUES = [
        'fr_FR' => [
            'des Lilas', 'de la République', 'du Moulin', 'Victor Hugo',
            'de l’Église', 'des Écoles', 'Jean Jaurès', 'de la Gare', 'du Château',
            'des Roses',
        ],
        'en_US' => [
            'Oak Street', 'Maple Avenue', 'Cedar Lane', 'Pine Road', 'Elm Street',
            'Washington Avenue', 'Lake Drive', 'Hill Road', 'Park Lane', 'Sunset Boulevard',
        ],
    ];

    /** @var array<string, list<string>> */
    private const METIERS = [
        'fr_FR' => [
            'Développeur', 'Développeuse', 'Chef de projet', 'Comptable', 'Infirmier',
            'Enseignant', 'Commercial', 'Designer', 'Architecte', 'Médecin',
            'Journaliste', 'Avocat', 'Technicien', 'Responsable qualité',
        ],
        'en_US' => [
            'Developer', 'Project manager', 'Accountant', 'Nurse', 'Teacher',
            'Sales representative', 'Designer', 'Architect', 'Doctor', 'Journalist',
            'Lawyer', 'Technician', 'Quality manager',
        ],
    ];

    /** @var array<string, list<string>> */
    private const MOTS = [
        'fr_FR' => [
            'projet', 'maison', 'soleil', 'rivière', 'montagne', 'jardin', 'fenêtre',
            'chemin', 'lumière', 'histoire', 'travail', 'équipe', 'réseau', 'système',
            'donnée', 'service', 'client', 'produit', 'marché', 'ville', 'école',
            'livre', 'musique', 'couleur', 'voyage', 'matin', 'soirée', 'semaine',
            'année', 'temps', 'espace', 'nature', 'forêt', 'plage', 'nuage', 'pluie',
            'vent', 'neige', 'étoile', 'planète', 'océan', 'papier', 'stylo', 'table',
            'chaise', 'porte', 'clé', 'voiture', 'train', 'avion', 'bateau', 'route',
            'pont', 'place', 'parc', 'fleur', 'arbre', 'fruit', 'pain', 'café', 'repas',
            'matinée', 'printemps', 'été', 'automne', 'hiver', 'joie', 'calme', 'force',
            'idée', 'rêve', 'espoir', 'mémoire', 'image', 'son', 'mot', 'phrase', 'page',
            'chapitre', 'article', 'message', 'réponse', 'question', 'solution', 'méthode',
            'outil', 'module', 'code', 'test', 'qualité', 'sécurité', 'accès', 'compte',
        ],
        'en_US' => [
            'project', 'house', 'sun', 'river', 'mountain', 'garden', 'window', 'path',
            'light', 'story', 'work', 'team', 'network', 'system', 'data', 'service',
            'customer', 'product', 'market', 'city', 'school', 'book', 'music', 'color',
            'travel', 'morning', 'evening', 'week', 'year', 'time', 'space', 'nature',
            'forest', 'beach', 'cloud', 'rain', 'wind', 'snow', 'star', 'planet', 'ocean',
            'paper', 'pen', 'table', 'chair', 'door', 'key', 'car', 'train', 'plane',
            'boat', 'road', 'bridge', 'square', 'park', 'flower', 'tree', 'fruit',
            'bread', 'coffee', 'meal', 'spring', 'summer', 'autumn', 'winter', 'joy',
            'calm', 'strength', 'idea', 'dream', 'hope', 'memory', 'image', 'sound',
            'word', 'sentence', 'page', 'chapter', 'article', 'message', 'answer',
        ],
    ];

    /** @var array<string, list<string>> */
    private const PREFIXES_RUE = [
        'fr_FR' => ['rue', 'avenue', 'boulevard', 'place', 'allée', 'chemin'],
        'en_US' => ['', '', '', 'North ', 'South ', 'East ', 'West '],
    ];

    /** @var array<string, list<string>> */
    private const FORMES_SOCIETE = [
        'fr_FR' => ['SARL', 'SAS', 'SA', 'EURL', 'SASU'],
        'en_US' => ['LLC', 'Inc.', 'Corp.', 'Ltd.', 'Co.'],
    ];

    /** @var array<string, list<string>> */
    private const DOMAINES_EMAIL = [
        'fr_FR' => ['gmail.com', 'yahoo.fr', 'outlook.fr', 'hotmail.fr', 'free.fr'],
        'en_US' => ['gmail.com', 'yahoo.com', 'outlook.com', 'hotmail.com', 'icloud.com'],
    ];

    private const TLDS = ['com', 'net', 'org', 'fr', 'io'];

    private const CARACTERES_MDP = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%?_-';

    /** @var array<string, string> */
    private const TRANSLIT = [
        'À' => 'A', 'Á' => 'A', 'Â' => 'A', 'Ã' => 'A', 'Ä' => 'A', 'Å' => 'A',
        'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a',
        'Ç' => 'C', 'ç' => 'c', 'È' => 'E', 'É' => 'E', 'Ê' => 'E', 'Ë' => 'E',
        'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e', 'Ì' => 'I', 'Í' => 'I',
        'Î' => 'I', 'Ï' => 'I', 'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
        'Ñ' => 'N', 'ñ' => 'n', 'Ò' => 'O', 'Ó' => 'O', 'Ô' => 'O', 'Õ' => 'O',
        'Ö' => 'O', 'Ø' => 'O', 'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o',
        'ö' => 'o', 'ø' => 'o', 'Ù' => 'U', 'Ú' => 'U', 'Û' => 'U', 'Ü' => 'U',
        'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'Ý' => 'Y', 'ý' => 'y',
        'ÿ' => 'y', 'Œ' => 'OE', 'œ' => 'oe', 'Æ' => 'AE', 'æ' => 'ae',
        '’' => "'", '‘' => "'",
    ];

    private Randomizer $alea;

    /** @var 'fr_FR'|'en_US' */
    private string $locale;

    private bool $unique = false;

    /** @var array<string, array<string, true>> */
    private array $dejaVus = [];

    public function __construct(string $locale = 'fr_FR', ?int $seed = null)
    {
        $this->locale = $locale === 'en_US' ? 'en_US' : 'fr_FR';
        $this->alea = new Randomizer(new Mt19937($seed));
    }

    /**
     * Crée un générateur (équivalent d'une factory, sans classe séparée).
     */
    public static function create(string $locale = 'fr_FR', ?int $seed = null): self
    {
        return new self($locale, $seed);
    }

    public function locale(): string
    {
        $this->unique = false;
        return $this->locale;
    }

    /**
     * Demande une valeur unique pour le prochain générateur aléatoire appelé.
     *
     * L'état est consommé par cet appel unique. Les méthodes non aléatoires
     * (asciify(), locale()) ou un appel invalide l'annulent sans l'appliquer.
     */
    public function unique(): self
    {
        $this->unique = true;
        return $this;
    }

    public function name(): string
    {
        return (string) $this->tirer('name', fn(): string => $this->_prenom() . ' ' . $this->_nom());
    }

    public function firstName(): string
    {
        return (string) $this->tirer('firstName', fn(): string => $this->_choisir(self::PRENOMS[$this->locale]));
    }

    public function lastName(): string
    {
        return (string) $this->tirer('lastName', fn(): string => $this->_choisir(self::NOMS[$this->locale]));
    }

    public function userName(): string
    {
        return (string) $this->tirer('userName', fn(): string => $this->_nomUtilisateur());
    }

    public function safeEmail(): string
    {
        return (string) $this->tirer(
            'safeEmail',
            fn(): string => $this->_nomUtilisateur() . '@example.' . $this->_choisir(self::TLDS)
        );
    }

    public function freeEmail(): string
    {
        return (string) $this->tirer(
            'freeEmail',
            fn(): string => $this->_nomUtilisateur() . '@' . $this->_choisir(self::DOMAINES_EMAIL[$this->locale])
        );
    }

    public function companyEmail(): string
    {
        return (string) $this->tirer(
            'companyEmail',
            fn(): string => $this->_nomUtilisateur() . '@' . $this->slug($this->company()) . '.fr'
        );
    }

    public function email(): string
    {
        return (string) $this->tirer('email', fn(): string => $this->_nomUtilisateur() . '@' . $this->domainName());
    }

    public function phoneNumber(): string
    {
        return (string) $this->tirer('phoneNumber', function (): string {
            if ($this->locale === 'fr_FR') {
                $groupes = [];
                for ($i = 0; $i < 4; $i++) {
                    $groupes[] = $this->_deuxChiffres();
                }
                return '0' . $this->alea->getInt(1, 9) . ' ' . implode(' ', $groupes);
            }
            return '+1-555-' . $this->_troisChiffres() . '-' . $this->_quatreChiffres();
        });
    }

    public function address(): string
    {
        return (string) $this->tirer(
            'address',
            fn(): string => $this->streetAddress() . ', ' . $this->postcode() . ' ' . $this->city()
        );
    }

    public function streetAddress(): string
    {
        return (string) $this->tirer('streetAddress', function (): string {
            $prefixe = $this->_choisir(self::PREFIXES_RUE[$this->locale]);
            $nom = $this->_choisir(self::RUES[$this->locale]);
            $numero = $this->alea->getInt(1, 999);
            return $prefixe === ''
                ? $numero . ' ' . $nom
                : $numero . ' ' . trim($prefixe) . ' ' . $nom;
        });
    }

    public function city(): string
    {
        return (string) $this->tirer('city', fn(): string => $this->_choisir(self::VILLES[$this->locale]));
    }

    public function postcode(): string
    {
        return (string) $this->tirer('postcode', fn(): string => $this->numerify('#####'));
    }

    public function country(): string
    {
        return (string) $this->tirer('country', fn(): string => $this->_choisir(self::PAYS[$this->locale]));
    }

    public function company(): string
    {
        return (string) $this->tirer('company', function (): string {
            $base = $this->alea->getInt(0, 1) === 0
                ? $this->_nom() . ' ' . $this->word()
                : $this->word() . ' ' . $this->_nom();
            return ucfirst($base) . ' ' . $this->_choisir(self::FORMES_SOCIETE[$this->locale]);
        });
    }

    public function jobTitle(): string
    {
        return (string) $this->tirer('jobTitle', fn(): string => $this->_choisir(self::METIERS[$this->locale]));
    }

    public function word(): string
    {
        return (string) $this->tirer('word', fn(): string => $this->_choisir(self::MOTS[$this->locale]));
    }

    /**
     * @return list<string>|string
     */
    public function words(int $nb = 3, bool $asText = false): array|string
    {
        /** @var list<string>|string $resultat */
        $resultat = $this->tirer('words', function () use ($nb, $asText): array|string {
            $mots = $this->_motsAleatoires(max(1, $nb));
            return $asText ? implode(' ', $mots) : $mots;
        });
        return $resultat;
    }

    public function sentence(int $nbWords = 6, bool $variableNbWords = true): string
    {
        return (string) $this->tirer('sentence', function () use ($nbWords, $variableNbWords): string {
            $nbWords = max(1, $nbWords);
            if ($variableNbWords && $nbWords > 1) {
                $nbWords = $this->alea->getInt(max(1, $nbWords - 2), $nbWords);
            }
            $mots = [];
            for ($i = 0; $i < $nbWords; $i++) {
                $mots[] = $this->_choisir(self::MOTS[$this->locale]);
            }
            $phrase = implode(' ', $mots);
            return mb_strtoupper(mb_substr($phrase, 0, 1)) . mb_substr($phrase, 1) . '.';
        });
    }

    public function text(int $maxNbChars = 200): string
    {
        if ($maxNbChars <= 0) {
            $this->unique = false;
            return '';
        }

        return (string) $this->tirer('text', function () use ($maxNbChars): string {
            $mots = [];
            $longueur = 0;
            while (true) {
                $mot = $this->_choisir(self::MOTS[$this->locale]);
                $ajout = $longueur === 0 ? mb_strlen($mot) : mb_strlen($mot) + 1;
                if ($longueur + $ajout > $maxNbChars) {
                    break;
                }
                $mots[] = $mot;
                $longueur += $ajout;
            }

            if ($mots === []) {
                return mb_substr($this->_choisir(self::MOTS[$this->locale]), 0, $maxNbChars);
            }

            return implode(' ', $mots);
        });
    }

    public function paragraph(int $nbSentences = 3, bool $variableNbSentences = true): string
    {
        return (string) $this->tirer('paragraph', function () use ($nbSentences, $variableNbSentences): string {
            $nbSentences = max(1, $nbSentences);
            if ($variableNbSentences && $nbSentences > 1) {
                $nbSentences = $this->alea->getInt(max(1, $nbSentences - 1), $nbSentences + 1);
            }
            $phrases = [];
            for ($i = 0; $i < $nbSentences; $i++) {
                $phrases[] = $this->sentence($this->alea->getInt(4, 9), false);
            }
            return implode(' ', $phrases);
        });
    }

    /**
     * @return list<string>|string
     */
    public function paragraphs(int $nb = 3, bool $asText = false): array|string
    {
        /** @var list<string>|string $resultat */
        $resultat = $this->tirer('paragraphs', function () use ($nb, $asText): array|string {
            $nb = max(1, $nb);
            $paragraphes = [];
            for ($i = 0; $i < $nb; $i++) {
                $paragraphes[] = $this->paragraph();
            }
            return $asText ? implode("\n\n", $paragraphes) : $paragraphes;
        });
        return $resultat;
    }

    public function boolean(int $chanceOfGettingTrue = 50): bool
    {
        return (bool) $this->tirer('boolean', function () use ($chanceOfGettingTrue): bool {
            if ($chanceOfGettingTrue <= 0) {
                return false;
            }
            if ($chanceOfGettingTrue >= 100) {
                return true;
            }
            return $this->alea->getInt(1, 100) <= $chanceOfGettingTrue;
        });
    }

    public function numerify(string $format = '###'): string
    {
        return (string) $this->tirer('numerify', fn(): string => $this->_remplacerModele($format, true, false));
    }

    public function lexify(string $format = '????'): string
    {
        return (string) $this->tirer('lexify', fn(): string => $this->_remplacerModele($format, false, true));
    }

    public function bothify(string $format = '## ??'): string
    {
        return (string) $this->tirer('bothify', fn(): string => $this->_remplacerModele($format, true, true));
    }

    public function asciify(string $value): string
    {
        $this->unique = false;
        return strtr($value, self::TRANSLIT);
    }

    public function slug(?string $value = null): string
    {
        return (string) $this->tirer('slug', function () use ($value): string {
            $base = $this->asciify(mb_strtolower($value ?? implode(' ', $this->_motsAleatoires($this->alea->getInt(2, 4)))));
            $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', $base), '-');
            return $slug === '' ? $this->_choisir(self::MOTS[$this->locale]) : $slug;
        });
    }

    public function randomDigit(): int
    {
        return (int) $this->tirer('randomDigit', fn(): int => $this->alea->getInt(0, 9));
    }

    public function randomDigitNotNull(): int
    {
        return (int) $this->tirer('randomDigitNotNull', fn(): int => $this->alea->getInt(1, 9));
    }

    public function numberBetween(int $int1 = 0, int $int2 = 2147483647): int
    {
        $min = min($int1, $int2);
        $max = max($int1, $int2);
        return (int) $this->tirer('numberBetween', fn(): int => $this->alea->getInt($min, $max));
    }

    public function randomFloat(int $nbMaxDecimals = 2, int|float $min = 0, int|float|null $max = null): float
    {
        if ($max === null) {
            $max = 999999;
        }
        if ($min > $max) {
            [$min, $max] = [$max, $min];
        }
        $nbMaxDecimals = max(0, min(10, $nbMaxDecimals));
        $echelle = 10 ** $nbMaxDecimals;

        return (float) $this->tirer(
            'randomFloat',
            fn(): float => $this->alea->getInt(
                (int) round((float) $min * $echelle),
                (int) round((float) $max * $echelle)
            ) / $echelle
        );
    }

    public function unixTime(string $max = 'now'): int
    {
        $maxTs = strtotime($max);
        $maxTs = $maxTs === false ? time() : $maxTs;
        return (int) $this->tirer('unixTime', fn(): int => $this->alea->getInt(0, max(0, $maxTs)));
    }

    public function date(string $format = 'Y-m-d', string $max = 'now'): string
    {
        return (string) $this->tirer('date', fn(): string => date($format, $this->unixTime($max)));
    }

    public function dateTimeBetween(string $startDate = '-30 years', string $endDate = 'now'): DateTime
    {
        $debut = strtotime($startDate);
        $fin = strtotime($endDate);
        $debut = $debut === false ? time() - 30 * 365 * 86400 : $debut;
        $fin = $fin === false ? time() : $fin;
        if ($debut > $fin) {
            [$debut, $fin] = [$fin, $debut];
        }

        /** @var DateTime $resultat */
        $resultat = $this->tirer(
            'dateTimeBetween',
            fn(): DateTime => (new DateTime())->setTimestamp($this->alea->getInt($debut, $fin))
        );
        return $resultat;
    }

    /**
     * @param array<mixed> $array
     */
    public function randomElement(array $array): mixed
    {
        if ($array === []) {
            $this->unique = false;
            throw new InvalidArgumentException('randomElement() attend un tableau non vide.');
        }
        return $this->tirer('randomElement', fn(): mixed => $this->_element($array));
    }

    /**
     * @param array<mixed> $array
     * @return list<mixed>
     */
    public function randomElements(array $array, int $count = 1): array
    {
        if ($array === [] || $count <= 0) {
            $this->unique = false;
            return [];
        }
        $valeurs = array_values($array);

        /** @var list<mixed> $resultat */
        $resultat = $this->tirer('randomElements', function () use ($valeurs, $count): array {
            if ($count >= count($valeurs)) {
                $resultat = $this->alea->shuffleArray($valeurs);
                while (count($resultat) < $count) {
                    $resultat[] = $this->_element($valeurs);
                }
                return $resultat;
            }
            return array_slice($this->alea->shuffleArray($valeurs), 0, $count);
        });
        return $resultat;
    }

    /**
     * @param array<mixed> $array
     * @return array<mixed>
     */
    public function shuffle(array $array): array
    {
        /** @var array<mixed> $resultat */
        $resultat = $this->tirer('shuffle', fn(): array => $this->alea->shuffleArray($array));
        return $resultat;
    }

    public function uuid(): string
    {
        return (string) $this->tirer('uuid', function (): string {
            $octets = $this->alea->getBytes(16);
            $octets[6] = chr((ord($octets[6]) & 0x0f) | 0x40);
            $octets[8] = chr((ord($octets[8]) & 0x3f) | 0x80);
            $groupes = str_split(bin2hex($octets), 4);
            return $groupes[0] . $groupes[1] . '-' . $groupes[2] . '-' . $groupes[3]
                . '-' . $groupes[4] . '-' . $groupes[5] . $groupes[6] . $groupes[7];
        });
    }

    public function password(int $min = 8, int $max = 20): string
    {
        $min = max(1, $min);
        $max = max($min, $max);
        $maxIndex = strlen(self::CARACTERES_MDP) - 1;

        return (string) $this->tirer('password', function () use ($min, $max, $maxIndex): string {
            $longueur = $this->alea->getInt($min, $max);
            $resultat = '';
            for ($i = 0; $i < $longueur; $i++) {
                $resultat .= self::CARACTERES_MDP[$this->alea->getInt(0, $maxIndex)];
            }
            return $resultat;
        });
    }

    public function ipv4(): string
    {
        return (string) $this->tirer(
            'ipv4',
            fn(): string => $this->alea->getInt(1, 254) . '.' . $this->alea->getInt(0, 255) . '.'
                . $this->alea->getInt(0, 255) . '.' . $this->alea->getInt(1, 254)
        );
    }

    public function localIpv4(): string
    {
        return (string) $this->tirer('localIpv4', fn(): string => $this->alea->getInt(0, 1) === 0
            ? '192.168.' . $this->alea->getInt(0, 255) . '.' . $this->alea->getInt(1, 254)
            : '10.' . $this->alea->getInt(0, 255) . '.' . $this->alea->getInt(0, 255) . '.' . $this->alea->getInt(1, 254));
    }

    public function macAddress(): string
    {
        return (string) $this->tirer('macAddress', function (): string {
            $groupes = [];
            for ($i = 0; $i < 6; $i++) {
                $groupes[] = strtoupper(str_pad(dechex($this->alea->getInt(0, 255)), 2, '0', STR_PAD_LEFT));
            }
            return implode(':', $groupes);
        });
    }

    public function domainName(): string
    {
        return (string) $this->tirer(
            'domainName',
            fn(): string => $this->slug(implode(' ', $this->_motsAleatoires(2))) . '.' . $this->_choisir(self::TLDS)
        );
    }

    public function url(): string
    {
        return (string) $this->tirer('url', function (): string {
            $chemin = $this->alea->getInt(0, 3) === 0 ? '/' . $this->slug(implode(' ', $this->_motsAleatoires(2))) : '';
            return 'https://' . $this->domainName() . $chemin;
        });
    }

    public function __get(string $name): mixed
    {
        return match ($name) {
            'name' => $this->name(),
            'firstName' => $this->firstName(),
            'lastName' => $this->lastName(),
            'userName' => $this->userName(),
            'safeEmail' => $this->safeEmail(),
            'freeEmail' => $this->freeEmail(),
            'companyEmail' => $this->companyEmail(),
            'email' => $this->email(),
            'phoneNumber' => $this->phoneNumber(),
            'address' => $this->address(),
            'streetAddress' => $this->streetAddress(),
            'city' => $this->city(),
            'postcode' => $this->postcode(),
            'country' => $this->country(),
            'company' => $this->company(),
            'jobTitle' => $this->jobTitle(),
            'word' => $this->word(),
            'sentence' => $this->sentence(),
            'paragraph' => $this->paragraph(),
            'uuid' => $this->uuid(),
            'slug' => $this->slug(),
            'ipv4' => $this->ipv4(),
            'url' => $this->url(),
            'domainName' => $this->domainName(),
            default => $this->_proprieteInconnue($name),
        };
    }

    private function _proprieteInconnue(string $name): never
    {
        $this->unique = false;
        throw new InvalidArgumentException("Propriété FakerPerso inconnue : $name");
    }

    public function __isset(string $name): bool
    {
        return in_array($name, [
            'name', 'firstName', 'lastName', 'userName', 'safeEmail', 'freeEmail',
            'companyEmail', 'email', 'phoneNumber', 'address', 'streetAddress', 'city',
            'postcode', 'country', 'company', 'jobTitle', 'word', 'sentence',
            'paragraph', 'uuid', 'slug', 'ipv4', 'url', 'domainName',
        ], true);
    }

    /**
     * @param callable(): mixed $generateur
     */
    private function tirer(string $type, callable $generateur): mixed
    {
        if (!$this->unique) {
            return $generateur();
        }

        $this->unique = false;
        for ($i = 0; $i < 1000; $i++) {
            $valeur = $generateur();
            $cle = is_scalar($valeur) ? (string) $valeur : (string) json_encode($valeur);
            if (!isset($this->dejaVus[$type][$cle])) {
                $this->dejaVus[$type][$cle] = true;
                return $valeur;
            }
        }

        return $generateur();
    }

    /**
     * @param list<string> $liste
     */
    private function _choisir(array $liste): string
    {
        return $liste[$this->alea->getInt(0, count($liste) - 1)];
    }

    /**
     * @return list<string>
     */
    private function _motsAleatoires(int $nb): array
    {
        $nb = max(1, $nb);
        $mots = [];
        for ($i = 0; $i < $nb; $i++) {
            $mots[] = $this->_choisir(self::MOTS[$this->locale]);
        }
        return $mots;
    }

    private function _prenom(): string
    {
        return $this->_choisir(self::PRENOMS[$this->locale]);
    }

    private function _nom(): string
    {
        return $this->_choisir(self::NOMS[$this->locale]);
    }

    private function _nomUtilisateur(): string
    {
        $base = strtolower($this->asciify($this->_prenom() . '.' . $this->_nom()));
        $base = (string) preg_replace('/[^a-z0-9.]+/', '', $base);
        return $base . $this->alea->getInt(1, 999);
    }

    /**
     * @param array<mixed> $array
     */
    private function _element(array $array): mixed
    {
        $cles = array_keys($array);
        return $array[$cles[$this->alea->getInt(0, count($cles) - 1)]];
    }

    private function _remplacerModele(string $format, bool $chiffres, bool $lettres): string
    {
        $resultat = '';
        $longueur = strlen($format);
        for ($i = 0; $i < $longueur; $i++) {
            $caractere = $format[$i];
            if ($chiffres && $caractere === '#') {
                $resultat .= (string) $this->alea->getInt(0, 9);
            } elseif ($lettres && $caractere === '?') {
                $resultat .= chr($this->alea->getInt(97, 122));
            } else {
                $resultat .= $caractere;
            }
        }
        return $resultat;
    }

    private function _deuxChiffres(): string
    {
        return str_pad((string) $this->alea->getInt(0, 99), 2, '0', STR_PAD_LEFT);
    }

    private function _troisChiffres(): string
    {
        return str_pad((string) $this->alea->getInt(0, 999), 3, '0', STR_PAD_LEFT);
    }

    private function _quatreChiffres(): string
    {
        return str_pad((string) $this->alea->getInt(0, 9999), 4, '0', STR_PAD_LEFT);
    }
}
