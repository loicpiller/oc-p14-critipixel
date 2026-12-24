<?php

declare(strict_types=1);

namespace App\Tests\Functional\VideoGame;

use App\Model\Entity\Tag;
use App\Tests\Functional\FunctionalTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\DomCrawler\Crawler;

final class FilterTest extends FunctionalTestCase
{
    public function testShouldListTenVideoGames(): void
    {
        $this->get('/');
        self::assertResponseIsSuccessful();
        self::assertSelectorCount(10, 'article.game-card');
        $this->client->clickLink('2');
        self::assertResponseIsSuccessful();
    }

    public function testShouldFilterVideoGamesBySearch(): void
    {
        $this->get('/');
        self::assertResponseIsSuccessful();
        self::assertSelectorCount(10, 'article.game-card');
        $this->client->submitForm('Filtrer', ['filter[search]' => 'Jeu vidéo 49'], 'GET');
        self::assertResponseIsSuccessful();
        self::assertSelectorCount(1, 'article.game-card');
    }

    /**
     * @param string[] $tags
     * @param int[]    $expectedLastDigits
     */
    #[DataProvider('provideTags')]
    public function testShouldFilterVideoGamesByTags(array $tags, array $expectedLastDigits): void
    {
        $crawler = $this->filterByTags(array_map($this->findTagId(...), $tags));

        self::assertResponseIsSuccessful();
        self::assertVideoGames($expectedLastDigits, $crawler);
        self::assertEqualsCanonicalizing($tags, $crawler->filter('input[type="checkbox"][checked] + label')->extract(['_text']));
    }

    /**
     * @return iterable<string, array{tags: string[], expectedLastDigits: int[]}>
     */
    public static function provideTags(): iterable
    {
        yield 'no tag' => ['tags' => [], 'expectedLastDigits' => range(0, 9)];
        yield 'one tag' => ['tags' => ['Action'], 'expectedLastDigits' => [1, 3, 8]];
        yield 'one tag, single combination' => ['tags' => ['Stratégie'], 'expectedLastDigits' => [4]];
        yield 'two tags' => ['tags' => ['Action', 'Aventure'], 'expectedLastDigits' => [1, 8]];
        yield 'three tags' => ['tags' => ['RPG', 'Aventure', 'Solo'], 'expectedLastDigits' => [2]];
        yield 'all tags of a video game' => [
            'tags' => ['Action', 'RPG', 'Aventure', 'Monde ouvert', 'Multijoueur', 'Coopération'],
            'expectedLastDigits' => [8],
        ];
        yield 'tags never used together' => ['tags' => ['Action', 'Stratégie'], 'expectedLastDigits' => []];
        yield 'tag without video game' => ['tags' => ['Réalité virtuelle'], 'expectedLastDigits' => []];
    }

    #[DataProvider('provideUnknownTags')]
    public function testShouldIgnoreUnknownTag(string $unknownTag): void
    {
        $crawler = $this->filterByTags([$unknownTag]);

        self::assertResponseIsSuccessful();
        self::assertVideoGames(range(0, 9), $crawler);

        $crawler = $this->filterByTags([$this->findTagId('Action'), $unknownTag]);

        self::assertResponseIsSuccessful();
        self::assertVideoGames([1, 3, 8], $crawler);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideUnknownTags(): iterable
    {
        yield 'unknown id' => ['999999'];
        yield 'not an id' => ['unknown'];
        yield 'id out of integer range' => ['99999999999'];
    }

    /**
     * @param string[] $tagIds
     */
    private function filterByTags(array $tagIds): Crawler
    {
        return $this->get('/', ['limit' => 50, 'filter' => ['tags' => $tagIds]]);
    }

    private function findTagId(string $name): string
    {
        $tag = $this->getEntityManager()->getRepository(Tag::class)->findOneBy(['name' => $name]);
        self::assertNotNull($tag);

        return (string) $tag->getId();
    }

    /**
     * @param int[] $expectedLastDigits
     */
    private static function assertVideoGames(array $expectedLastDigits, Crawler $crawler): void
    {
        $expectedTitles = array_map(
            static fn (int $index): string => sprintf('Jeu vidéo %d', $index),
            array_filter(range(0, 49), static fn (int $index): bool => in_array($index % 10, $expectedLastDigits, true))
        );

        self::assertEqualsCanonicalizing($expectedTitles, $crawler->filter('.game-card-title a')->extract(['_text']));
    }
}
