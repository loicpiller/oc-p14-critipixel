<?php

namespace App\Doctrine\DataFixtures;

use App\Model\Entity\Tag;
use App\Model\Entity\VideoGame;
use DateTimeImmutable;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Faker\Generator;

use function array_fill_callback;

final class VideoGameFixtures extends Fixture implements DependentFixtureInterface
{
    private const TAG_COMBINATIONS = [
        [],
        ['Action', 'Aventure'],
        ['RPG', 'Aventure', 'Solo'],
        ['FPS', 'Action', 'Multijoueur'],
        ['Stratégie'],
        ['Sport', 'Multijoueur'],
        ['Plateforme', 'Indépendant'],
        ['Horreur', 'Aventure', 'Solo'],
        ['Action', 'RPG', 'Aventure', 'Monde ouvert', 'Multijoueur', 'Coopération'],
        ['Course', 'Multijoueur'],
    ];

    public function __construct(
        private readonly Generator $faker
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $videoGames = array_fill_callback(
            0,
            50,
            fn (int $index): VideoGame => (new VideoGame())
                ->setTitle(sprintf('Jeu vidéo %d', $index))
                ->setDescription(implode("\n\n", (array) $this->faker->paragraphs(10)))
                ->setReleaseDate(new DateTimeImmutable())
                ->setTest(implode("\n\n", (array) $this->faker->paragraphs(6)))
                ->setRating(($index % 5) + 1)
                ->setImageName(sprintf('video_game_%d.png', $index))
                ->setImageSize(2_098_872)
        );

        foreach ($videoGames as $index => $videoGame) {
            foreach (self::TAG_COMBINATIONS[$index % count(self::TAG_COMBINATIONS)] as $tagName) {
                $videoGame->getTags()->add(
                    $this->getReference(TagFixtures::REFERENCE_PREFIX.$tagName, Tag::class)
                );
            }
        }

        array_walk($videoGames, [$manager, 'persist']);

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [TagFixtures::class];
    }
}
