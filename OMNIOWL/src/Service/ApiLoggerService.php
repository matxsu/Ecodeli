<?php

namespace App\Service;

use App\Entity\LOGS;
use App\Entity\COMPTE;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

class ApiLoggerService
{
    private EntityManagerInterface $entityManager;
    private RequestStack $requestStack;

    public function __construct(
        EntityManagerInterface $entityManager,
        RequestStack $requestStack
    ) {
        $this->entityManager = $entityManager;
        $this->requestStack = $requestStack;
    }

    /**
     * Log une opération API (CREATE, UPDATE, DELETE)
     */
    public function logApiOperation(
        string $actionType,
        string $entityType,
        ?int $entityId,
        COMPTE $compte,
        ?array $oldData = null,
        ?array $newData = null,
        ?string $description = null
    ): void {
        $request = $this->requestStack->getCurrentRequest();

        $log = new LOGS();
        $log->setTimestamp(new \DateTimeImmutable());
        $log->setActionType($actionType);
        $log->setEntityType($entityType);
        $log->setEntityId($entityId);
        $log->setCompte($compte);
        $log->setOldData($oldData);
        $log->setNewData($newData);

        // Description automatique si non fournie
        if (!$description) {
            $description = $this->generateDescription($actionType, $entityType, $entityId);
        }
        $log->setDescriptionAction($description);

        // Informations de la requête
        if ($request) {
            $log->setIpAddress($request->getClientIp());
            $log->setUserAgent($request->headers->get('User-Agent'));
        }

        $this->entityManager->persist($log);
        $this->entityManager->flush();
    }

    /**
     * Log spécifique pour création d'entité
     */
    public function logCreate(
        string $entityType,
        int $entityId,
        COMPTE $compte,
        array $data
    ): void {
        $this->logApiOperation(
            'CREATE',
            $entityType,
            $entityId,
            $compte,
            null,
            $this->sanitizeData($data),
            "Création d'un nouvel enregistrement {$entityType} (ID: {$entityId})"
        );
    }

    /**
     * Log spécifique pour mise à jour d'entité
     */
    public function logUpdate(
        string $entityType,
        int $entityId,
        COMPTE $compte,
        array $oldData,
        array $newData
    ): void {
        $this->logApiOperation(
            'UPDATE',
            $entityType,
            $entityId,
            $compte,
            $this->sanitizeData($oldData),
            $this->sanitizeData($newData),
            "Modification de l'enregistrement {$entityType} (ID: {$entityId})"
        );
    }

    /**
     * Log spécifique pour suppression d'entité
     */
    public function logDelete(
        string $entityType,
        int $entityId,
        COMPTE $compte,
        array $deletedData
    ): void {
        $this->logApiOperation(
            'DELETE',
            $entityType,
            $entityId,
            $compte,
            $this->sanitizeData($deletedData),
            null,
            "Suppression de l'enregistrement {$entityType} (ID: {$entityId})"
        );
    }

    /**
     * Génère une description automatique
     */
    private function generateDescription(string $actionType, string $entityType, ?int $entityId): string
    {
        $actions = [
            'CREATE' => 'Création',
            'UPDATE' => 'Modification',
            'DELETE' => 'Suppression'
        ];

        $action = $actions[$actionType] ?? $actionType;
        $idText = $entityId ? " (ID: {$entityId})" : "";

        return "{$action} via API - {$entityType}{$idText}";
    }

    /**
     * Nettoie les données sensibles avant stockage
     */
    private function sanitizeData(array $data): array
    {
        $sensitiveFields = ['passwd', 'password', 'passwd_hash', 'token', 'secret'];

        $sanitized = $data;
        foreach ($sensitiveFields as $field) {
            if (isset($sanitized[$field])) {
                $sanitized[$field] = '[MASQUÉ]';
            }
        }

        return $sanitized;
    }

    /**
     * Récupère les logs récents pour une entité
     */
    public function getRecentLogs(string $entityType, ?int $entityId = null, int $limit = 50): array
    {
        $qb = $this->entityManager->createQueryBuilder();
        $qb->select('l')
            ->from(LOGS::class, 'l')
            ->where('l.entity_type = :entityType')
            ->setParameter('entityType', $entityType)
            ->orderBy('l.timestamp', 'DESC')
            ->setMaxResults($limit);

        if ($entityId) {
            $qb->andWhere('l.entity_id = :entityId')
                ->setParameter('entityId', $entityId);
        }

        return $qb->getQuery()->getResult();
    }
}
