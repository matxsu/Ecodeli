<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
	#[Route(path: "/", name: "home")]
	function index(): Response
	{
		return $this->redirectToRoute('home'); /*Exemple de fonction utilisable par AbstractController*/
		return new Response('Bonjour tout le monde');
	}
}
