<?php

declare(strict_types=1);

namespace App\Tests\Unit\Rating;

use App\Model\Entity\Review;
use App\Model\Entity\VideoGame;
use App\Rating\RatingHandler;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CalculateAverageRatingTest extends TestCase
{
    /**
     * @param list<int> $ratings
     */
    #[DataProvider('provideRatings')]
    public function testShouldCalculateAverageRating(array $ratings, ?int $expectedAverage): void
    {
        $videoGame = self::createVideoGame($ratings);

        (new RatingHandler())->calculateAverage($videoGame);

        self::assertSame($expectedAverage, $videoGame->getAverageRating());
    }

    /**
     * @return iterable<string, array{list<int>, ?int}>
     */
    public static function provideRatings(): iterable
    {
        yield 'no review' => [[], null];
        yield 'single review' => [[3], 3];
        yield 'identical lowest ratings' => [[1, 1, 1], 1];
        yield 'identical highest ratings' => [[5, 5, 5], 5];
        yield 'exact average' => [[1, 2, 3, 4, 5], 3];
        yield 'average of 2.25 rounded up' => [[1, 2, 3, 3], 3];
        yield 'average of 3.5 rounded up' => [[3, 4], 4];
        yield 'average of 4.75 rounded up' => [[4, 5, 5, 5], 5];
    }

    public function testShouldResetAverageRatingWhenThereIsNoReviewLeft(): void
    {
        $videoGame = self::createVideoGame([]);
        $videoGame->setAverageRating(4);

        (new RatingHandler())->calculateAverage($videoGame);

        self::assertNull($videoGame->getAverageRating());
    }

    /**
     * @param list<int> $ratings
     */
    private static function createVideoGame(array $ratings): VideoGame
    {
        $videoGame = new VideoGame();

        foreach ($ratings as $rating) {
            $videoGame->getReviews()->add((new Review())->setVideoGame($videoGame)->setRating($rating));
        }

        return $videoGame;
    }
}
