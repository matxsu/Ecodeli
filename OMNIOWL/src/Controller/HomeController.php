<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController
{
	#[Route(path: "/", name: "home")]
	function index () : Response {
		return new Response('Bonjour tout le monde');
	}

}
