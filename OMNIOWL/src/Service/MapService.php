<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Psr\Log\LoggerInterface;

class MapService
{
	private HttpClientInterface $httpClient;
	private LoggerInterface $logger;
	private string $nominatimBaseUrl = 'https://nominatim.openstreetmap.org';

	public function __construct(HttpClientInterface $httpClient, LoggerInterface $logger)
	{
		$this->httpClient = $httpClient;
		$this->logger = $logger;
	}

	/**
	 * Géocode une adresse en coordonnées GPS
	 */
	public function geocodeAddress(string $address, string $city, string $postalCode = null, string $country = 'France'): ?array
	{
		try {
			$query = trim("$address, $city");
			if ($postalCode) {
				$query .= ", $postalCode";
			}
			$query .= ", $country";

			$response = $this->httpClient->request('GET', $this->nominatimBaseUrl . '/search', [
				'query' => [
					'q' => $query,
					'format' => 'json',
					'limit' => 1,
					'addressdetails' => 1
				],
				'headers' => [
					'User-Agent' => 'OMNIOWL-App/1.0'
				]
			]);

			$data = $response->toArray();

			if (!empty($data)) {
				$result = $data[0];
				return [
					'lat' => (float) $result['lat'],
					'lon' => (float) $result['lon'],
					'display_name' => $result['display_name'] ?? $query,
					'city' => $result['address']['city'] ?? $result['address']['town'] ?? $result['address']['village'] ?? $city
				];
			}

			return null;
		} catch (\Exception $e) {
			$this->logger->error('Geocoding failed', [
				'address' => $address,
				'city' => $city,
				'error' => $e->getMessage()
			]);
			return null;
		}
	}

	/**
	 * Récupère les contours d'une ville via Overpass API
	 */
	public function getCityBoundaries(string $cityName, string $postalCode = null): ?array
	{
		try {
			$query = '[out:json][timeout:25];';

			if ($postalCode) {
				$query .= "(relation[\"name\"=\"$cityName\"][\"postal_code\"=\"$postalCode\"][\"admin_level\"~\"^(8|9|10)$\"];);";
			} else {
				$query .= "(relation[\"name\"=\"$cityName\"][\"admin_level\"~\"^(8|9|10)$\"];);";
			}

			$query .= 'out geom;';

			$response = $this->httpClient->request('POST', 'https://overpass-api.de/api/interpreter', [
				'body' => $query,
				'headers' => [
					'Content-Type' => 'text/plain',
					'User-Agent' => 'OMNIOWL-App/1.0'
				],
				'timeout' => 30
			]);

			$data = $response->toArray();

			if (!empty($data['elements'])) {
				$boundaries = [];
				foreach ($data['elements'] as $element) {
					if (isset($element['members'])) {
						$coordinates = $this->extractCoordinatesFromMembers($element['members']);
						if (!empty($coordinates)) {
							$boundaries[] = $coordinates;
						}
					}
				}
				return $boundaries;
			}

			return null;
		} catch (\Exception $e) {
			$this->logger->error('City boundaries fetch failed', [
				'city' => $cityName,
				'postal_code' => $postalCode,
				'error' => $e->getMessage()
			]);
			return null;
		}
	}

	/**
	 * Génère les données de carte pour une annonce de prestation
	 */
	public function generatePrestationMapData(array $annonce): array
	{
		$lieuDepart = $annonce['lieu_depart'];
		$address = trim(($lieuDepart['num_rue'] ?? '') . ' ' . ($lieuDepart['nom_rue'] ?? ''));

		// Géocodage de l'adresse
		$coordinates = $this->geocodeAddress(
			$address,
			$lieuDepart['ville'],
			$lieuDepart['code_postal'] ?? null
		);

		$mapData = [
			'type' => 'prestation',
			'center' => $coordinates ? [$coordinates['lat'], $coordinates['lon']] : [48.8566, 2.3522], // Paris par défaut
			'zoom' => 13,
			'markers' => [],
			'boundaries' => null
		];

		if ($coordinates) {
			$mapData['markers'][] = [
				'lat' => $coordinates['lat'],
				'lon' => $coordinates['lon'],
				'popup' => "📍 Lieu d'intervention<br><strong>{$lieuDepart['ville']}</strong><br>{$address}",
				'icon' => 'prestation'
			];

			// Récupérer les contours de la ville
			$boundaries = $this->getCityBoundaries($lieuDepart['ville'], $lieuDepart['code_postal'] ?? null);
			if ($boundaries) {
				$mapData['boundaries'] = $boundaries;
				$mapData['zoom'] = 12; // Zoom un peu plus large pour voir les contours
			}
		}

		return $mapData;
	}

