<?php

declare(strict_types=1);

namespace App\Doctrine\EntityListener;

use App\Model\Entity\User;
use Doctrine\ORM\Mapping\PrePersist;
use LogicException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final readonly class UserListener
{
    public function __construct(private UserPasswordHasherInterface $passwordHasher)
    {
    }

    #[PrePersist]
    public function hashPassword(User $user): void
    {
        $plainPassword = $user->getPlainPassword();

        if (null === $plainPassword) {
            throw new LogicException('A plain password is required to create a user.');
        }

        $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));
    }
}
