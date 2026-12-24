<?php

declare(strict_types=1);

namespace Tests;

use App\Perso\FakerPerso;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FakerPersoTest extends TestCase
{
    public function testLeSeedRendLaGenerationReproductible(): void
    {
        $a = new FakerPerso('fr_FR', 42);
        $b = new FakerPerso('fr_FR', 42);

        $this->assertSame($a->name(), $b->name());
        $this->assertSame($a->safeEmail(), $b->safeEmail());
        $this->assertSame($a->uuid(), $b->uuid());
        $this->assertSame('fr_FR', $a->locale());
        $this->assertSame('fr_FR', (new FakerPerso('xx_XX'))->locale());
        $this->assertSame('en_US', FakerPerso::create('en_US')->locale());
    }

    public function testLesGenerateursCourantsRendentDesValeursValides(): void
    {
        $faker = new FakerPerso('fr_FR', 7);

        $this->assertNotSame('', $faker->name());
        $this->assertNotSame('', $faker->firstName());
        $this->assertNotSame('', $faker->lastName());
        $this->assertMatchesRegularExpression('/^[a-z]+\.[a-z]+[0-9]+$/', strtolower($faker->asciify($faker->userName())));
        $this->assertStringContainsString('@', $faker->safeEmail());
        $this->assertStringContainsString('@', $faker->freeEmail());
        $this->assertStringContainsString('@', $faker->companyEmail());
        $this->assertStringContainsString('@', $faker->email());
        $this->assertMatchesRegularExpression('/^0[1-9]( [0-9]{2}){4}$/', $faker->phoneNumber());
        $this->assertNotSame('', $faker->address());
        $this->assertNotSame('', $faker->streetAddress());
        $this->assertNotSame('', $faker->city());
        $this->assertMatchesRegularExpression('/^[0-9]{5}$/', $faker->postcode());
        $this->assertNotSame('', $faker->country());
        $this->assertNotSame('', $faker->company());
        $this->assertNotSame('', $faker->jobTitle());
        $this->assertNotSame('', $faker->word());
        $this->assertNotSame('', $faker->sentence(4, false));
        $this->assertNotSame('', $faker->paragraph(2, false));
        $this->assertLessThanOrEqual(40, mb_strlen($faker->text(40)));
        $this->assertSame('', $faker->text(0));
        $this->assertNotEmpty($faker->words());
        $this->assertIsString($faker->words(2, true));
        $this->assertIsArray($faker->paragraphs(2));
        $this->assertIsString($faker->paragraphs(2, true));
    }

    public function testLesModelesEtUtilitairesRespectentLesFormats(): void
    {
        $faker = new FakerPerso('fr_FR', 11);

        $this->assertMatchesRegularExpression('/^[0-9]{4}$/', $faker->numerify('####'));
        $this->assertMatchesRegularExpression('/^[a-z]{4}$/', $faker->lexify('????'));
        $this->assertMatchesRegularExpression('/^[0-9]{2}-[a-z]{2}$/', $faker->bothify('##-??'));
        $this->assertSame('Elodie Ce', $faker->asciify('Élodie Çe'));
        $this->assertMatchesRegularExpression('/^[a-z0-9-]+$/', $faker->slug('Élodie & les Garçons !'));
        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $faker->uuid());
        $this->assertMatchesRegularExpression('/^[\x21-\x7e]+$/', $faker->password(12, 12));
        $this->assertSame(12, strlen($faker->password(12, 12)));
        $this->assertMatchesRegularExpression('/^[0-9.]+$/', $faker->ipv4());
        $this->assertMatchesRegularExpression('/^[0-9.]+$/', $faker->localIpv4());
        $this->assertMatchesRegularExpression('/^[0-9A-F:]+$/', $faker->macAddress());
        $this->assertMatchesRegularExpression('/^https:\/\//', $faker->url());
        $this->assertStringContainsString('.', $faker->domainName());
        $this->assertMatchesRegularExpression('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/', $faker->date('Y-m-d', '2020-12-31'));
        $this->assertLessThanOrEqual(time(), $faker->unixTime());
        $this->assertInstanceOf(\DateTime::class, $faker->dateTimeBetween('-1 year', 'now'));
    }

    public function testLesNombresBooleensEtCollections(): void
    {
        $faker = new FakerPerso('en_US', 3);

        $this->assertMatchesRegularExpression('/^\+1-555-[0-9]{3}-[0-9]{4}$/', $faker->phoneNumber());
        for ($i = 0; $i < 20; $i++) {
            $n = $faker->numberBetween(3, 5);
            $this->assertGreaterThanOrEqual(3, $n);
            $this->assertLessThanOrEqual(5, $n);
            $this->assertGreaterThanOrEqual(0, $faker->randomDigit());
            $this->assertLessThanOrEqual(9, $faker->randomDigit());
            $this->assertGreaterThanOrEqual(1, $faker->randomDigitNotNull());
        }
        $this->assertFalse($faker->boolean(0));
        $this->assertTrue($faker->boolean(100));
        $this->assertIsBool($faker->boolean(50));
        $f = $faker->randomFloat(2, 1, 2);
        $this->assertGreaterThanOrEqual(1.0, $f);
        $this->assertLessThanOrEqual(2.0, $f);
        $this->assertGreaterThanOrEqual(5, $faker->randomFloat(0, 10, 5));

        $this->assertSame('b', $faker->randomElement(['a' => 'b']));
        $this->assertSame([], $faker->randomElements([], 2));
        $this->assertCount(3, $faker->randomElements(['a', 'b'], 3));
        $this->assertCount(2, $faker->randomElements(['a', 'b', 'c'], 2));
        $this->assertCount(2, $faker->shuffle(['a', 'b']));

        $this->expectException(InvalidArgumentException::class);
        $faker->randomElement([]);
    }

    public function testUniqueEtAccesParPropriete(): void
    {
        $faker = new FakerPerso('fr_FR', 99);

        $emails = [];
        for ($i = 0; $i < 30; $i++) {
            $emails[] = $faker->unique()->safeEmail();
        }
        $this->assertCount(30, array_unique($emails));

        $this->assertIsString($faker->userName);
        $this->assertTrue(isset($faker->name));
        $this->assertFalse(isset($faker->inconnue));
        $this->assertIsString($faker->city);

        $this->expectException(InvalidArgumentException::class);
        /** @phpstan-ignore-next-line */
        $inconnu = $faker->proprieteInconnue;
        unset($inconnu);
    }

    /**
     * @return array<string, array{callable(FakerPerso): mixed}>
     */
    public static function generateursAleatoires(): array
    {
        return [
            'name' => [static fn(FakerPerso $f): mixed => $f->name()],
            'firstName' => [static fn(FakerPerso $f): mixed => $f->firstName()],
            'lastName' => [static fn(FakerPerso $f): mixed => $f->lastName()],
            'userName' => [static fn(FakerPerso $f): mixed => $f->userName()],
            'safeEmail' => [static fn(FakerPerso $f): mixed => $f->safeEmail()],
            'freeEmail' => [static fn(FakerPerso $f): mixed => $f->freeEmail()],
            'companyEmail' => [static fn(FakerPerso $f): mixed => $f->companyEmail()],
            'email' => [static fn(FakerPerso $f): mixed => $f->email()],
            'phoneNumber' => [static fn(FakerPerso $f): mixed => $f->phoneNumber()],
            'address' => [static fn(FakerPerso $f): mixed => $f->address()],
            'streetAddress' => [static fn(FakerPerso $f): mixed => $f->streetAddress()],
            'city' => [static fn(FakerPerso $f): mixed => $f->city()],
            'postcode' => [static fn(FakerPerso $f): mixed => $f->postcode()],
            'country' => [static fn(FakerPerso $f): mixed => $f->country()],
            'company' => [static fn(FakerPerso $f): mixed => $f->company()],
            'jobTitle' => [static fn(FakerPerso $f): mixed => $f->jobTitle()],
            'word' => [static fn(FakerPerso $f): mixed => $f->word()],
            'words' => [static fn(FakerPerso $f): mixed => $f->words(3, false)],
            'sentence' => [static fn(FakerPerso $f): mixed => $f->sentence(6, false)],
            'text' => [static fn(FakerPerso $f): mixed => $f->text(40)],
            'paragraph' => [static fn(FakerPerso $f): mixed => $f->paragraph(2, false)],
            'paragraphs' => [static fn(FakerPerso $f): mixed => $f->paragraphs(2, false)],
            'boolean' => [static fn(FakerPerso $f): mixed => $f->boolean(50)],
            'numerify' => [static fn(FakerPerso $f): mixed => $f->numerify('####')],
            'lexify' => [static fn(FakerPerso $f): mixed => $f->lexify('????')],
            'bothify' => [static fn(FakerPerso $f): mixed => $f->bothify('##-??')],
            'slug' => [static fn(FakerPerso $f): mixed => $f->slug()],
            'randomDigit' => [static fn(FakerPerso $f): mixed => $f->randomDigit()],
            'randomDigitNotNull' => [static fn(FakerPerso $f): mixed => $f->randomDigitNotNull()],
            'numberBetween' => [static fn(FakerPerso $f): mixed => $f->numberBetween(0, 1_000_000)],
            'randomFloat' => [static fn(FakerPerso $f): mixed => $f->randomFloat(2, 0, 1_000_000)],
            'unixTime' => [static fn(FakerPerso $f): mixed => $f->unixTime('2030-01-01')],
            'date' => [static fn(FakerPerso $f): mixed => $f->date('Y-m-d', '2030-01-01')],
            'dateTimeBetween' => [static fn(FakerPerso $f): mixed => $f->dateTimeBetween('-10 years', 'now')],
            'randomElement' => [static fn(FakerPerso $f): mixed => $f->randomElement(['a', 'b', 'c', 'd', 'e'])],
            'randomElements' => [static fn(FakerPerso $f): mixed => $f->randomElements(['a', 'b', 'c', 'd', 'e'], 2)],
            'shuffle' => [static fn(FakerPerso $f): mixed => $f->shuffle(['a', 'b', 'c', 'd', 'e'])],
            'uuid' => [static fn(FakerPerso $f): mixed => $f->uuid()],
            'password' => [static fn(FakerPerso $f): mixed => $f->password(12, 12)],
            'ipv4' => [static fn(FakerPerso $f): mixed => $f->ipv4()],
            'localIpv4' => [static fn(FakerPerso $f): mixed => $f->localIpv4()],
            'macAddress' => [static fn(FakerPerso $f): mixed => $f->macAddress()],
            'domainName' => [static fn(FakerPerso $f): mixed => $f->domainName()],
            'url' => [static fn(FakerPerso $f): mixed => $f->url()],
        ];
    }

    #[DataProvider('generateursAleatoires')]
    public function testUniqueSAppliqueATousLesGenerateursAleatoires(callable $generateur): void
    {
        $faker = new FakerPerso('fr_FR', 123);

        $faker->unique();
        $premier = $generateur($faker);
        $faker->unique();
        $second = $generateur($faker);

        $this->assertNotSame(serialize($premier), serialize($second));
    }

    /**
     * @return array<string, array{callable(FakerPerso): mixed}>
     */
    public static function appelsNonSupportes(): array
    {
        return [
            'asciify' => [static fn(FakerPerso $f): string => $f->asciify('Élodie')],
            'locale' => [static fn(FakerPerso $f): string => $f->locale()],
            'text zero' => [static fn(FakerPerso $f): string => $f->text(0)],
            'randomElements vide' => [static fn(FakerPerso $f): array => $f->randomElements([], 2)],
            'randomElement vide' => [static function (FakerPerso $f): void {
                try {
                    $f->randomElement([]);
                } catch (InvalidArgumentException) {
                }
            }],
            'propriete inconnue' => [static function (FakerPerso $f): void {
                try {
                    /** @phpstan-ignore-next-line */
                    $inconnu = $f->proprieteInconnue;
                    unset($inconnu);
                } catch (InvalidArgumentException) {
                }
            }],
        ];
    }

    #[DataProvider('appelsNonSupportes')]
    public function testUniqueEstAnnuleParUnAppelNonPrisEnCharge(callable $appel): void
    {
        $faker = new FakerPerso('fr_FR', 77);
        $temoin = new FakerPerso('fr_FR', 77);

        $this->assertSame('a', $faker->unique()->randomElement(['a']));
        $this->assertSame('a', $temoin->randomElement(['a']));

        $appel($faker);
        $appel($temoin);

        $this->assertSame('a', $faker->randomElement(['a']));
        $this->assertSame('a', $temoin->randomElement(['a']));
        for ($i = 0; $i < 5; $i++) {
            $this->assertSame(
                $temoin->numberBetween(0, 1_000_000),
                $faker->numberBetween(0, 1_000_000)
            );
        }
    }
}
