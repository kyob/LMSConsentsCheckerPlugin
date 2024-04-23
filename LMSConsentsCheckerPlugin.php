<?php

/**
 * LMSConsentsCheckerPlugin
 * 
 * @author Łukasz Kopiszka <lukasz@alfa-system.pl>
 */
class LMSConsentsCheckerPlugin extends LMSPlugin
{
    const PLUGIN_NAME = 'LMSConsentsChecker plugin';
    const PLUGIN_DESCRIPTION = 'Check and ensure that customers have valid consents.';
    const PLUGIN_AUTHOR = 'Łukasz Kopiszka &lt;lukasz@alfa-system.pl&gt;';
    const PLUGIN_DIRECTORY_NAME = 'LMSConsentsCheckerPlugin';

    public function registerHandlers()
    {
        $this->handlers = array(
            'menu_initialized' => array(
                'class' => 'ConsentsCheckerHandler',
                'method' => 'menuConsentsChecker'
            ),
            'smarty_initialized' => array(
                'class' => 'ConsentsCheckerHandler',
                'method' => 'smartyConsentsChecker'
            ),
            'modules_dir_initialized' => array(
                'class' => 'ConsentsCheckerHandler',
                'method' => 'modulesDirConsentsChecker'
            ),
            'access_table_initialized' => array(
                'class' => 'ConsentsCheckerHandler',
                'method' => 'accessTableInit'
            ),
        );
    }
}
