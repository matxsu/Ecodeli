<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class BackOfficeUserController extends AbstractController
{
    #[Route('/backoffice/{slug}-{id}', name: 'user.show', requirements: ['id' => '\d+', 'slug' => '[a-z0-9-]+'])]
    public function show(Request $request, string $slug, int $id): Response
    {
        //Ces deux lignes font la même chose, mais sont différentes (this->json fait des trucs en plus)
        //return new JsonResponse(['slug' => $slug]);
        return $this->json(['slug' => $slug]);
    }
}
