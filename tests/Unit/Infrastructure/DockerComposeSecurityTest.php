<?php

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

final class DockerComposeSecurityTest extends TestCase
{
    public function testDatabasePortsAreOnlyPublishedOnLoopback(): void
    {
        $compose = Yaml::parseFile(__DIR__.'/../../../compose.override.yaml');
        if (!\is_array($compose)) {
            self::fail('Compose override must parse to an array.');
        }

        $services = $compose['services'] ?? null;
        if (!\is_array($services)) {
            self::fail('Compose override must define services.');
        }

        $database = $services['database'] ?? null;
        if (!\is_array($database)) {
            self::fail('Compose override must define the database service.');
        }

        $ports = $database['ports'] ?? [];
        if (!\is_array($ports)) {
            self::fail('Database ports must be an array.');
        }

        foreach ($ports as $port) {
            if (\is_string($port)) {
                self::assertStringStartsWith(
                    '127.0.0.1:',
                    $port,
                    sprintf('Database port "%s" must not bind to a public interface.', $port),
                );

                continue;
            }

            if (!\is_array($port)) {
                self::fail('Database port mappings must be strings or arrays.');
            }

            self::assertSame(
                '127.0.0.1',
                $port['host_ip'] ?? null,
                'Database port mappings must set host_ip to 127.0.0.1.',
            );
        }
    }
}
