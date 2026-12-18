<?php
declare(strict_types=1);
namespace Nebule\Application\Upload;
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
 * Class Application for upload
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class Application extends Applications
{
    public const string APPLICATION_NAME = 'upload';
    public const string APPLICATION_SURNAME = 'nebule/upload';
    public const string APPLICATION_AUTHOR = 'Projet nebule';
    public const string APPLICATION_VERSION = '020261129';
    public const string APPLICATION_LICENCE = 'GNU GPL 2016-2026';
    public const string APPLICATION_WEBSITE = 'www.nebule.org';
    public const string APPLICATION_NODE = '6666661d0923f08d50de4d70be7dc3014e73de3325b6c7b16efd1a6f5a12f5957b68336d.none.288';
    public const string APPLICATION_CODING = 'application/x-httpd-php';
    public const bool USE_MODULES = true;
    public const bool USE_MODULES_TRANSLATE = true;
    public const bool USE_MODULES_EXTERNAL = false;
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
    /**
     * Display full page.
     */
    public function _displayFull(): void
    {
        $linkApplicationWebsite = Application::APPLICATION_WEBSITE;
        if (!str_contains(Application::APPLICATION_WEBSITE, '://')) {
            $linkApplicationWebsite = 'http' . '://' . Application::APPLICATION_WEBSITE;
        }
        ?>
        <!DOCTYPE html>
        <html lang="">
        <style>
            <meta http-equiv="content-type" content="text/html; charset=utf-8"/>
            <title><?php echo Application::APPLICATION_NAME; ?></title>
            <link rel="icon" type="image/png" href="favicon.png"/>
            <meta name="keywords" content="<?php echo Application::APPLICATION_SURNAME; ?>"/>
            <meta name="description" content="<?php echo Application::APPLICATION_NAME; ?>"/>
            <meta name="author" content="<?php echo Application::APPLICATION_AUTHOR . ' - ' . Application::APPLICATION_WEBSITE; ?>"/>
            <meta name="licence" content="<?php echo Application::APPLICATION_LICENCE; ?>"/>
            <style>
            <?php
            $this->_metrologyInstance->addLog('Display css', Metrology::LOG_LEVEL_DEBUG, __METHOD__, '7fcf1976');
            $this->commonCSS();
            $this->displayCSS();
            ?>

            </style>
            <?php
            $this->_metrologyInstance->addLog('Display vbs', Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'ecbd188e');
            $this->_displayScripts();
            ?>

        </head>
        <body>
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
        <div class="layout-main">
            <div class="layout-content">
                <?php
                $this->displaySecurityAlert('medium');

                // Vérifie que la création et le chargement de liens soit autorisé.
                if ($this->_configurationInstance->getOptionAsBoolean('permitWrite')
                    && $this->_configurationInstance->getOptionAsBoolean('permitWriteLink')
                    && $this->_configurationInstance->getOptionAsBoolean('permitUploadLink')
                    && ($this->_configurationInstance->getOptionAsBoolean('permitPublicUploadLink')
                        || $this->_configurationInstance->getOptionAsBoolean('permitPublicUploadCodeAuthoritiesLink')
                        || $this->_unlocked
                    )
                ) {
                    if (!$this->_unlocked) {
                        $instanceMessage = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
                        $instanceMessage->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_WARN);
                        $instanceMessage->setDisplayAlone(true);
                        $instanceMessage->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
                        if ($this->_configurationInstance->getOptionAsBoolean('permitPublicUploadLink')) {
                            $instanceMessage->setMessage('::info_OnlySignedLinks');
                        } else {
                            $instanceMessage->setMessage('::info_OnlyLinksFromCodeMaster');
                        }
                        $instanceMessage->display();
                    }
                    ?>

                    <div>
                        <h1>One link upload</h1>
                        <div>
                            <form enctype="multipart/form-data" method="post"
                                  action="<?php echo '?' . References::COMMAND_TOKEN . '=' . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenValue(); ?>">
                                <label>
                                    <input type="text" class="newlink"
                                           name="<?php echo \Nebule\Library\ActionsLinks::UPLOAD_SIGNED; ?>"
                                           value=""/>
                                </label><br/>
                                <input type="submit"
                                       value="Upload"/>
                            </form>
                        </div>
                    </div>
                    <div>
                        <h1>Link's file upload</h1>
                        <div>
                            <form enctype="multipart/form-data" method="post"
                                  action="<?php echo '?' . References::COMMAND_TOKEN . '=' . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenValue(); ?>">
                                <input type="hidden"
                                       name="MAX_FILE_SIZE"
                                       value="<?php echo $this->_configurationInstance->getOptionUntyped('ioReadMaxData'); ?>"/>
                                <input type="file"
                                       name="<?php echo \Nebule\Library\ActionsLinks::UPLOAD_FILE_LINKS; ?>"/><br/>
                                <input type="submit"
                                       value="Upload"/>
                            </form>
                        </div>
                    </div>
                    <div>
                        <h1>Upload result</h1>
                        <div class="result">
                            <?php
                            //$this->_actionInstance->genericActions();
                            //$this->_actionInstance->specialActions();

                            ?>

                        </div>
                    </div>
                    <?php
                } else {
                    $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);

                    foreach (array('permitWrite', 'permitWriteLink', 'permitUploadLink', 'permitPublicUploadLink', 'permitPublicUploadCodeAuthoritiesLink') as $option) {
                        $variable = "instanceMessage$option";
                        $$variable = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
                        if ($this->_configurationInstance->getOptionAsBoolean($option)) {
                            $$variable->setMessage("$option<br />true");
                            $$variable->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_OK);
                        } else {
                            $$variable->setMessage("$option<br />false");
                            $$variable->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_ERROR);
                            if ($option == 'permitPublicUploadLink' || $option == 'permitPublicUploadCodeAuthoritiesLink') {
                                $$variable->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_WARN);
                            }
                        }
                        $$variable->setIconText('Option');
                        $instanceList->addItem($$variable);
                    }

                    $instanceMessageUnlock = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
                        if ($this->_unlocked) {
                            $instanceMessageUnlock->setMessage('Entity unlocked');
                            $instanceMessageUnlock->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_OK);
                        } else {
                            $instanceMessageUnlock->setMessage('Entity locked');
                            $instanceMessageUnlock->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_ERROR);
                        }
                    $instanceList->addItem($instanceMessageUnlock);

                    $instanceMessageError = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
                    $instanceMessageError->setMessage('::err_NotPermit');
                    $instanceMessageError->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_ERROR);
                    $instanceMessageError->setIconText('Final result of conditions');
                    $instanceList->addItem($instanceMessageError);

                    $instanceList->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
                    $instanceList->display();
                }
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