	/**
	 * Génère les données de carte pour une annonce de livraison
	 */
	public function generateLivraisonMapData(array $annonce): array
	{
		$lieuDepart = $annonce['lieu_depart'];
		$lieuArrivee = $annonce['details']['lieu_arrivee'];

		$addressDepart = trim(($lieuDepart['num_rue'] ?? '') . ' ' . ($lieuDepart['nom_rue'] ?? ''));
		$addressArrivee = trim(($lieuArrivee['num_rue'] ?? '') . ' ' . ($lieuArrivee['nom_rue'] ?? ''));

		// Géocodage des deux adresses
		$coordsDepart = $this->geocodeAddress(
			$addressDepart,
			$lieuDepart['ville'],
			$lieuDepart['code_postal'] ?? null
		);

		$coordsArrivee = $this->geocodeAddress(
			$addressArrivee,
			$lieuArrivee['ville'],
			$lieuArrivee['code_postal'] ?? null
		);

		$mapData = [
			'type' => 'livraison',
			'zoom' => 10,
			'markers' => [],
			'route' => null
		];

		if ($coordsDepart && $coordsArrivee) {
			// Calculer le centre entre les deux points
			$centerLat = ($coordsDepart['lat'] + $coordsArrivee['lat']) / 2;
			$centerLon = ($coordsDepart['lon'] + $coordsArrivee['lon']) / 2;
			$mapData['center'] = [$centerLat, $centerLon];

			// Ajouter les marqueurs
			$mapData['markers'][] = [
				'lat' => $coordsDepart['lat'],
				'lon' => $coordsDepart['lon'],
				'popup' => "🚚 Point de départ<br><strong>{$lieuDepart['ville']}</strong><br>{$addressDepart}",
				'icon' => 'start'
			];

			$mapData['markers'][] = [
				'lat' => $coordsArrivee['lat'],
				'lon' => $coordsArrivee['lon'],
				'popup' => "🎯 Point d'arrivée<br><strong>{$lieuArrivee['ville']}</strong><br>{$addressArrivee}",
				'icon' => 'end'
			];

			// Données pour tracer la route
			$mapData['route'] = [
				'start' => [$coordsDepart['lat'], $coordsDepart['lon']],
				'end' => [$coordsArrivee['lat'], $coordsArrivee['lon']]
			];

			// Ajuster le zoom selon la distance
			$distance = $this->calculateDistance(
				$coordsDepart['lat'],
				$coordsDepart['lon'],
				$coordsArrivee['lat'],
				$coordsArrivee['lon']
			);
			$mapData['zoom'] = $this->getZoomLevelFromDistance($distance);
		} else {
			$mapData['center'] = [48.8566, 2.3522]; // Paris par défaut
		}

		return $mapData;
	}

