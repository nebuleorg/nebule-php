<?php
declare(strict_types=1);
namespace Nebule\Application\Option;
use Nebule\Library\nebule;
use Nebule\Library\References;
use Nebule\Library\Metrology;
use Nebule\Library\ApplicationInterface;
use Nebule\Library\Applications;
use Nebule\Library\DisplayInterface;
use Nebule\Library\Displays;
use Nebule\Library\ActionsInterface;
use Nebule\Library\Actions;
use Nebule\Library\ModuleTranslateInterface;
use Nebule\Library\Translates;
use Nebule\Library\ModuleInterface;
use Nebule\Library\Module;
use Nebule\Library\ModelModuleHelp;
use Nebule\Library\ModuleTranslates;

/*
|------------------------------------------------------------------------------------------------------------------------------------------------------
| /// WARNING /// WARNING /// WARNING /// WARNING /// WARNING /// WARNING /// WARNING /// WARNING /// WARNING /// WARNING /// WARNING /// WARNING ///
|------------------------------------------------------------------------------------------------------------------------------------------------------
|
|  [DE] Jede Änderung dieses Codes führt zu einer Änderung seines Fingerabdrucks und führt daher automatisch zu seiner Ungültigkeit!
|  [EN] Any modification of this code will result in a modification of its hash digest and will therefore automatically result in its invalidation!
|  [ES] Cualquier cambio en el código causarán un cambio en su presencia y por lo tanto lugar automáticamente a su anulación!
|  [FR] Toute modification de ce code entraînera une modification de son empreinte et entraînera donc automatiquement son invalidation !
|  [IT] Ogni modifica di questo codice comporterà una modifica della sua impronta e quindi ne causerà automaticamente l'invalidazione!
|  [PL] Każda modyfikacja tego kodu spowoduje zmianę jego odcisku i automatycznie doprowadzi do jego unieważnienia!
|  [UA] Будь-яка модифікація цього коду призведе до зміни його відбитку пальця і, відповідно, автоматично призведе до його анулювання!
|
|------------------------------------------------------------------------------------------------------------------------------------------------------
*/



/*
 * This program is free software: you can redistribute it and/or modify it under the terms of the GNU General Public
 *   License as published by the Free Software Foundation, either version 3 of the License or (at your option) any
 *   later version.
 *
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied
 *   warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more
 *   details.
 *
 * You should have received a copy of the GNU General Public License along with this program.
 *   See at the end of the file. If not, see https://www.gnu.org/licenses/.
 */



