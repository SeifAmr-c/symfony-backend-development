<?php

namespace App\Service;

use App\Dto\RegistrationInput;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class RegistrationService
{
    public function __construct(
        private EntityManagerInterface $em,
        private UserPasswordHasherInterface $hasher,
    ) {}

    public function register(RegistrationInput $input): User
    {
        $user = new User();
        $user->setFullName($input->fullName);
        $user->setEmail($input->email);
        $user->setPassword($this->hasher->hashPassword($user, $input->password));

        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }
}
