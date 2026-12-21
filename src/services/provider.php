<?php

/**
 * @package        remoteMarkdown
 * @subpackage     mod_remotemarkdown
 * @author         Thomas Finnern <InsideTheMachine.de>
 * @copyright  (c) 2026-2026 Thomas Finnern
 * @license        GNU General Public License version 2 or later; see LICENSE
 * @since          0.1.0
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Extension\Service\Provider\HelperFactory;
use Joomla\CMS\Extension\Service\Provider\Module;
use Joomla\CMS\Extension\Service\Provider\ModuleDispatcherFactory;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

return new class () implements ServiceProviderInterface {
    /**
     * Registers the module services with the DI container.
     *
     * @param   Container  $container  The DI container.
     *
     * @return  void
     */
    public function register(Container $container): void
    {
        // Bundled libraries (league/commonmark and dependencies)
        require_once \dirname(__DIR__) . '/vendor/autoload.php';

        $container->registerServiceProvider(new ModuleDispatcherFactory('\\Finnern\\Module\\RemoteMarkdown'));
        $container->registerServiceProvider(new HelperFactory('\\Finnern\\Module\\RemoteMarkdown\\Site\\Helper'));
        $container->registerServiceProvider(new Module());
    }
};
