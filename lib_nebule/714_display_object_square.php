<?php
declare(strict_types=1);
namespace Nebule\Library;

class DisplayObjectSquare extends DisplayObject implements DisplayInterface {
    protected function _initialisation(): void {
        $this->setSocial('');
        $this->_ratioCSS = 'Square'; // Forced here. TODO to remove.
        $this->setEnableJS();
        $this->setActionsID();
        $this->_setFlagState();
    }

    public function getHTML(): string {
        if ($this->_nid === null) {
            return '';
        }

        $result = '';
        $this->_ratioCSS = 'Square'; // Forced here. TODO to remove.

        $htLinkOpen = '';
        $htLinkClose = '';
        if ($this->_displayLink) {
            if ($this->_link != '') {
                $htLinkOpen = '<a href="' . $this->_link . '">';
            } else {
                $htLinkOpen = '<a href="' . $this->_displayInstance->prepareDefaultObjectOrGroupOrEntityHtlink($this->_nid) . '">';
            }
            $htLinkClose = '</a>';
        }

        $divObjectOpen = '<div class="objectSquareContainer objectSquareContainer' . $this->_sizeCSS . '">' . "\n";
        $divObjectClose = '</div>' . "\n";
        $objectContentFlag = '';

        if ($this->_type == References::REFERENCE_OBJECT_JPEG || $this->_type == References::REFERENCE_OBJECT_PNG) {
            if ($this->_ioInstance->checkObjectPresent($this->_nid->getID())) {
                $objectContent = '<img src="/o/' . $this->_nid . '" alt="I" class="objectSquareContent" title="' . $this->_nid->getFullName() . '" />';
            } else {
                $objectContent = '<img src="?o=' . $this->_nid . '" alt="I" class="objectSquareContent" title="' . $this->_nid->getFullName() . '" />';
            }
        } elseif ($this->_type == References::REFERENCE_OBJECT_TEXT) {
            $objectContent = '<div class="objectSquareContent"><p>' . $this->_nid->readAsText() . '</p></div>';
        } else {
            $this->_type = 'application/x-folder';
            $this->_displayName = false;
            $iconInstance = $this->_cacheInstance->newNode(References::REF_IMG['lstobj']);
            $objectContent = '<div class="objectSquareContent"><p>' . $this->_displayInstance->convertUpdateImage($this->_displayInstance->getImageByReference($iconInstance)) . '</p><p>' . $this->_nid->getFullName() . '</p></div>';
        }
        if ($this->_displayName) {
            $objectContent .= '<div class="objectSquareTitle">' . $this->_nid->getFullName() . '</div>';
        }
        if ($this->_displayFlags) {
            $this->_setFlagProtectionFromMark();
            if ($this->_nid->getMarkDanger()) {
                $objectContentFlag .= '<div class="objectMenuContentMsg objectMenuContentMsgError">';
                $objectContentFlag .= $this->_translateInstance->getTranslate('::display:content:errorBan');
                $objectContentFlag .= '</div>' . "\n";
            }
            if ($this->_nid->getMarkWarning()) {
                $objectContentFlag .= '<div class="objectMenuContentMsg objectMenuContentMsgWarn">';
                $objectContentFlag .= $this->_translateInstance->getTranslate('::display:content:warningTaggedWarning');
                $objectContentFlag .= '</div>' . "\n";
            }
            if ($this->_displayType) {
                $objectContentFlag .= $this->_translateInstance->getTranslate($this->_type);
            }
            if ($this->_displayFlagState) {
                $objectContentFlag .= '   <div class="objectMenuContentMsg objectMenuContentMsg';
                if ($this->_flagState == 'e') {
                    $objectContentFlag .= 'Error';
                } elseif ($this->_flagState == 'w') {
                    $objectContentFlag .= 'Warn';
                } elseif ($this->_flagState == 'n') {
                    $objectContentFlag .= 'Error';
                } else {
                    $objectContentFlag .= 'OK';
                }
                $objectContentFlag .= '">';
                $objectContentFlag .= $this->_getObjectFlagHTML(
                    false,
                    $this->_flagStateIcon->getID(),
                    $this->_flagStateText,
                    '');
                $objectContentFlag .= $this->_translateInstance->getTranslate($this->_flagStateText);
                $objectContentFlag .= '</div>' . "\n";
            }
            if ($this->_displayFlagProtection) {
                if ($this->_flagProtectionLink != '') {
                    $objectContentFlag .= '<a href="' . $this->_flagProtectionLink . '">';
                }
                $objectContentFlag .= '   <div class="objectMenuContentMsg objectMenuContentMsg';
                if ($this->_flagProtection) {
                    $objectContentFlag .= 'OK';
                } else {
                    $objectContentFlag .= 'Info';
                }
                $objectContentFlag .= '">';
                $objectContentFlag .= $this->_getObjectFlagHTML(
                        $this->_flagProtection,
                        $this->_flagProtectionIcon->getID(),
                        $this->_flagProtectionText,
                        $this->_flagProtectionText);
                $objectContentFlag .= $this->_translateInstance->getTranslate($this->_flagProtectionText);
                $objectContentFlag .= '</div>' . "\n";
                if ($this->_flagProtectionLink != '') {
                    $objectContentFlag .= '</a>';
                }
            }
            if ($this->_displayFlagObfuscate) {
                if ($this->_flagObfuscateLink != '') {
                    $objectContentFlag .= '<a href="' . $this->_flagObfuscateLink . '">';
                }
                $objectContentFlag .= '   <div class="objectMenuContentMsg objectMenuContentMsg';
                if ($this->_flagObfuscate) {
                    $objectContentFlag .= 'OK';
                } else {
                    $objectContentFlag .= 'Info';
                }
                $objectContentFlag .= '">';
                $objectContentFlag .= $this->_getObjectFlagHTML(
                        $this->_flagObfuscate,
                        $this->_flagObfuscateIcon->getID(),
                        $this->_flagObfuscateText,
                        $this->_flagObfuscateText);
                $objectContentFlag .= $this->_translateInstance->getTranslate($this->_flagObfuscateText);
                $objectContentFlag .= '</div>' . "\n";
                if ($this->_flagObfuscateLink != '') {
                    $objectContentFlag .= '</a>';
                }
            }
            if ($this->_displayNID) {
                //if ($objectContentFlag != '') $objectContentFlag .= '<br />';
                if ($this->_displayColor) {
                    $objectContentFlag .= $this->_displayInstance->prepareObjectColor($this->_nid);
                }
                if ($this->_displayIcon) {
                    $objectContentFlag .= $this->_displayInstance->prepareObjectFace($this->_nid);
                }
                $objectContentFlag .= $this->_nid->getID();
            }
        }
        if ($objectContentFlag != '') {
            $objectContent .= '<div class="objectSquareFlags">' . $objectContentFlag .'</div>';
        }

        // Prepare result to display.
        $result = '<div class="layoutObject">' . "\n";
        $result .= $htLinkOpen . $divObjectOpen . $objectContent . $divObjectClose . $htLinkClose;
        $result .= '</div>' . "\n";

        return $result;
    }

