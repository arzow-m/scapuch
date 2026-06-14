<?php

namespace APP\plugins\generic\reactJournalHome;

use PKP\plugins\GenericPlugin;
use PKP\plugins\Hook;

/**
 * Mounts the React journal homepage without modifying OJS core templates.
 * When enabled, replaces the Smarty template for the journal index page.
 */
class ReactJournalHomePlugin extends GenericPlugin
{
    public function register($category, $path, $mainContextId = null)
    {
        $ok = parent::register($category, $path, $mainContextId);
        if (!$ok) {
            return false;
        }
        if ($this->getEnabled()) {
            Hook::add('TemplateResource::getFilename', [$this, 'overrideJournalIndex']);
        }
        return true;
    }

    public function overrideJournalIndex(string $hookName, array $args): bool
    {
        $filePath = &$args[0];
        $template = $args[1] ?? '';
        if ($template !== 'frontend/pages/indexJournal.tpl') {
            return false;
        }
        $override = $this->getPluginPath() . '/templates/frontend/pages/indexJournal.tpl';
        if (is_file($override)) {
            $filePath = $override;
        }
        return false;
    }

    public function getDisplayName()
    {
        return __('plugins.generic.reactJournalHome.displayName');
    }

    public function getDescription()
    {
        return __('plugins.generic.reactJournalHome.description');
    }
}
