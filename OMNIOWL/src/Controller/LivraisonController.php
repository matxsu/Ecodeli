<?php

namespace App\Controller;

use App\Entity\Livraison;
use App\Repository\LivraisonRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/livraison')]
class LivraisonController extends AbstractController
{
    #[Route('/', name: 'app_livraison_index', methods: ['GET'])]
    public function index(LivraisonRepository $livraisonRepository): Response
    {
        return $this->render('livraisons/index.html.twig', [
            'livraisons' => $livraisonRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_livraison_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        if ($request->isMethod('POST')) {
            $livraison = new Livraison();
            $livraison->setNom($request->request->get('nom'))
                ->setPrenom($request->request->get('prenom'))
                ->setTelephone($request->request->get('telephone'))
                ->setAdresseLivraison($request->request->get('adresseLivraison'))
                ->setPointRelais($request->request->get('pointRelais'))
                ->setInstructionsClient($request->request->get('instructionsClient'))
                ->setTypeColis($request->request->get('typeColis'))
                ->setPoidsColis((float)$request->request->get('poidsColis'))
                ->setNomExpediteur($request->request->get('nomExpediteur'))
                ->setPrenomExpediteur($request->request->get('prenomExpediteur'))
                ->setTelephoneExpediteur($request->request->get('telephoneExpediteur'))
                ->setAdresseExpediteur($request->request->get('adresseExpediteur'))
                ->setInstructionsExpediteur($request->request->get('instructionsExpediteur'));

            $entityManager->persist($livraison);
            $entityManager->flush();

            $this->addFlash('success', 'Votre demande de livraison a été enregistrée avec succès !');
            return $this->redirectToRoute('app_livraison_index');
        }

        return $this->render('livraisons/new.html.twig');
    }

    #[Route('/{id}', name: 'app_livraison_show', methods: ['GET'])]
    public function show(Livraison $livraison): Response
    {
        return $this->render('livraisons/show.html.twig', [
            'livraison' => $livraison,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_livraison_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Livraison $livraison, EntityManagerInterface $entityManager): Response
    {
        if ($request->isMethod('POST')) {
            $livraison->setNom($request->request->get('nom'))
                ->setPrenom($request->request->get('prenom'))
                ->setTelephone($request->request->get('telephone'))
                ->setAdresseLivraison($request->request->get('adresseLivraison'))
                ->setPointRelais($request->request->get('pointRelais'))
                ->setInstructionsClient($request->request->get('instructionsClient'))
                ->setTypeColis($request->request->get('typeColis'))
                ->setPoidsColis((float)$request->request->get('poidsColis'))
                ->setNomExpediteur($request->request->get('nomExpediteur'))
                ->setPrenomExpediteur($request->request->get('prenomExpediteur'))
                ->setTelephoneExpediteur($request->request->get('telephoneExpediteur'))
                ->setAdresseExpediteur($request->request->get('adresseExpediteur'))
                ->setInstructionsExpediteur($request->request->get('instructionsExpediteur'));

            $entityManager->flush();

            $this->addFlash('success', 'La livraison a été mise à jour avec succès !');
            return $this->redirectToRoute('app_livraison_show', ['id' => $livraison->getId()]);
        }

        return $this->render('livraisons/edit.html.twig', [
            'livraison' => $livraison,
        ]);
    }
} 