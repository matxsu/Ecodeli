<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;

final class BackOfficeController extends AbstractController
{
    #[Route('/backoffice', name: 'backoffice.index')]
    public function index(Request $request): Response
    {
        // return new Response('BackOffice Accueil');
        return $this->render('back_office/index.html.twig', [
            'controller_name' => 'BackOffice'
        ]);
    }

    #[Route('/backoffice/{slug}-{id}', name: 'user.show', requirements: ['id' => '\d+', 'slug' => '[a-z0-9-]+'])]
    public function show(Request $request, string $slug, int $id): Response
    {
        //Ces deux lignes font la même chose, mais sont différentes (this->json fait des trucs en plus)
        //return new JsonResponse(['slug' => $slug]);
        return $this->json(['slug' => $slug]);
    }
}
