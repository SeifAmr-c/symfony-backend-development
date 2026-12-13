<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;


class UserController extends AbstractController {
    #[Route('/api/users/{id}',methods:['GET'])]
    public function getUsers(int $id):JsonResponse {
        return $this->json(['id'=>$id,'name'=>'test']);
    }
    #[Route('/api/search',methods:['GET'])]
    public function search(Request $request):JsonResponse {
        $name = $request->query->get('name');
        return $this->json(['searchingFor'=>$name]);
    }

    #[Route('/users', methods: ['POST'])]
    public function create(Request $request):JsonResponse {
        $data = $request->toArray();
        $name = $data['name'] ?? null;
        return $this->json(['created'=>$name],201);
    }
}
