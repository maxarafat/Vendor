<?php
namespace VMP\Modules\AI\Workflows;

defined('ABSPATH') || exit;

use VMP\Modules\AI\AIConfiguration;
use VMP\Modules\AI\Cache\AICache;

/**
 * Class WorkflowEngine
 *
 * Description of administrative platform component WorkflowEngine.
 *
 * @package vendor-marketplace
 */
class WorkflowEngine
{
    public function __construct(
        private AICache $cache,
        private AIConfiguration $configuration
    ) {
    }

    /**
     * Run functionality helper.
     *
     * @param WorkflowInterface $workflow Description index.
     * @param WorkflowContext $context Description index.
     * @param array $options Description index.
     * @return WorkflowContext Output payload.
     */
    public function run(WorkflowInterface $workflow, WorkflowContext $context, array $options = []): WorkflowContext
    {
        $runner = function () use ($workflow, $context): WorkflowContext {
            foreach ($workflow->steps() as $step) {
                $context = $step->handle($context);
            }

            return $context;
        };

        if (($options['cache'] ?? true) !== true || !$this->configuration->cacheEnabled()) {
            return $runner();
        }

        $key = $this->cache->workflowKey($workflow->name(), $context->all(), $options);

        return $this->cache->remember($key, $runner, $options['ttl'] ?? null);
    }
}