/**
 * Class Application for option
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class Application extends Applications
{
    public const string APPLICATION_NAME = 'option';
    public const string APPLICATION_SURNAME = 'nebule/option';
    public const string APPLICATION_AUTHOR = 'Projet nebule';
    public const string APPLICATION_VERSION = '020261221';
    public const string APPLICATION_LICENCE = 'GNU GPL v3 2016-2026';
    public const string APPLICATION_WEBSITE = 'www.nebule.org';
    public const string APPLICATION_NODE = '555555712c23ff20740c50e6f15e275f695fe95728142c3f8ba2afa3b5a89b3cd0879211.none.288';
    public const string APPLICATION_CODING = 'application/x-httpd-php';
    public const bool USE_MODULES = true;
    public const bool USE_MODULES_TRANSLATE = true;
    public const bool USE_MODULES_EXTERNAL = false;
    public const array LIST_MODULES_INTERNAL = array('ModuleOption');
    public const array LIST_MODULES_EXTERNAL = array();
}



/**
 * Classe Display
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class Display extends Displays
{
    public const string DEFAULT_DISPLAY_MODE = 'option';
    public const string DEFAULT_DISPLAY_VIEW = 'view';

    protected function _findCurrentDisplayMode(): void
    {
        // Do not suppress mode on session for application.
        $this->_currentDisplayMode = self::DEFAULT_DISPLAY_MODE;
    }

    /**
     * Display full page.
     */
    public function _displayFull(): void
    {
        ?>

        <!DOCTYPE html>
        <html lang="">
        <head>
            <meta http-equiv="content-type" content="text/html; charset=utf-8"/>
            <title><?php echo Application::APPLICATION_NAME; ?></title>
            <link rel="icon" type="image/png" href="favicon.png"/>
            <meta name="keywords" content="<?php echo Application::APPLICATION_SURNAME; ?>"/>
            <meta name="description" content="<?php echo Application::APPLICATION_NAME; ?>"/>
            <meta name="author" content="<?php echo Application::APPLICATION_AUTHOR . ' - ' . Application::APPLICATION_WEBSITE; ?>"/>
            <meta name="licence" content="<?php echo Application::APPLICATION_LICENCE; ?>"/>
            <?php
            echo '<style>';
            $this->commonCSS();
            $this->displayCSS();
            echo '</style>';
            $this->_displayScripts();
            ?>
        </head>
        <body>
        <?php
        $this->_displayHeader();
        $this->_displayFooter();
        ?>
        <div class="layout-main">
            <div class="layout-content">
                <?php
                $this->_metrologyInstance->addLog('Display content', Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'e2f7a4c1');
                $this->_displayModuleContent();
                ?>

            </div>
        </div>
        </body>
        </html>
        <?php
    }

    public function displayCSS(): void
    {
        ?>

        /*
        * CSS from <?= basename(str_replace('\\', '/', __CLASS__)) ?>::<?= __FUNCTION__ ?>() on application.
        *
        * (c) <?= Application::APPLICATION_LICENCE ?> <?= Application::APPLICATION_AUTHOR ?> - <?php echo Application::APPLICATION_WEBSITE . "\n"; ?>
        *
        * This program is free software: you can redistribute it and/or modify it under the terms of the GNU General Public
        *   License as published by the Free Software Foundation, either version 3 of the License or (at your option) any
        *   later version.
        *
        * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied
        *   warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more
        *   details.
        *
        * You should have received a copy of the GNU General Public License along with this program.
        *   See at the end of the code file. If not, see https://www.gnu.org/licenses/.
        */
        .layout-content {
            max-width: 86%;
        }

        .layout-content > div {
            min-width: 400px;
            margin-bottom: 20px;
            text-align: left;
            color: #ababab;
            white-space: normal;
        }

        .header-left img {
            margin: 2px;
        }

        h1 {
            font-family: monospace;
            font-size: 1.4em;
            font-weight: normal;
            color: #ababab;
        }

        h2 {
            font-family: monospace;
            font-size: 1.4em;
            color: #ababab;
            font-weight: normal;
            clear: both;
            margin-top: 24px;
            margin-bottom: 8px;
            margin-left: 32px;
        }

        .result img {
            height: 16px;
            width: 16px;
        }

        /* Le bloc d'entête */
        .layout-header {
        position: fixed;
        top: 0;
        width: 100%;
        text-align: center;
        }

        .layout-header {
        height: 68px;
        background: #ababab;
        border-bottom-style: solid;
        border-bottom-color: #c8c8c8;
        border-bottom-width: 1px;
        }

        .header-left {
        height: 64px;
        width: 64px;
        margin: 2px;
        float: left;
        }

        .header-left img {
        height: 64px;
        width: 64px;
        }

        /* Le bloc de bas de page */
        .layout-footer {
        position: fixed;
        bottom: 0;
        width: 100%;
        text-align: center;
        }

        .layout-footer {
        height: 68px;
        background: #ababab;
        border-top-style: solid;
        border-top-color: #c8c8c8;
        border-top-width: 1px;
        }

        .footer-center p {
        margin: 3px;
        overflow: hidden;
        white-space: nowrap;
        color: #454545;
        text-align: center;
        }

        .footer-center a:link, .footer-center a:visited {
        font-weight: normal;
        text-decoration: none;
        color: #454545;
        }

        .footer-center a:hover, .footer-center a:active {
        font-weight: normal;
        text-decoration: underline;
        color: #ffffff;
        }

        <?php

        foreach ($this->_applicationInstance->getModulesListInstances() as $module) {
            if ($module::MODULE_COMMAND_NAME == $this->_currentDisplayMode) {
                $module->getCSS();
            }
        }
    }

    protected function _displayHeader(): void
    {
        ?>

        <div class="layout-header">
            <div class="header-left">
                <a href="/?<?php echo Displays::DEFAULT_BOOTSTRAP_LINK; ?>">
                    <img title="App switch" alt="[]" src="<?php echo Displays::DEFAULT_APPLICATION_LOGO; ?>"/>
                </a>
            </div>
            <div class="header-right">
                &nbsp;
            </div>
            <div class="header-center">
                <p>
                    <?php
                    $name = $this->_entitiesInstance->getServerEntityInstance()->getFullName();
                    if ($name != $this->_entitiesInstance->getServerEntityEID()) {
                        echo $name;
                    } else {
                        echo '/';
                    }
                    echo '<br />' . $this->_entitiesInstance->getServerEntityEID();
                    ?>
                </p>
            </div>
        </div>
        <?php
    }

    protected function _displayMenuApplications(): void {}

    protected function _displayInternalMenuApplications(): void {}

    protected function _displayModuleContent(): void
    {
        $module = $this->_applicationInstance->getModule('ModuleOption');

        if ($module != null) {
            $module->displayModule();
            $this->_displayInlineContentID();
        } else {
            $this->_metrologyInstance->addLog('Error loading ModuleOption', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'b8d3e6a2');
            $this->_displayInstance->displayMessageError('::ERROR');
        }
    }

    // Affiche la fin de page.
    protected function _displayFooter(): void
    {
        $linkApplicationWebsite = Application::APPLICATION_WEBSITE;
        if (strpos(Application::APPLICATION_WEBSITE, '://') === false) {
            $linkApplicationWebsite = 'http' . '://' . Application::APPLICATION_WEBSITE;
        }

        ?>

        <div class="layout-footer">
            <div class="footer-center">
                <p>
                    <?php echo Application::APPLICATION_NAME; ?><br/>
                    <?php echo Application::APPLICATION_VERSION . ' ' . $this->_configurationInstance->getOptionAsString('codeBranch'); ?><br/>
                    (c) <?php echo Application::APPLICATION_LICENCE . ' ' . Application::APPLICATION_AUTHOR; ?> - <a
                            href="<?php echo $linkApplicationWebsite; ?>" target="_blank"
                            style="text-decoration:none;"><?php echo Application::APPLICATION_WEBSITE; ?></a>
                </p>
            </div>
        </div>
        <?php
    }
}



/**
 * Actions spécifiques à l'application.
 * Aucune action locale : le traitement des actions de configuration (changement
 * de la valeur d'une option) est porté par le module ModuleOption, et les
 * autres actions sont héritées de la classe Actions et de ses sous-classes de
 * la librairie (fichiers 75x).
 */
class Action extends Actions {}



/**
 * Classe Traduction
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class Translate extends Translates {}
