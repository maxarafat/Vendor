<?php
namespace VMP\Modules\AI;

defined('ABSPATH') || exit;

class CircuitBreaker
{
    public function __construct(private ProviderMonitor $monitor, private int $failureThreshold = 5, private int $cooldownSeconds = 300)
    {
    }

    public function isOpen(string $provider): bool
    {
        $health = $this->monitor->getHealth($provider);
        $failures = (int) ($health['failures'] ?? 0);
        $lastFailedAt = $health['last_failed_at'] ?? null;

        if ($failures >= $this->failureThreshold) {
            if ($lastFailedAt === null) {
                return true;
            }
            $failedTs = strtotime($lastFailedAt);
            if ($failedTs === false) {
                return true;
            }

            if ((time() - $failedTs) < $this->cooldownSeconds) {
                return true;
            }
        }

        return false;
    }

    public function recordSuccess(string $provider): void
    {
        $this->monitor->markSuccess($provider);
    }

    public function recordFailure(string $provider): void
    {
        $this->monitor->markFailure($provider);
    }
}
