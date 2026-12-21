<?php

/**
 * @package        remoteMarkdown
 * @subpackage     mod_remotemarkdown
 * @author         Thomas Finnern <InsideTheMachine.de>
 * @copyright  (c) 2026-2026 Thomas Finnern
 * @license        GNU General Public License version 2 or later; see LICENSE
 * @since          0.1.0
 */

namespace Finnern\Module\RemoteMarkdown\Site\Dispatcher;

use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Helper\HelperFactoryAwareInterface;
use Joomla\CMS\Helper\HelperFactoryAwareTrait;
use Joomla\CMS\Uri\Uri;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Dispatcher for mod_remotemarkdown: prepares the data for the layout.
 *
 * @since  0.1.0
 */
class Dispatcher extends AbstractModuleDispatcher implements HelperFactoryAwareInterface
{
    use HelperFactoryAwareTrait;

    /**
     * Returns the layout data, extended by the markdown URL and the rendered HTML.
     *
     * @return  array<string, mixed>
     */
    protected function getLayoutData(): array
    {
        $data = parent::getLayoutData();

        $markdownUrl = trim((string) $data['params']->get('markdown_url', ''));

        $data['markdownUrl'] = $markdownUrl;
        $data['html']        = $this->getHelperFactory()
            ->getHelper('RemoteMarkdownHelper')
            ->getHtml(
                $markdownUrl,
                $data['params'],
                Uri::getInstance()->getHost(),
                (bool) $this->getApplication()->get('debug')
            );

        return $data;
    }
}
