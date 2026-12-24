<?php

declare(strict_types=1);

namespace App\Doctrine\DataFixtures;

use App\Model\Entity\Tag;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

final class TagFixtures extends Fixture
{
    public const REFERENCE_PREFIX = 'tag_';

    private const NAMES = [
        'Action',
        'Aventure',
        'RPG',
        'FPS',
        'Stratégie',
        'Sport',
        'Course',
        'Plateforme',
        'Horreur',
        'Indépendant',
        'Monde ouvert',
        'Solo',
        'Multijoueur',
        'Coopération',
        'Réalité virtuelle',
    ];

    public function load(ObjectManager $manager): void
    {
        foreach (self::NAMES as $name) {
            $tag = (new Tag)->setName($name);

            $manager->persist($tag);
            $this->addReference(self::REFERENCE_PREFIX . $name, $tag);
        }

        $manager->flush();
    }
}
