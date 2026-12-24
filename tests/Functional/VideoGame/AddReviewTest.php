<?php

declare(strict_types=1);

namespace App\Tests\Functional\VideoGame;

use App\Model\Entity\Review;
use App\Model\Entity\VideoGame;
use App\Tests\Functional\FunctionalTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;

final class AddReviewTest extends FunctionalTestCase
{
    private const USER_EMAIL = 'user+0@email.com';
    private const UNRATED_GAME = 'jeu-video-49';
    private const GAME_RATED_THREE_ONCE = 'jeu-video-1';
    private const GAME_REVIEWED_BY_EVERYONE = 'jeu-video-5';
    private const FORM = 'form[name="review"]';

    #[DataProvider('provideValidReviews')]
    public function testShouldAddReview(int $rating, string $comment, ?string $expectedComment): void
    {
        $this->login(self::USER_EMAIL);
        $this->submitReview((string) $rating, $comment);

        self::assertResponseRedirects('/'.self::UNRATED_GAME, Response::HTTP_FOUND);

        $reviews = $this->findReviews(self::UNRATED_GAME);
        self::assertCount(1, $reviews);
        self::assertSame(self::USER_EMAIL, $reviews[0]->getUser()->getEmail());
        self::assertSame($rating, $reviews[0]->getRating());
        self::assertSame($expectedComment, $reviews[0]->getComment());

        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists(self::FORM);
    }

    /**
     * @return iterable<string, array{int, string, ?string}>
     */
    public static function provideValidReviews(): iterable
    {
        yield 'rating and comment' => [4, 'Très bon jeu', 'Très bon jeu'];
        yield 'rating only' => [1, '', null];
        yield 'comment of maximum length' => [5, str_repeat('a', 1000), str_repeat('a', 1000)];
    }

    public function testShouldUpdateVideoGameStatistics(): void
    {
        $this->login(self::USER_EMAIL);
        $this->submitReview('5', '', self::GAME_RATED_THREE_ONCE);

        self::assertResponseRedirects('/'.self::GAME_RATED_THREE_ONCE);

        $videoGame = $this->findVideoGame(self::GAME_RATED_THREE_ONCE);
        self::assertSame(4, $videoGame->getAverageRating());
        self::assertSame(1, $videoGame->getNumberOfRatingsPerValue()->getNumberOfThree());
        self::assertSame(1, $videoGame->getNumberOfRatingsPerValue()->getNumberOfFive());
    }

    #[DataProvider('provideInvalidReviews')]
    public function testShouldRejectInvalidReview(string $rating, string $comment, string $invalidField): void
    {
        $this->login(self::USER_EMAIL);
        $this->submitReview($rating, $comment);

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        self::assertSelectorCount(1, self::FORM.' .is-invalid');
        self::assertSelectorExists(sprintf('[name="review[%s]"].is-invalid', $invalidField));
        self::assertCount(0, $this->findReviews(self::UNRATED_GAME));
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function provideInvalidReviews(): iterable
    {
        yield 'missing rating' => ['', 'Très bon jeu', 'rating'];
        yield 'rating below minimum' => ['0', 'Très bon jeu', 'rating'];
        yield 'rating above maximum' => ['6', 'Très bon jeu', 'rating'];
        yield 'comment too long' => ['4', str_repeat('a', 1001), 'comment'];
    }

    public function testShouldNotShowFormToAnonymousUser(): void
    {
        $this->get('/'.self::UNRATED_GAME);

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists(self::FORM);
    }

    public function testShouldRejectReviewFromAnonymousUser(): void
    {
        $this->postReview(self::UNRATED_GAME);

        self::assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
        self::assertCount(0, $this->findReviews(self::UNRATED_GAME));
    }

    public function testShouldRejectSecondReviewFromSameUser(): void
    {
        $this->login(self::USER_EMAIL);
        $reviewCount = count($this->findReviews(self::GAME_REVIEWED_BY_EVERYONE));

        $this->postReview(self::GAME_REVIEWED_BY_EVERYONE);

        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
        self::assertCount($reviewCount, $this->findReviews(self::GAME_REVIEWED_BY_EVERYONE));
    }

    private function submitReview(string $rating, string $comment, string $slug = self::UNRATED_GAME): void
    {
        $form = $this->get('/'.$slug)->selectButton('Poster')->form();
        $form->disableValidation();

        $this->client->submit($form, [
            'review[rating]' => $rating,
            'review[comment]' => $comment,
        ]);
    }

    private function postReview(string $slug): void
    {
        $this->client->request('POST', '/'.$slug, [
            'review' => ['rating' => '4', 'comment' => 'Très bon jeu'],
        ]);
    }

    /**
     * @return Review[]
     */
    private function findReviews(string $slug): array
    {
        return $this->getEntityManager()->getRepository(Review::class)->findBy([
            'videoGame' => $this->findVideoGame($slug),
        ]);
    }

    private function findVideoGame(string $slug): VideoGame
    {
        $videoGame = $this->getEntityManager()->getRepository(VideoGame::class)->findOneBy(['slug' => $slug]);
        self::assertNotNull($videoGame);

        return $videoGame;
    }
}
