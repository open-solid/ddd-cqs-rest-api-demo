<?php

use App\Platform\Activity\Infrastructure\ActivityExtension;
use App\Store\Product\Infrastructure\ProductExtension;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

/**
 * Runs one application of the project: a kernel context, such as "admin" or "api".
 *
 * All contexts share the modules of src/ and the configuration of config/. Each
 * context adds its own bundles, configuration, routes and presentation code
 * from context/<context>/. Each context has its own container and cache.
 */
final class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    public function __construct(
        string $environment,
        bool $debug,
        private readonly string $context,
    ) {
        if (!preg_match('/^[a-z][a-z0-9_]*$/D', $context) || !is_dir($this->getContextDir())) {
            throw new InvalidArgumentException(sprintf('The kernel context "%s" does not exist in the "context" directory.', $context));
        }

        parent::__construct($environment, $debug);
    }

    public function getContext(): string
    {
        return $this->context;
    }

    public function getCacheDir(): string
    {
        $dir = $_SERVER['APP_CACHE_DIR'] ?? null;

        return (is_string($dir) ? $dir : $this->getProjectDir().'/var/cache').'/'.$this->context.'/'.$this->environment;
    }

    public function getLogDir(): string
    {
        $dir = $_SERVER['APP_LOG_DIR'] ?? null;

        return (is_string($dir) ? $dir : $this->getProjectDir().'/var/log').'/'.$this->context;
    }

    protected function getContainerClass(): string
    {
        return ucfirst($this->context).parent::getContainerClass();
    }

    protected function build(ContainerBuilder $container): void
    {
        $container->fileExists($this->getContextDir().'/config/bundles.php');
        $container->setParameter('kernel.context', $this->context);
        $container->setParameter('kernel.context_dir', $this->getContextDir());

        $container->registerExtension(new ProductExtension());
        $container->registerExtension(new ActivityExtension());
    }

    private function getContextDir(): string
    {
        return $this->getProjectDir().'/context/'.$this->context;
    }

    /**
     * The shared bundles of config/bundles.php, then the bundles of the context.
     *
     * @return array<class-string, array<string, bool>>
     */
    private function getBundlesDefinition(): array
    {
        $bundles = [];

        foreach ([$this->getProjectDir().'/config/bundles.php', $this->getContextDir().'/config/bundles.php'] as $path) {
            if (is_file($path)) {
                /** @var array<class-string, array<string, bool>> $definition */
                $definition = require $path;
                $bundles = array_merge($bundles, $definition);
            }
        }

        $resolved = [];

        foreach ($bundles as $class => $envs) {
            $this->resolveRequiredBundles($class, $envs, $bundles, $resolved);
        }

        /** @var array<class-string, array<string, bool>> $resolved */
        return $resolved;
    }

    private function configureContainer(ContainerConfigurator $container): void
    {
        foreach ([$this->getProjectDir().'/config', $this->getContextDir().'/config'] as $configDir) {
            $container->import($configDir.'/{packages}/*.{php,yaml}');
            $container->import($configDir.'/{packages}/'.$this->environment.'/*.{php,yaml}');
            $container->import($configDir.'/{services}.yaml');
            $container->import($configDir.'/{services}_'.$this->environment.'.yaml');
        }
    }

    private function configureRoutes(RoutingConfigurator $routes): void
    {
        foreach ([$this->getProjectDir().'/config', $this->getContextDir().'/config'] as $configDir) {
            $routes->import($configDir.'/{routes}/'.$this->environment.'/*.{php,yaml}');
            $routes->import($configDir.'/{routes}/*.{php,yaml}');
            $routes->import($configDir.'/{routes}.yaml');
        }
    }
}