	/**
	 * Génère les données de carte pour une annonce de trajet
	 */
	public function generateTrajetMapData(array $annonce): array
	{
		$lieuDepart = $annonce['lieu_depart'];
		$lieuDestination = $annonce['details']['lieu_destination'];

		$addressDepart = trim(($lieuDepart['num_rue'] ?? '') . ' ' . ($lieuDepart['nom_rue'] ?? ''));
		$addressDestination = trim(($lieuDestination['num_rue'] ?? '') . ' ' . ($lieuDestination['nom_rue'] ?? ''));

		// Géocodage des deux adresses
		$coordsDepart = $this->geocodeAddress(
			$addressDepart,
			$lieuDepart['ville'],
			$lieuDepart['code_postal'] ?? null
		);

		$coordsDestination = $this->geocodeAddress(
			$addressDestination,
			$lieuDestination['ville'],
			$lieuDestination['code_postal'] ?? null
		);

		$mapData = [
			'type' => 'trajet',
			'zoom' => 10,
			'markers' => [],
			'route' => null
		];

		if ($coordsDepart && $coordsDestination) {
			// Calculer le centre entre les deux points
			$centerLat = ($coordsDepart['lat'] + $coordsDestination['lat']) / 2;
			$centerLon = ($coordsDepart['lon'] + $coordsDestination['lon']) / 2;
			$mapData['center'] = [$centerLat, $centerLon];

			// Ajouter les marqueurs
			$mapData['markers'][] = [
				'lat' => $coordsDepart['lat'],
				'lon' => $coordsDepart['lon'],
				'popup' => "🚗 Départ<br><strong>{$lieuDepart['ville']}</strong><br>{$addressDepart}",
				'icon' => 'start'
			];

			$mapData['markers'][] = [
				'lat' => $coordsDestination['lat'],
				'lon' => $coordsDestination['lon'],
				'popup' => "🎯 Destination<br><strong>{$lieuDestination['ville']}</strong><br>{$addressDestination}",
				'icon' => 'end'
			];

			// Données pour tracer la route
			$mapData['route'] = [
				'start' => [$coordsDepart['lat'], $coordsDepart['lon']],
				'end' => [$coordsDestination['lat'], $coordsDestination['lon']]
			];

			// Ajuster le zoom selon la distance
			$distance = $this->calculateDistance(
				$coordsDepart['lat'],
				$coordsDepart['lon'],
				$coordsDestination['lat'],
				$coordsDestination['lon']
			);
			$mapData['zoom'] = $this->getZoomLevelFromDistance($distance);
		} else {
			$mapData['center'] = [48.8566, 2.3522]; // Paris par défaut
		}

		return $mapData;
	}

	/**
	 * Génère les données de carte selon le type d'annonce
	 */
	public function generateMapDataForAnnonce(array $annonce): array
	{
		switch ($annonce['type']) {
			case 'prestation':
				return $this->generatePrestationMapData($annonce);
			case 'livraison':
				return $this->generateLivraisonMapData($annonce);
			case 'trajet':
				return $this->generateTrajetMapData($annonce);
			default:
				return [
					'type' => 'unknown',
					'center' => [48.8566, 2.3522],
					'zoom' => 6,
					'markers' => []
				];
		}
	}

	/**
	 * Calcule la distance entre deux points GPS en kilomètres
	 */
	private function calculateDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
	{
		$earthRadius = 6371; // Rayon de la Terre en km

		$dLat = deg2rad($lat2 - $lat1);
		$dLon = deg2rad($lon2 - $lon1);

		$a = sin($dLat / 2) * sin($dLat / 2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) * sin($dLon / 2);
		$c = 2 * atan2(sqrt($a), sqrt(1 - $a));

		return $earthRadius * $c;
	}

	/**
	 * Détermine le niveau de zoom optimal selon la distance
	 */
	private function getZoomLevelFromDistance(float $distanceKm): int
	{
		if ($distanceKm < 1) return 15;
		if ($distanceKm < 5) return 13;
		if ($distanceKm < 20) return 11;
		if ($distanceKm < 50) return 9;
		if ($distanceKm < 200) return 8;
		return 7;
	}

	/**
	 * Extrait les coordonnées des membres d'une relation OSM
	 */
	private function extractCoordinatesFromMembers(array $members): array
	{
		$coordinates = [];

		foreach ($members as $member) {
			if (isset($member['geometry']) && is_array($member['geometry'])) {
				foreach ($member['geometry'] as $point) {
					if (isset($point['lat'], $point['lon'])) {
						$coordinates[] = [$point['lat'], $point['lon']];
					}
				}
			}
		}

		return $coordinates;
	}
}
