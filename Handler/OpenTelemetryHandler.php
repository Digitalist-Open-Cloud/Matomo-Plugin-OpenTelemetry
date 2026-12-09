<?php

namespace Piwik\Plugins\OpenTelemetry\Handler;

use Monolog\Handler\AbstractProcessingHandler;
use Monolog\LogRecord as MonologRecord;
use OpenTelemetry\API\Globals;
use OpenTelemetry\API\Logs\LogRecord;
use Piwik\Plugins\OpenTelemetry\OpenTelemetry;

class OpenTelemetryHandler extends AbstractProcessingHandler
{
    protected function write(MonologRecord $record): void
    {
        $otelLogger = Globals::loggerProvider()
          ->getLogger('matomo');

        $attributes = [];
        $levelName = $record->level->getName();
        $attributes['monolog.channel'] = $record->channel;
        $attributes['monolog.level']   = $levelName;

        foreach ($record->context as $key => $value) {
            $key = is_string($key) ? $key : 'context_' . $key;
            if (OpenTelemetry::isSecretName($key)) {
                $attributes['context.' . $key] = OpenTelemetry::MASK;
            } elseif (is_scalar($value)) {
                $attributes['context.' . $key] = $value;
            } else {
                $attributes['context.' . $key] = json_encode($value);
            }
        }

        $logRecord = (new LogRecord())
          ->setBody($record->message)
          ->setSeverityText($levelName)
          ->setSeverityNumber($this->mapLevel($levelName))
          ->setAttributes($attributes)
          ->setTimestamp(
              (int) ($record->datetime->getTimestamp() * 1_000_000_000)
          );

        $otelLogger->emit($logRecord);
    }

    private function mapLevel(string $levelName): int
    {
        return match (strtoupper($levelName)) {
            'VERBOSE' => 5,
            'DEBUG'   => 7,
            'INFO'    => 9,
            'WARN'    => 13,
            'ERROR'   => 17,
            default   => 9,
        };
    }
}