.newlink {
    width: 100%;
}

.result img {
    height: 16px;
    width: 16px;
}

        <?php
    }

    protected function _displayScripts(): void {}
}


/**
 * Classe Action
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
/**
 * Actions spécifiques à l'application.
 * Le code d'action local historique est désactivé (commenté) ; le traitement
 * des actions est assuré par la classe Actions et ses sous-classes de la
 * librairie (fichiers 75x).
 */
class Action extends Actions
{
    // TODO move actions if needed.
    //const ACTION_APPLY_DELAY = 5;

    /*public function genericActions(): void
    {
        $this->_metrologyInstance->addLog('Generic actions', Metrology::LOG_LEVEL_DEBUG, __METHOD__, '00000000');

        // Rien.

        $this->_metrologyInstance->addLog('Generic actions end', Metrology::LOG_LEVEL_DEBUG, __METHOD__, '00000000');
    }*/

    /*public function specialActions(): void
    {
        $this->_metrologyInstance->addLog('Special actions', Metrology::LOG_LEVEL_DEBUG, __METHOD__, '00000000');

        // Vérifie que l'action de chargement de lien soit permise.
        if ($this->_configurationInstance->getOptionAsBoolean('permitWrite')
            && $this->_configurationInstance->getOptionAsBoolean('permitWriteLink')
            && $this->_configurationInstance->getOptionAsBoolean('permitUploadLink')
            && ($this->_configurationInstance->getOptionAsBoolean('permitPublicUploadCodeAuthoritiesLink')
                || $this->_configurationInstance->getOptionAsBoolean('permitPublicUploadLink')
                || $this->_entitiesInstance->getConnectedEntityIsUnlocked()
            )
        ) {
            // Extrait les actions.
            $this->_extractActionUploadLink();
            $this->_extractActionUploadFileLinks();

            $this->_metrologyInstance->addLog('Router Special actions', Metrology::LOG_LEVEL_DEBUG, __METHOD__, '00000000');

            // Liens pré-signés.
            if ($this->_actionUploadLinkInstance != ''
                && is_a($this->_actionUploadLinkInstance, 'Link')
            ) {
                sleep(self::ACTION_APPLY_DELAY);
                $this->_actionUploadLink_DISABLED($this->_actionUploadLinkInstance);
            }

            // Fichier de liens pré-signés.
            if ($this->_actionUploadFileLinks) {
                sleep(self::ACTION_APPLY_DELAY);
                $this->_actionUploadFileLinks();
            }
        }

        $this->_metrologyInstance->addLog('Special actions end', Metrology::LOG_LEVEL_DEBUG, __METHOD__, '00000000');
    }*/
}


