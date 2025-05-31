<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
	#[Route('/', name: 'home')]
	function index(): Response
	{
		return $this->render('home/index.html.twig', [
			'controller_name' => 'HomeController',
		]);
	}

	#[Route('/login', name: 'login')]
	function login(): Response
	{
		return $this->render('home/login.html.twig', [
			'controller_name' => 'HomeController',
		]);
	}

	#[Route('/register', name: 'register')]
	function register(): Response
	{
		return $this->render('home/register.html.twig', [
			'controller_name' => 'HomeController',
		]);
	}
}
