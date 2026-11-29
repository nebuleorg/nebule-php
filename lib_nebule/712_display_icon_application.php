<?php
declare(strict_types=1);
namespace Nebule\Library;

/**
 * Classe DisplayIconApplication
 *       ---
 *  Example:
 *   FIXME
 *       ---
 *  Usage:
 *   FIXME
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class DisplayIconApplication extends DisplayItem implements DisplayInterface
{
    private ?Node $_nid = null;
    private string $_name = '';
    private string $_shortName = '';
    private string $_classCSS = '';
    private string $_idCSS = '';
    private string $_styleCSS = '';
    private bool $_displayActions = false;
    private string $_actionsID = '';
    private bool $_displayJS = true;

    protected function _initialisation(): void
    {
        $this->setSocial();
        $this->setEnableJS();
        $this->setActionsID();
    }

    public function getHTML(): string
    {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('get HTML content', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_nid === null) {
            $this->_nebuleInstance->getMetrologyInstance()->addLog('nid null', Metrology::LOG_LEVEL_ERROR, __METHOD__, '0ee97bc0');
            return '';
        }

        $result = '<div class="objectTitleIconsApp"' . $this->_styleCSS;
        if ($this->_classCSS != '') {
            $result .= ' class="' . $this->_classCSS . '"';
        }
        if ($this->_idCSS != '') {
            $result .= ' id="' . $this->_idCSS . '"';
        }
        if ($this->_displayActions && $this->_displayJS) {
            $result .= " onclick=\"display_menu('objectTitleMenu-" . $this->_actionsID . "');\"";
        }
        $result .= '/><div><span class="objectTitleIconsAppShortname">' . $this->_shortName
            . '</span><br /><span class="objectTitleIconsAppTitle">' . $this->_name . '</span></div></div>';

        return $result;
    }

    public function setNID(?Node $nid): void
    {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('set nid ' . gettype($nid), Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($nid === null) {
            $this->_nid = null;
        } elseif ($nid->getID() != '0' && is_a($nid, 'Nebule\Library\Node')) {
            $this->_nebuleInstance->getMetrologyInstance()->addLog('set nid ' . $nid->getID(), Metrology::LOG_LEVEL_DEBUG, __METHOD__, '2cd59e0e');
            $this->_nid = $nid;
            $this->setName();
            $this->setShortName($this->_shortName);
            $this->setStyleCSS();
        }
    }

    public function setName(string $name = ''): void
    {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('set name ' . $name, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($name !== '') {
            $this->_name = trim((string)htmlspecialchars($name));
        } else {
            $this->_name = $this->_nid->getName($this->_social);
        }
    }

    public function setShortName(string $name): void
    {
        if ($name !== '') {
            $this->_shortName = trim((string)htmlspecialchars($name));
        } else {
            $this->_shortName = $this->_nid->getSurname($this->_social);
        }
    }

    public function setClassCSS(string $class = ''): void
    {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('set class CSS ' . $class, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_classCSS = trim((string)htmlspecialchars($class));
    }

    public function setIdCSS(string $id = ''): void
    {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('set id CSS ' . $id, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_idCSS = trim((string)htmlspecialchars($id));
    }

    public function setStyleCSS(string $style = ''): void
    {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('set style CSS ' . $style, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_styleCSS = ' style="background:#'
            . $this->_nid->getPrimaryColor()
            . trim((string)htmlspecialchars($style))
            . ';"';
    }

    public function setEnableActions(bool $enable = true): void // TODO rétrocompatibilité, en double de enableJS, à supprimer.
    {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('set enable actions ' . (string)$enable, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_displayActions = $enable;
    }

    public function setActionsID(string $id = ''): void
    {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('set actions id ' . $id, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($id === '') {
            $this->_actionsID = bin2hex($this->_nebuleInstance->getCryptoInstance()->getRandom(8, Crypto::RANDOM_PSEUDO));
        } else {
            $this->_actionsID = trim((string)htmlspecialchars($id));
        }

        if ($this->_actionsID != '') {
            $this->_displayActions = true;
        }
    }

    public function setEnableJS(bool $enable = true): void
    {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('set enable JS ' . (string)$enable, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_configurationInstance->getOptionAsBoolean('permitJavaScript')) {
            $this->_displayJS = $enable;
        } else {
            $this->_displayJS = false;
        }
    }

    public static function displayCSS(): void
    {
        ?>

/*
* CSS from <?= basename(str_replace('\\', '/', __CLASS__)) ?>::<?= __FUNCTION__ ?>() on nebule library.
*
* (c) <?= \Nebule\Library\nebule::NEBULE_LICENCE ?> <?= \Nebule\Library\nebule::NEBULE_AUTHOR ?> - <?php echo \Nebule\Library\nebule::NEBULE_WEBSITE . "\n"; ?>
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
.objectTitleIconsApp {
    height: 1em;
    width: 1em;
    float: left;
}

.objectTitleIconsApp div {
    overflow: hidden;
    font-size: 12px;
    text-align: left;
    font-weight: normal;
    margin: 3px;
    color: #ffffff;
}

.objectTitleIconsAppShortname {
    font-size: 18px;
}

.objectTitleIconsAppTitle {
    font-size: 11px;
}

        <?php
    }
}
