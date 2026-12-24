<?php

declare(strict_types=1);

namespace App\Tests\Unit\Rating;

use App\Model\Entity\Review;
use App\Model\Entity\VideoGame;
use App\Rating\RatingHandler;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CountRatingsPerValueTest extends TestCase
{
    /**
     * @param list<int>       $ratings
     * @param array<int, int> $expectedCounts
     */
    #[DataProvider('provideRatings')]
    public function testShouldCountRatingsPerValue(array $ratings, array $expectedCounts): void
    {
        $videoGame = self::createVideoGame($ratings);

        (new RatingHandler())->countRatingsPerValue($videoGame);

        self::assertSame($expectedCounts, self::getCounts($videoGame));
    }

    /**
     * @return iterable<string, array{list<int>, array<int, int>}>
     */
    public static function provideRatings(): iterable
    {
        yield 'no review' => [[], [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0]];
        yield 'single review' => [[4], [1 => 0, 2 => 0, 3 => 0, 4 => 1, 5 => 0]];
        yield 'one review per value' => [[1, 2, 3, 4, 5], [1 => 1, 2 => 1, 3 => 1, 4 => 1, 5 => 1]];
        yield 'identical ratings' => [[5, 5, 5], [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 3]];
        yield 'polarized ratings' => [[1, 5, 5, 1, 5], [1 => 2, 2 => 0, 3 => 0, 4 => 0, 5 => 3]];
        yield 'different count for each value' => [
            [5, 3, 4, 2, 5, 3, 4, 5, 4, 2, 5, 3, 4, 5, 1],
            [1 => 1, 2 => 2, 3 => 3, 4 => 4, 5 => 5],
        ];
    }

    public function testShouldNotAccumulateCountsWhenCalledTwice(): void
    {
        $videoGame = self::createVideoGame([1, 2, 3, 4, 5, 5]);
        $ratingHandler = new RatingHandler();

        $ratingHandler->countRatingsPerValue($videoGame);
        $ratingHandler->countRatingsPerValue($videoGame);

        self::assertSame([1 => 1, 2 => 1, 3 => 1, 4 => 1, 5 => 2], self::getCounts($videoGame));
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

    /**
     * @return array<int, int>
     */
    private static function getCounts(VideoGame $videoGame): array
    {
        $numberOfRatings = $videoGame->getNumberOfRatingsPerValue();

        return [
            1 => $numberOfRatings->getNumberOfOne(),
            2 => $numberOfRatings->getNumberOfTwo(),
            3 => $numberOfRatings->getNumberOfThree(),
            4 => $numberOfRatings->getNumberOfFour(),
            5 => $numberOfRatings->getNumberOfFive(),
        ];
    }
}
