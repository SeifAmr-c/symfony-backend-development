<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class RegistrationController extends AbstractController
{
    #[Route('/api/register', name: 'api_register', methods: ['POST'])]
    public function register(
        Request $request,
        UserPasswordHasherInterface $hasher,
        EntityManagerInterface $em,
        ValidatorInterface $validator,
    ): JsonResponse {
        $data = $request->toArray();

        $user = new User();
        $user->setFullName($data['fullName'] ?? '');
        $user->setEmail($data['email'] ?? '');
        $plainPassword = $data['password'] ?? '';

        $errors = [];

        // 1. Validate the User entity (NotBlank, Email, UniqueEntity)
        foreach ($validator->validate($user) as $violation) {
            $errors[$violation->getPropertyPath()][] = $violation->getMessage();
        }

        // 2. Validate the plain password (it's not a User property)
        $passwordViolations = $validator->validate($plainPassword, [
            new Assert\NotBlank(message: 'Please enter a password.'),
            new Assert\Length(min: 6, minMessage: 'Password must be at least {{ limit }} characters.'),
        ]);
        foreach ($passwordViolations as $violation) {
            $errors['password'][] = $violation->getMessage();
        }

        if ($errors) {
            return $this->json(['errors' => $errors], 422);
        }

        $user->setPassword($hasher->hashPassword($user, $plainPassword));
        $em->persist($user);
        $em->flush();

        return $this->json([
            'id' => $user->getId(),
            'fullName' => $user->getFullName(),
            'email' => $user->getEmail(),
            'roles' => $user->getRoles(),
        ], 201);
    }
}
