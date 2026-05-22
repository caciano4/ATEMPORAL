<?php

declare(strict_types=1);

namespace Atemporal\Infrastructure\Doctrine;

use Atemporal\Infrastructure\Doctrine\Type\ContentSnippetType;
use Atemporal\Infrastructure\Doctrine\Type\SlugType;
use Atemporal\Infrastructure\Doctrine\Type\TimelineEventIdType;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Types\Type;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;

final class EntityManagerFactory
{
    private static bool $typesRegistered = false;

    /**
     * @param array<string, mixed> $connection DBAL connection params (e.g. ['driver' => 'pdo_sqlite', 'memory' => true])
     */
    public static function create(array $connection, bool $devMode = true): EntityManager
    {
        self::registerCustomTypes();

        $mappingDir = dirname(__DIR__, 3) . '/config/doctrine/mappings';

        $config = ORMSetup::createXMLMetadataConfiguration(
            paths: [$mappingDir],
            isDevMode: $devMode,
            isXsdValidationEnabled: false,
        );

        $conn = DriverManager::getConnection($connection, $config);

        return new EntityManager($conn, $config);
    }

    private static function registerCustomTypes(): void
    {
        if (self::$typesRegistered) {
            return;
        }

        if (!Type::hasType(SlugType::NAME)) {
            Type::addType(SlugType::NAME, SlugType::class);
        }
        if (!Type::hasType(ContentSnippetType::NAME)) {
            Type::addType(ContentSnippetType::NAME, ContentSnippetType::class);
        }
        if (!Type::hasType(TimelineEventIdType::NAME)) {
            Type::addType(TimelineEventIdType::NAME, TimelineEventIdType::class);
        }

        self::$typesRegistered = true;
    }
}
