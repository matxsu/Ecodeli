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
		dump($request);
		dd($request);
		$name = $request->query->get('name', 'World');
		return new Response('Hello ' . $name);
	}
}
