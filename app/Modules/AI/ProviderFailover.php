<?php
namespace VMP\Modules\AI;

defined('ABSPATH') || exit;

/**
 * Class ProviderFailover
 *
 * Resolves the best provider for a capability using configured priority and provider health.
 */
class ProviderFailover
{
    public function __construct(
        private CapabilityRegistry $registry,
        private ProviderHealth $health
    ) {
    }

    public function resolve(string $capability): string
    {
        foreach ($this->registry->providersFor($capability) as $provider) {
            if ($this->health->isHealthy($provider)) {
                return $provider;
            }
        }

        $providers = $this->registry->providersFor($capability);

        return $providers[0] ?? 'unconfigured';
    }

    public function providersFor(string $capability): array
    {
        return $this->registry->providersFor($capability);
    }
}