/**
 * Classe Traduction
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class Translate extends Translates
{
    public CONST array TRANSLATE_TABLE = [
        'fr-fr' => [
            '::INFO' => 'Information',
            '::OK' => 'OK',
            '::INFORMATION' => 'Message',
            '::WARN' => 'ATTENTION !',
            '::ERROR' => 'ERREUR !',
            '::RESCUE' => 'Mode de sauvetage !',
            '::warn_ServNotPermitWrite' => "Ce serveur n'autorise pas les modifications !",
            '::warn_flushSessionAndCache' => "Toutes les données de connexion ont été effacées !",
            '::info_OnlySignedLinks' => 'Uniquement des liens signés !',
            '::info_OnlyLinksFromCodeMaster' => 'Uniquement les liens signés du maître du code !',
            '::err_NotPermit' => 'Non autorisé !',
            '::act_chk_errCryptHash' => "La fonction de prise d'empreinte cryptographique ne fonctionne pas correctement !",
            '::act_chk_warnCryptHashkey' => "La taille de l'empreinte cryptographique est trop petite !",
            '::act_chk_errCryptHashkey' => "La taille de l'empreinte cryptographique est invalide !",
            '::act_chk_errCryptSym' => "La fonction de chiffrement cryptographique symétrique ne fonctionne pas correctement !",
            '::act_chk_warnCryptSymkey' => "La taille de clé de chiffrement cryptographique symétrique est trop petite !",
            '::act_chk_errCryptSymkey' => "La taille de clé de chiffrement cryptographique symétrique est invalide !",
            '::act_chk_errCryptAsym' => "La fonction de chiffrement cryptographique asymétrique ne fonctionne pas correctement !",
            '::act_chk_warnCryptAsymkey' => "La taille de clé de chiffrement cryptographique asymétrique est trop petite !",
            '::act_chk_errCryptAsymkey' => "La taille de clé de chiffrement cryptographique asymétrique est invalide !",
            '::act_chk_errBootstrap' => "L'empreinte cryptographique du bootstrap est invalide !",
            '::act_chk_warnSigns' => 'La vérification des signatures de liens est désactivée !',
            '::act_chk_errSigns' => 'La vérification des signatures de liens ne fonctionne pas !',
        ],
        'en-en' => [
            '::INFO' => 'Information',
            '::OK' => 'OK',
            '::INFORMATION' => 'Message',
            '::WARN' => 'WARNING!',
            '::ERROR' => 'ERROR!',
            '::RESCUE' => 'Rescue mode!',
            '::warn_ServNotPermitWrite' => 'This server do not permit modifications!',
            '::warn_flushSessionAndCache' => 'All datas of this connexion have been flushed!',
            '::info_OnlySignedLinks' => 'Only signed links!',
            '::info_OnlyLinksFromCodeMaster' => 'Only links signed by the code master!',
            '::err_NotPermit' => 'Not authorized!',
            '::act_chk_errCryptHash' => "La fonction de prise d'empreinte cryptographique ne fonctionne pas correctement !",
            '::act_chk_warnCryptHashkey' => "La taille de l'empreinte cryptographique est trop petite !",
            '::act_chk_errCryptHashkey' => "La taille de l'empreinte cryptographique est invalide !",
            '::act_chk_errCryptSym' => "La fonction de chiffrement cryptographique symétrique ne fonctionne pas correctement !",
            '::act_chk_warnCryptSymkey' => "La taille de clé de chiffrement cryptographique symétrique est trop petite !",
            '::act_chk_errCryptSymkey' => "La taille de clé de chiffrement cryptographique symétrique est invalide !",
            '::act_chk_errCryptAsym' => "La fonction de chiffrement cryptographique asymétrique ne fonctionne pas correctement !",
            '::act_chk_warnCryptAsymkey' => "La taille de clé de chiffrement cryptographique asymétrique est trop petite !",
            '::act_chk_errCryptAsymkey' => "La taille de clé de chiffrement cryptographique asymétrique est invalide !",
            '::act_chk_errBootstrap' => "L'empreinte cryptographique du bootstrap est invalide !",
            '::act_chk_warnSigns' => 'La vérification des signatures de liens est désactivée !',
            '::act_chk_errSigns' => 'La vérification des signatures de liens ne fonctionne pas !',
        ],
        'es-co' => [
            '::INFO' => 'Information',
            '::OK' => 'OK',
            '::INFORMATION' => 'Mensaje',
            '::WARN' => '¡ADVERTENCIA!',
            '::ERROR' => '¡ERROR!',
            '::RESCUE' => '¡Modo de rescate!',
            '::warn_ServNotPermitWrite' => 'This server do not permit modifications!',
            '::warn_flushSessionAndCache' => 'All datas of this connexion have been flushed!',
            '::info_OnlySignedLinks' => 'Only signed links!',
            '::info_OnlyLinksFromCodeMaster' => 'Only links signed by the code master!',
            '::err_NotPermit' => 'Not authorized!',
            '::act_chk_errCryptHash' => "La fonction de prise d'empreinte cryptographique ne fonctionne pas correctement !",
            '::act_chk_warnCryptHashkey' => "La taille de l'empreinte cryptographique est trop petite !",
            '::act_chk_errCryptHashkey' => "La taille de l'empreinte cryptographique est invalide !",
            '::act_chk_errCryptSym' => "La fonction de chiffrement cryptographique symétrique ne fonctionne pas correctement !",
            '::act_chk_warnCryptSymkey' => "La taille de clé de chiffrement cryptographique symétrique est trop petite !",
            '::act_chk_errCryptSymkey' => "La taille de clé de chiffrement cryptographique symétrique est invalide !",
            '::act_chk_errCryptAsym' => "La fonction de chiffrement cryptographique asymétrique ne fonctionne pas correctement !",
            '::act_chk_warnCryptAsymkey' => "La taille de clé de chiffrement cryptographique asymétrique est trop petite !",
            '::act_chk_errCryptAsymkey' => "La taille de clé de chiffrement cryptographique asymétrique est invalide !",
            '::act_chk_errBootstrap' => "L'empreinte cryptographique du bootstrap est invalide !",
            '::act_chk_warnSigns' => 'La vérification des signatures de liens est désactivée !',
            '::act_chk_errSigns' => 'La vérification des signatures de liens ne fonctionne pas !',
        ],
    ];
}
