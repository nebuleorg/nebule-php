<?php
declare(strict_types=1);
namespace Nebule\Library;

/**
 * Class Application for app2
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class App2 extends App0 {
    public const string APPLICATION_NAME = 'autent';
    public const string APPLICATION_SURNAME = 'nebule/autent';
    public const string APPLICATION_AUTHOR = 'Projet nebule';
    public const string APPLICATION_VERSION = '020261218';
    public const string APPLICATION_LICENCE = 'GNU GPL v3 2024-2026';
    public const string APPLICATION_WEBSITE = 'www.nebule.org';
    // RID unique : marqueur famille 111111 + index + sha256('nebule/objet/application/app2')
    public const string APPLICATION_NODE = '1111110205f7229d92848a051bd50662728a21ff937da50e28455339aab31880e1e9c36f.none.288';
    public const string APPLICATION_CODING = 'application/x-httpd-php';

    public function display(): void
    {
        global $nebuleServerEntity;

        \Nebule\Library\Metrology::log_reopen('app2');
        $this->_metrologyInstance->addLog('Loading', Metrology::LOG_LEVEL_NORMAL, __METHOD__, 'cb4450a2');

        if (filter_has_var(INPUT_GET, References::COMMAND_APPLICATION_BACK)) {
            $argBack = $this->getFilterInput(References::COMMAND_APPLICATION_BACK, FILTER_FLAG_ENCODE_LOW);
            $this->_metrologyInstance->addLog('input ' . References::COMMAND_APPLICATION_BACK . ' ask come back to application nid=' . $argBack, Metrology::LOG_LEVEL_NORMAL, __METHOD__, 'a8a5401d');
        } else {
            $argBack = '1';
        }
        if (filter_has_var(INPUT_GET, References::COMMAND_SWITCH_GHOST)) {
            $argEnt = $this->getFilterInput(References::COMMAND_SWITCH_GHOST, FILTER_FLAG_ENCODE_LOW);
            $this->_metrologyInstance->addLog('input ' . References::COMMAND_SWITCH_GHOST . ' ask use entity eid=' . $argEnt, Metrology::LOG_LEVEL_NORMAL, __METHOD__, '425694ce');
        } else
            $argEnt = $nebuleServerEntity;
        $argLogout = (filter_has_var(INPUT_GET, Displays::COMMAND_DISPLAY_VIEW) && $this->getFilterInput(Displays::COMMAND_DISPLAY_VIEW, FILTER_FLAG_ENCODE_LOW) === References::COMMAND_AUTH_ENTITY_LOGOUT);
        $args = '?' . References::COMMAND_SWITCH_APPLICATION . '=' . References::DEFAULT_REDIRECT_AUTH_APP;
        $args .= '&' . References::COMMAND_APPLICATION_BACK . '=' . $argBack;
        $args .= '&' . References::COMMAND_SWITCH_GHOST . '=' . $argEnt;
        $args .= '&' . Displays::COMMAND_DISPLAY_MODE . '=' . References::COMMAND_AUTH_ENTITY_MOD . '&' . Displays::COMMAND_DISPLAY_VIEW . '=';
        if ($argLogout) {
            $args .= References::COMMAND_AUTH_ENTITY_LOGOUT;
        } else {
            $args .= References::COMMAND_AUTH_ENTITY_LOGIN;
        }

        echo 'CHK';
        ob_end_clean();

        $this->_htmlHeader('app 2', true, 0, $args);
        $this->_htmlTop();

        echo '<div class="layout-main">' . "\n";
        echo ' <div class="layout-content">' . "\n";
        echo '  Redirecting to <a href="' . $args . '">authentication application</a>...' . "\n";
        echo " </div>\n";
        echo "</div>\n";

        $this->_htmlBottom();
    }
}
