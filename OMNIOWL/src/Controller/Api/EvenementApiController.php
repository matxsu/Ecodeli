<?php

namespace App\Controller\Api;

use App\Entity\EVENEMENT;
use App\Entity\COMPTE;
use App\Repository\EVENEMENTRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Doctrine\ORM\EntityManagerInterface;

#[Route('/api/evenements')]
class EvenementApiController extends AbstractController
{
	private EntityManagerInterface $entityManager;
	private EVENEMENTRepository $evenementRepository;

	public function __construct(
		EntityManagerInterface $entityManager,
		EVENEMENTRepository $evenementRepository
	) {
		$this->entityManager = $entityManager;
		$this->evenementRepository = $evenementRepository;
	}

	/**
	 * Récupérer tous les événements à venir d'un utilisateur
	 */
	#[Route('/upcoming/{userId}', name: 'api_evenements_upcoming', methods: ['GET'])]
	public function getUpcomingEvents(int $userId, Request $request): JsonResponse
	{
		try {
			$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);
			if (!$user) {
				return $this->json([
					'status' => 'error',
					'message' => 'Utilisateur non trouvé',
				], Response::HTTP_NOT_FOUND);
			}

			// 🆕 NOUVELLE LOGIQUE : Déterminer le type d'utilisateur et adapter la requête
			$userType = $request->query->get('user_type'); // Optionnel pour forcer un type

			// Si pas de type spécifié, détecter automatiquement selon les rôles
			if (!$userType) {
				if ($user->getPrestataire() && ($user->getPrestataire()->getStatus() === 'active' || $user->getPrestataire()->getStatus() === null)) {
					$userType = 'prestataire';
				} elseif ($user->getLivreur() && ($user->getLivreur()->getStatus() === 'active' || $user->getLivreur()->getStatus() === null)) {
					$userType = 'livreur';
				} else {
					$userType = 'particulier'; // Par défaut
				}
			}

			$now = new \DateTime();
			$events = [];

			switch ($userType) {
				case 'particulier':
					// Particulier : toutes les prestations, livraisons ou trajets où il est le créateur de l'annonce
					$events = $this->evenementRepository->createQueryBuilder('e')
						->join('e.annonce', 'a')
						->join('a.auteur', 'auteur')
						->leftJoin('a.lieu_depart_connu', 'lieu')
						->where('a.auteur = :user') // ✅ L'utilisateur est le créateur de l'annonce
						->andWhere('e.timestamp_debut >= :now')
						->setParameter('user', $user)
						->setParameter('now', $now)
						->orderBy('e.timestamp_debut', 'ASC')
						->getQuery()
						->getResult();
					break;

				case 'prestataire':
					// Prestataire : seulement les prestations qu'il a acceptées
					$events = $this->evenementRepository->createQueryBuilder('e')
						->join('e.annonce', 'a')
						->join('a.auteur', 'auteur')
						->leftJoin('a.lieu_depart_connu', 'lieu')
						->where('e.compte = :user') // ✅ L'événement est assigné au prestataire
						->andWhere('e.type_evenement = :typePrestation')
						->andWhere('e.timestamp_debut >= :now')
						->setParameter('user', $user)
						->setParameter('typePrestation', \App\Enum\TypeEvenement::PRESTATION)
						->setParameter('now', $now)
						->orderBy('e.timestamp_debut', 'ASC')
						->getQuery()
						->getResult();
					break;

				case 'livreur':
					// Livreur : seulement les livraisons ou trajets qu'il a acceptés
					$events = $this->evenementRepository->createQueryBuilder('e')
						->join('e.annonce', 'a')
						->join('a.auteur', 'auteur')
						->leftJoin('a.lieu_depart_connu', 'lieu')
						->where('e.compte = :user') // ✅ L'événement est assigné au livreur
						->andWhere('e.type_evenement IN (:typesLivraison)')
						->andWhere('e.timestamp_debut >= :now')
						->setParameter('user', $user)
						->setParameter('typesLivraison', [\App\Enum\TypeEvenement::LIVRAISON, \App\Enum\TypeEvenement::TRAJET])
						->setParameter('now', $now)
						->orderBy('e.timestamp_debut', 'ASC')
						->getQuery()
						->getResult();
					break;

				default:
					// Fallback : ancienne logique
					$events = $this->evenementRepository->createQueryBuilder('e')
						->join('e.annonce', 'a')
						->join('a.auteur', 'auteur')
						->leftJoin('a.lieu_depart_connu', 'lieu')
						->where('e.compte = :user')
						->andWhere('e.timestamp_debut >= :now')
						->setParameter('user', $user)
						->setParameter('now', $now)
						->orderBy('e.timestamp_debut', 'ASC')
						->getQuery()
						->getResult();
					break;
			}

			$eventsData = [];
			foreach ($events as $event) {
				// Calculer l'heure de fin
				$timestampDebut = $event->getTimestampDebut();
				$duree = $event->getDuree();

				// Convertir la durée TIME en timestamp
				$timestampFin = clone $timestampDebut;
				$timestampFin->add(new \DateInterval('PT' . $duree->format('H') . 'H' . $duree->format('i') . 'M'));

				$eventsData[] = [
					'id' => $event->getId(),
					'type' => $event->getTypeEvenement()->value,
					'timestamp_debut' => $timestampDebut->format('Y-m-d H:i:s'),
					'timestamp_fin' => $timestampFin->format('Y-m-d H:i:s'),
					'duree' => $duree->format('H:i'),
					'annonce' => [
						'id' => $event->getAnnonce()->getId(),
						'titre' => $event->getAnnonce()->getTitre(),
						'description' => $event->getAnnonce()->getDescription(),
						'prix' => $event->getAnnonce()->getPrix(),
						'auteur' => [
							'id' => $event->getAnnonce()->getAuteur()->getId(),
							'nom' => $event->getAnnonce()->getAuteur()->getNom(),
							'prenom' => $event->getAnnonce()->getAuteur()->getPrenom(),
						],
						'lieu_depart' => $event->getAnnonce()->getLieuDepartConnu() ? [
							'ville' => $event->getAnnonce()->getLieuDepartConnu()->getVille(),
							'code_postal' => $event->getAnnonce()->getLieuDepartConnu()->getCodePostal(),
							'adresse' => trim(($event->getAnnonce()->getLieuDepartConnu()->getNumRue() ?? '') . ' ' . ($event->getAnnonce()->getLieuDepartConnu()->getNomRue() ?? '')),
						] : null,
					],
					// Badge de couleur selon le type
					'color' => match ($event->getTypeEvenement()->value) {
						'livraison' => '#3498db', // Bleu
						'prestation' => '#e74c3c', // Rouge
						'trajet' => '#f39c12', // Orange
						default => '#95a5a6' // Gris
					},
					'icon' => match ($event->getTypeEvenement()->value) {
						'livraison' => '📦',
						'prestation' => '🔧',
						'trajet' => '🚗',
						default => '📅'
					}
				];
			}

			return $this->json([
				'status' => 'success',
				'data' => $eventsData,
				'total' => count($eventsData),
				'user_id' => $userId,
				'user_type' => $userType, // ✅ Indiquer le type détecté pour debug
				'query_logic' => match ($userType) {
					'particulier' => 'Événements où l\'utilisateur est créateur de l\'annonce',
					'prestataire' => 'Prestations acceptées par l\'utilisateur',
					'livreur' => 'Livraisons/trajets acceptés par l\'utilisateur',
					default => 'Logique par défaut'
				}
			], Response::HTTP_OK);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la récupération des événements : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	/**
	 * Récupérer les événements d'une semaine spécifique
	 */
	#[Route('/week/{userId}', name: 'api_evenements_week', methods: ['GET'])]
	public function getWeekEvents(int $userId, Request $request): JsonResponse
	{
		try {
			$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);
			if (!$user) {
				return $this->json([
					'status' => 'error',
					'message' => 'Utilisateur non trouvé',
				], Response::HTTP_NOT_FOUND);
			}

			// 🆕 NOUVELLE LOGIQUE : Déterminer le type d'utilisateur et adapter la requête
			$userType = $request->query->get('user_type'); // Optionnel pour forcer un type

			// Si pas de type spécifié, détecter automatiquement selon les rôles
			if (!$userType) {
				if ($user->getPrestataire() && ($user->getPrestataire()->getStatus() === 'active' || $user->getPrestataire()->getStatus() === null)) {
					$userType = 'prestataire';
				} elseif ($user->getLivreur() && ($user->getLivreur()->getStatus() === 'active' || $user->getLivreur()->getStatus() === null)) {
					$userType = 'livreur';
				} else {
					$userType = 'particulier'; // Par défaut
				}
			}

			// Récupérer la date de début de semaine (par défaut cette semaine)
			$dateParam = $request->query->get('date');
			$date = $dateParam ? new \DateTime($dateParam) : new \DateTime();

			// Calculer le début et la fin de la semaine
			$startOfWeek = clone $date;
			$startOfWeek->modify('monday this week')->setTime(0, 0, 0);

			$endOfWeek = clone $startOfWeek;
			$endOfWeek->modify('+6 days')->setTime(23, 59, 59);

			$events = [];

			switch ($userType) {
				case 'particulier':
					// Particulier : toutes les prestations, livraisons ou trajets où il est le créateur de l'annonce
					$events = $this->evenementRepository->createQueryBuilder('e')
						->join('e.annonce', 'a')
						->where('a.auteur = :user') // ✅ L'utilisateur est le créateur de l'annonce
						->andWhere('e.timestamp_debut BETWEEN :start AND :end')
						->setParameter('user', $user)
						->setParameter('start', $startOfWeek)
						->setParameter('end', $endOfWeek)
						->orderBy('e.timestamp_debut', 'ASC')
						->getQuery()
						->getResult();
					break;

				case 'prestataire':
					// Prestataire : seulement les prestations qu'il a acceptées
					$events = $this->evenementRepository->createQueryBuilder('e')
						->join('e.annonce', 'a')
						->where('e.compte = :user') // ✅ L'événement est assigné au prestataire
						->andWhere('e.type_evenement = :typePrestation')
						->andWhere('e.timestamp_debut BETWEEN :start AND :end')
						->setParameter('user', $user)
						->setParameter('typePrestation', \App\Enum\TypeEvenement::PRESTATION)
						->setParameter('start', $startOfWeek)
						->setParameter('end', $endOfWeek)
						->orderBy('e.timestamp_debut', 'ASC')
						->getQuery()
						->getResult();
					break;

				case 'livreur':
					// Livreur : seulement les livraisons ou trajets qu'il a acceptés
					$events = $this->evenementRepository->createQueryBuilder('e')
						->join('e.annonce', 'a')
						->where('e.compte = :user') // ✅ L'événement est assigné au livreur
						->andWhere('e.type_evenement IN (:typesLivraison)')
						->andWhere('e.timestamp_debut BETWEEN :start AND :end')
						->setParameter('user', $user)
						->setParameter('typesLivraison', [\App\Enum\TypeEvenement::LIVRAISON, \App\Enum\TypeEvenement::TRAJET])
						->setParameter('start', $startOfWeek)
						->setParameter('end', $endOfWeek)
						->orderBy('e.timestamp_debut', 'ASC')
						->getQuery()
						->getResult();
					break;

				default:
					// Fallback : ancienne logique
					$events = $this->evenementRepository->createQueryBuilder('e')
						->join('e.annonce', 'a')
						->where('e.compte = :user')
						->andWhere('e.timestamp_debut BETWEEN :start AND :end')
						->setParameter('user', $user)
						->setParameter('start', $startOfWeek)
						->setParameter('end', $endOfWeek)
						->orderBy('e.timestamp_debut', 'ASC')
						->getQuery()
						->getResult();
					break;
			}

			// Organiser les événements par jour
			$weekEvents = [];
			for ($i = 0; $i < 7; $i++) {
				$day = clone $startOfWeek;
				$day->modify("+{$i} days");
				$weekEvents[$day->format('Y-m-d')] = [
					'date' => $day->format('Y-m-d'),
					'day_name' => $day->format('l'),
					'day_number' => $day->format('j'),
					'month' => $day->format('F'),
					'events' => []
				];
			}

			foreach ($events as $event) {
				$dayKey = $event->getTimestampDebut()->format('Y-m-d');
				if (isset($weekEvents[$dayKey])) {
					$timestampDebut = $event->getTimestampDebut();
					$duree = $event->getDuree();
					$timestampFin = clone $timestampDebut;
					$timestampFin->add(new \DateInterval('PT' . $duree->format('H') . 'H' . $duree->format('i') . 'M'));

					$weekEvents[$dayKey]['events'][] = [
						'id' => $event->getId(),
						'type' => $event->getTypeEvenement()->value,
						'time_start' => $timestampDebut->format('H:i'),
						'time_end' => $timestampFin->format('H:i'),
						'title' => $event->getAnnonce()->getTitre(),
						'annonce_id' => $event->getAnnonce()->getId(),
						'color' => match ($event->getTypeEvenement()->value) {
							'livraison' => '#3498db',
							'prestation' => '#e74c3c',
							'trajet' => '#f39c12',
							default => '#95a5a6'
						},
						'icon' => match ($event->getTypeEvenement()->value) {
							'livraison' => '📦',
							'prestation' => '🔧',
							'trajet' => '🚗',
							default => '📅'
						}
					];
				}
			}

			return $this->json([
				'status' => 'success',
				'data' => array_values($weekEvents),
				'week_start' => $startOfWeek->format('Y-m-d'),
				'week_end' => $endOfWeek->format('Y-m-d'),
				'total_events' => count($events),
				'user_type' => $userType, // ✅ Indiquer le type détecté pour debug
				'query_logic' => match ($userType) {
					'particulier' => 'Événements où l\'utilisateur est créateur de l\'annonce',
					'prestataire' => 'Prestations acceptées par l\'utilisateur',
					'livreur' => 'Livraisons/trajets acceptés par l\'utilisateur',
					default => 'Logique par défaut'
				}
			], Response::HTTP_OK);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la récupération des événements : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}
}
