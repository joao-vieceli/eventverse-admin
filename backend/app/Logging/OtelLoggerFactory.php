<?php

declare(strict_types=1);

namespace App\Logging;

use Monolog\Logger;
use OpenTelemetry\API\Globals;
use OpenTelemetry\Contrib\Logs\Monolog\Handler as OtelMonologHandler;
use Psr\Log\LoggerInterface;

/**
 * Canal de log "otel": envia os logs do Laravel para o ClickStack (HyperDX)
 * via OpenTelemetry, junto com os traces da auto-instrumentação.
 * Sem OTEL ativo (ex.: testes com OTEL_SDK_DISABLED), o provider é noop
 * e nada é exportado.
 */
class OtelLoggerFactory
{
    public function __invoke(array $config): LoggerInterface
    {
        $handler = new OtelMonologHandler(
            Globals::loggerProvider(),
            $config['level'] ?? 'debug',
        );

        return new Logger($config['name'] ?? 'otel', [$handler]);
    }
}
