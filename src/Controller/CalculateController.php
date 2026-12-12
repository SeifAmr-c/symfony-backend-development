<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

class CalculateController extends AbstractController
{
    #[Route('/example/{x}/{y}')]
    public function calculate(int $x, int $y): JsonResponse
    {
        $result = $x * $y;
        return $this->json(['resut' => $result]);
    }
}
