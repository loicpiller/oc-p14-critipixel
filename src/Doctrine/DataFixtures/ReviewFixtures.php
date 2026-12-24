<?php

declare(strict_types=1);

namespace App\Doctrine\DataFixtures;

use App\Model\Entity\Review;
use App\Model\Entity\User;
use App\Model\Entity\VideoGame;
use App\Rating\CalculateAverageRating;
use App\Rating\CountRatingsPerValue;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

final class ReviewFixtures extends Fixture implements DependentFixtureInterface
{
    private const RATINGS_BY_PROFILE = [
        'unrated' => [],
        'single' => [3],
        'acclaimed' => [5, 5, 4, 5, 4, 5, 5, 4],
        'disappointing' => [1, 2, 1, 1, 3],
        'divisive' => [1, 5, 5, 1, 2, 5, 1],
        'reviewed_by_everyone' => [4, 3, 5, 2, 4, 1, 3, 4, 5, 4],
        'average' => [3, 4, 3, 2, 4, 3],
    ];

    private const COMMENTS_BY_RATING = [
        1 => [
            'Injouable à cause des bugs, je me suis fait rembourser.',
            'Une énorme déception, je ne le recommande à personne.',
            'Scénario inexistant et commandes imprécises. À éviter.',
        ],
        2 => [
            'Quelques bonnes idées, mais on s\'ennuie très vite.',
            'Trop répétitif pour le prix demandé.',
            'La direction artistique ne suffit pas à sauver un gameplay daté.',
        ],
        3 => [
            'Un jeu correct, sans plus. À prendre en promotion.',
            'Sympathique au début, puis ça tourne en rond.',
            'Bonne ambiance, mais la durée de vie est un peu courte.',
        ],
        4 => [
            'Très bonne surprise, malgré quelques ralentissements.',
            'Excellent jeu, il manque juste un peu de contenu.',
            'Un gameplay solide et une bande-son mémorable.',
        ],
        5 => [
            'Un chef-d\'œuvre, je n\'ai pas lâché la manette !',
            'Le meilleur jeu auquel j\'ai joué cette année.',
            "Tout est réussi : l'histoire, les graphismes et la musique.\nJe le recommande les yeux fermés.",
        ],
    ];

    public function __construct(
        private readonly CalculateAverageRating $calculateAverageRating,
        private readonly CountRatingsPerValue $countRatingsPerValue
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $users = $manager->getRepository(User::class)->findBy([], ['id' => 'ASC']);
        $videoGames = $manager->getRepository(VideoGame::class)->findBy([], ['id' => 'ASC']);
        $profiles = array_values(self::RATINGS_BY_PROFILE);

        foreach ($videoGames as $gameIndex => $videoGame) {
            foreach ($profiles[$gameIndex % count($profiles)] as $ratingIndex => $rating) {
                $review = (new Review())
                    ->setVideoGame($videoGame)
                    ->setUser($users[($gameIndex + $ratingIndex) % count($users)])
                    ->setRating($rating)
                    ->setComment($this->getComment($rating, $gameIndex + $ratingIndex));

                $videoGame->getReviews()->add($review);
                $manager->persist($review);
            }

            $this->calculateAverageRating->calculateAverage($videoGame);
            $this->countRatingsPerValue->countRatingsPerValue($videoGame);
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [UserFixtures::class, VideoGameFixtures::class];
    }

    private function getComment(int $rating, int $index): ?string
    {
        return [...self::COMMENTS_BY_RATING[$rating], null][$index % 4];
    }
}
