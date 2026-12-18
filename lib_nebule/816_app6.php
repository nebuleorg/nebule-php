<?php
declare(strict_types=1);
namespace Nebule\Library;

/**
 * Class Application for app6
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class App6 extends App0 {
    public const string APPLICATION_NAME = 'defolt';
    public const string APPLICATION_SURNAME = 'nebule/defolt';
    public const string APPLICATION_AUTHOR = 'Projet nebule';
    public const string APPLICATION_VERSION = '020261218';
    public const string APPLICATION_LICENCE = 'GNU GPL v3 2024-2026';
    public const string APPLICATION_WEBSITE = 'www.nebule.org';
    // RID unique : marqueur famille 111111 + index + sha256('nebule/objet/application/app6')
    public const string APPLICATION_NODE = '111111063b78ac7577872b6b885896e9832327a931664291e7a814f67253561b38a5ef25.none.288';
    public const string APPLICATION_CODING = 'application/x-httpd-php';

    public function display(): void
    {
        \Nebule\Library\Metrology::log_reopen('app6');
        $this->_metrologyInstance->addLog('Loading', Metrology::LOG_LEVEL_NORMAL, __METHOD__, 'f096bcb8');

        echo 'CHK';
        ob_end_clean();

        $this->_htmlHeader('app 6');
        $this->_htmlTop();

        echo '<div class="layout-main">' . "\n";
        echo ' <div class="layout-content">' . "\n";
        echo '  <img alt="nebule" id="logo" src="' . References::NEBULE_LOGO_LIGHT . '"/>' . "\n";
        echo " </div>\n";
        echo "</div>\n";

        $this->_htmlBottom();
    }
}
