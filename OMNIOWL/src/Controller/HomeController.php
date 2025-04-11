<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
	#[Route('/', name: 'home')]
	function index(Request $request): Response
	{
		/*dump($request); //Permets d'analyser les données liés avec la requêtes.
		dd($request);*/ //Permets la même chose mais fait un "Die" derrière -> N'execute pas la suite du code
		$name = stripslashes(htmlspecialchars($request->query->get('name', 'World')));
		echo new Response('<br>Hello ' . $name);
		return $this->render('home/index.html.twig', [
			'controller_name' => 'HomeController',
		]);
	}
}
