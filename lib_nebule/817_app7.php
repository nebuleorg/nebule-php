<?php
declare(strict_types=1);
namespace Nebule\Library;

/**
 * Class Application for app7
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class App7 extends App0 {
    public const APPLICATION_NAME = 'defolt';
    public const APPLICATION_SURNAME = 'nebule/defolt';
    public const APPLICATION_AUTHOR = 'Projet nebule';
    public const APPLICATION_VERSION = '020261201';
    public const APPLICATION_LICENCE = 'GNU GPL v3 2024-2026';
    public const APPLICATION_WEBSITE = 'www.nebule.org';
    public const APPLICATION_NODE = '88848d09edc416e443ce1491753c75d75d7d8790c1253becf9a2191ac369f4ea.sha2.256';
    public const APPLICATION_CODING = 'application/x-httpd-php';

    public function display(): void
    {
        \Nebule\Library\Metrology::log_reopen('app7');
        $this->_metrologyInstance->addLog('Loading', Metrology::LOG_LEVEL_NORMAL, __METHOD__, '30344086');

        echo 'CHK';
        ob_end_clean();

        $this->_htmlHeader('app 7');
        $this->_htmlTop();

        echo '<div class="layout-main">' . "\n";
        echo ' <div class="layout-content">' . "\n";
        echo '  <img alt="nebule" id="logo" src="' . References::NEBULE_LOGO_LIGHT . '"/>' . "\n";
        echo " </div>\n";
        echo "</div>\n";

        $this->_htmlBottom();
    }
}
