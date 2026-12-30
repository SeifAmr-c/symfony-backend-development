<?php

namespace App\Dto;

use App\Entity\User;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[UniqueEntity(fields: ['email'], entityClass: User::class, message: 'This email is already registered.')]
class RegistrationInput
{
    public function __construct(
        #[Assert\NotBlank(message: 'Please enter your full name.')]
        #[Assert\Length(max: 255)]
        public readonly string $fullName = '',

        #[Assert\NotBlank(message: 'Please enter your email.')]
        #[Assert\Email(message: 'Please enter a valid email.')]
        #[Assert\Length(max: 180)]
        public readonly string $email = '',

        #[Assert\NotBlank(message: 'Please enter a password.')]
        #[Assert\Length(min: 6, max: 4096, minMessage: 'Password must be at least {{ limit }} characters.')]
        public readonly string $password = '',
    ) {}
}
