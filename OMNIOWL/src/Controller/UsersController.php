<?php

namespace App\Controller;

use App\Repository\COMPTERepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
// use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class UsersController extends AbstractController
{
    #[Route('/users', name: 'users.index')]
    public function index(COMPTERepository $compteRepository): Response
    {
        $users = $compteRepository->findAll();
        dump($users);
        return $this->render('users/index.html.twig', [
            'controller_name' => 'UsersController on the index page',
            'users' => $users,
        ]);
    }

    // #[Route('/users/create', name: 'users.create')]
    // public function create(Request $request, COMPTERepository $compteRepository): Response
    // {
    //     return $this->render('users/create.html.twig', [
    //         'controller_name' => 'UsersController on the create page',
    //     ]);
    // }

    #[Route('/users/{id}', name: 'users.show')]
    public function show(int $id, COMPTERepository $compteRepository): Response
    {
        $user = $compteRepository->find($id);
        return $this->render('users/show.html.twig', [
            'controller_name' => 'UsersController on the show page',
            'user' => $user,
        ]);
    }
}