    protected function _solveConflicts():void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->getOptionAsBoolean('permitProtectedObject')) {
            $this->_displayFlagProtection = false;
        }

        if (!$this->_configurationInstance->getOptionAsBoolean('permitObfuscatedLink')) {
            $this->_displayFlagObfuscate = false;
        }

        if (!$this->_configurationInstance->getOptionAsBoolean('permitJavaScript')) {
            $this->_displayJS = false;
        }

        if ($this->_sizeCSS == 'Tiny') {
            $this->_sizeCSS = 'Small';
        }

        if ($this->_sizeCSS == 'Small') {
            $this->_displayFlags = false;
            $this->_displayStatus = false;
        }

        if ($this->_displayIconApp) {
            $this->_displayColor = false;
            $this->_icon = null;
        }

        if (!$this->_displayColor
            && !$this->_displayIcon
            && !$this->_displayIconApp
        ) {
            $this->_displayActions = false;
        }

        /*if (!$this->_displayName) {
            $this->_displayRefs = false;
            $this->_displayFlags = false;
            $this->_displayStatus = false;
        }*/

        if (!$this->_configurationInstance->getOptionAsBoolean('displayEmotions')) {
            $this->_displayFlagEmotions = false;
        }

        if ($this->_sizeCSS == self::SIZE_TINY
            || $this->_sizeCSS == self::SIZE_SMALL
            || ($this->_sizeCSS == self::SIZE_MEDIUM && $this->_displayFlags)
            || !$this->_displayName
        ) {
            $this->_displayNID = false;
        }
    }

    public static function displayCSS(): void {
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
.objectSquareContainer {
    position: relative;
    overflow: hidden;
    display: flex;
    justify-content: center;
    align-items: center;
    background-color: rgba(69 69 69 / 25%);
}
.objectSquareContainerSmall { font-size: 32px; width: 8em; height: 8em; }
.objectSquareContainerMedium { font-size: 64px; width: 6em; height: 6em; }
.objectSquareContainerLarge { font-size: 128px; width: 5em; height: 5em; }
.objectSquareContainerFull { font-size: 256px; width: 4em; height: 4em; }
.objectSquareContent {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
    text-align: center;
    line-height: normal;
}
.objectSquareContent p {
    width: 90%;
    text-align: center;
    font-size: 14px;
    font-weight: normal;
    color: #fff;
    overflow: hidden;
}
.objectSquareTitle {
    position: absolute;
    top: 5%;
    left: 5%;
    width: 88%;
    background-color: rgba(69 69 69 / 50%);
    color: #fff;
    padding: 1%;
    text-align: left;
    font-size: 14px;
    font-weight: normal;
    text-wrap: nowrap;
    white-space: nowrap;
    overflow: hidden;
    opacity: 0;
    transition: opacity 0.3s ease;
}
.objectSquareFlags {
    position: absolute;
    bottom: 5%;
    left: 5%;
    width: 88%;
    background-color: rgba(69 69 69 / 50%);
    color: #fff;
    padding: 1%;
    text-align: left;
    font-size: 14px;
    font-weight: normal;
    text-wrap: nowrap;
    white-space: nowrap;
    overflow: hidden;
    opacity: 0;
    transition: opacity 0.3s ease;
}
.objectSquareFlags img {
    height: 16px;
    width: 16px;
    vertical-align: baseline;
}
.objectSquareContainer:hover .objectSquareTitle,
.objectSquareContainer:hover .objectSquareFlags { opacity: 1; }

        <?php
    }
}

