<?php
declare(strict_types=1);
namespace Nebule\Library;

/**
 * Class Application for app3
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class App3 extends App0 {
    public const string APPLICATION_NAME = 'doctec';
    public const string APPLICATION_SURNAME = 'nebule/doctec';
    public const string APPLICATION_AUTHOR = 'Projet nebule';
    public const string APPLICATION_VERSION = '020261218';
    public const string APPLICATION_LICENCE = 'GNU GPL v3 2024-2026';
    public const string APPLICATION_WEBSITE = 'www.nebule.org';
    // RID unique : marqueur famille 111111 + index + sha256('nebule/objet/application/app3')
    public const string APPLICATION_NODE = '11111103615312a49d964ef18d41dd748bdb18833fabee04076b5844b4e0a432d511dedb.none.288';
    public const string APPLICATION_CODING = 'application/x-httpd-php';

    public function display(): void
    {
        \Nebule\Library\Metrology::log_reopen('app3');
        $this->_metrologyInstance->addLog('Loading', Metrology::LOG_LEVEL_NORMAL, __METHOD__, 'a4e4acfe');

        echo 'CHK';
        ob_end_clean();

        $this->_htmlHeader('app 3 - ' . self::APPLICATION_NAME);
        $this->_htmlTop();

        $instance = new \Nebule\Library\Documentation($this->_nebuleInstance);

        echo '<div id="layout_documentation">' . "\n";
        echo ' <div id="title_documentation"><p>Documentation technique de ' . $this->_nebuleInstance->__toString()
            . '<br />' . "\n";
        echo 'Version ' . $this->_configurationInstance->getOptionAsString('defaultLinksVersion')
            . ' - ' . nebule::NEBULE_VERSION
            . ' - ' . $this->_configurationInstance->getOptionAsString('codeBranch')
            . '<br />' . "\n";
        echo '(c) ' . nebule::NEBULE_LICENCE . ' ' . nebule::NEBULE_AUTHOR
            . ' - <a href="' . 'http' . '://' . nebule::NEBULE_WEBSITE . '">' . nebule::NEBULE_WEBSITE . "</a></p></div>\n";
        echo ' <div id="content_documentation">' . "\n";
        $instance->display_content();
        echo " </div>\n";
        echo "</div>\n";

        $this->_htmlBottom();
    }
}
