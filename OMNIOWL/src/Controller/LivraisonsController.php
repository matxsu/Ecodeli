<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class LivraisonsController extends AbstractController
{
    #[Route('/livraisons', name: 'app_livraisons')]
    public function index(): Response
    {
        return $this->render('livraisons/index.html.twig', [
            'controller_name' => 'LivraisonsController',
        ]);
    }
}
