<?php
declare(strict_types=1);
namespace Nebule\Library;

/**
 * Classe DisplayInformation
 *     ---
 * Display or prepare a message to the interface with the user.
 *     ---
 * Example:
 *  $instance = new DisplayInformation($this->_applicationInstance);
 *  $instance->setMessage('Message to user %s %s %s %s %s', 'arg1', 'arg2', 'arg3', 'arg4', 'arg5');
 *  $instance->setDisplayAlone(true);
 *  $instance->setType(DisplayInformation::TYPE_MESSAGE);
 *  $instance->setIconText('Alternative text on icon');
 *  $instance->setSize(self::SIZE_MEDIUM);
 *  $instance->setRatio(self::RATIO_SHORT);
 *  $icon = $this->_cacheInstance->newNode(Displays::DEFAULT_ICON_IOK);
 *  $instance->setIcon($icon);
 *  $instance->setLink('https://nebule.org');
 *  $instance->display();
 *     ---
 * Usage:
 *   - setMessage : Define message to display. If empty, nothing will be displayed.
 *       If empty, nothing is displayed.
 *       Accept string replacement as with sprint() until 5 arguments.
 *       Automatic translation is applied to the message before replacement.
 *       Default: empty.
 *       String
 *   - setDisplayAlone: Set if displayed inside a list or alone in a div.
 *       Default: true
 *       Boolean
 *   - setType: Set the type of the box for the message.
 *       Types available:
 *       - DisplayInformation::TYPE_MESSAGE: affichage d'un message simple en blanc sur fond noir transparent.
 *       - DisplayInformation::TYPE_OK: affichage d'un message de validation en blanc sur fond vert.
 *       - DisplayInformation::TYPE_WARN: affichage d'un message d'avertissement en jaune gras sur fond orange clair.
 *       - DisplayInformation::TYPE_ERROR: affichage d'un message d'erreur en rouge gras sur fond rose clair.
 *       - DisplayInformation::TYPE_INFORMATION: affichage d'un message simple en noir sur fond blanc transparent (style d'affichage des objets).
 *       - DisplayInformation::TYPE_GO: affichage d'un message pour valider une action.
 *       - DisplayInformation::TYPE_BACK: affichage d'un message de retour arrière.
 *       Default: DisplayInformation::TYPE_INFORMATION
 *       String
 *   - setIconText: Détermine le nom du type de message à afficher.
 *       If empty, no alternate text is displayed.
 *       Default: empty.
 *       String
 *   - setSize: Détermine la taille de l'affichage de l'élément complet.
 *       Sizes available:
 *       - DisplayInformation::SIZE_TINY: très petite taille correspondant à un carré de base de 16 pixels de large.
 *           Certains éléments ne sont pas affichés.
 *       - DisplayInformation::SIZE_SMALL: petite taille correspondant à un carré de base de 32 pixels de large.
 *       - DisplayInformation::SIZE_MEDIUM: taille moyenne correspondant à un carré de base de 64 pixels de large par défaut.
 *       - DisplayInformation::SIZE_LARGE: grande taille correspondant à un carré de base de 128 pixels de large par défaut.
 *       - DisplayInformation::SIZE_FULL: très grande taille correspondant à un carré de base de 256 pixels de large par défaut.
 *       Default: self::SIZE_MEDIUM
 *       String
 *   - setRatio: Détermine la forme de l'affichage par son ratio dans la mesure du possible si pas d'affichage du contenu de l'objet.
 *       Ratios available:
 *       - DisplayInformation::RATIO_SQUARE: forme carrée de 2x2 displaySize.
 *       - DisplayInformation::RATIO_SHORT: forme plate courte de 6x1 displaySize.
 *       - DisplayInformation::RATIO_LONG: forme plate longue de toute largeur disponible.
 *       Default: DisplayInformation::RATIO_SHORT
 *       String
 *   - setIcon: Set the icon to display on the left.
 *       If null, automatically select the icon according to the type of message.
 *       Default: null
 *       Node/null
 *   - setLink: Set the URL used for the link of the icon.
 *       If empty, no link displayed.
 *       Default: empty.
 *   - getHTML: Get HTML code to use.
 *   - display: Display HTML code on the browser.
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class DisplayInformation extends DisplayItemIconMessageSizeable implements DisplayInterface {
    protected bool $_displayAlone = false;

    protected function _initialisation(): void
    {
        $this->setType(self::TYPE_INFORMATION);
        $this->setSize();
        $this->setRatio();
    }

    /**
     * Set to true when not on a list.
     * @param bool $enable
     * @return void
     */
    public function setDisplayAlone(bool $enable): void { $this->_displayAlone = $enable; }

    public function getHTML(): string
    {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('get HTML content', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_message == '') {
            return '';
        }

        $result = $this->_getAloneStartHTML()
            . $this->_getLinkStartHTML();
        if ($this->_sizeCSS == self::SIZE_TINY) {
            $result .= $this->_getTinyHTML();
        } else {
            $result .= $this->_getNotTinyHTML();
        }
        $result .= $this->_getLinkEndHTML()
            . $this->_getAloneEndHTML()
            . "\n";

        return $result;
    }

    protected function _getAloneStartHTML(): string
    {
        if ($this->_displayAlone) {
            return '<div class="layoutAloneItem"><div class="aloneItemContent">';
        }
        return '';
    }

    protected function _getAloneEndHTML(): string
    {
        if ($this->_displayAlone) {
            return '</div></div>';
        }
        return '';
    }

    protected function _getLinkStartHTML(): string
    {
        if ($this->_link != '' && $this->_linkEnable) {
            return '<a href="' . $this->_link . '">';
        }
        return '';
    }

    protected function _getLinkEndHTML(): string
    {
        if ($this->_link != '' && $this->_linkEnable) {
            return '</a>';
        }
        return '';
    }

    protected function _getTinyHTML(): string
    {
        $result = '';
        if ($this->_icon !== null) {
            $result .= '<span style="font-size:1em" class="objectTitleIconsInline">' . $this->_getImageHTML($this->_icon, $this->_iconText) . '</span>';
        }
        $result .= $this->_message;
        return $result;
    }

    protected function _getNotTinyHTML(): string
    {
        $padding = 0;
        $result = '<div class="layoutInformation">';
        $result .= '<div class="informationDisplay informationDisplay' . $this->_sizeCSS . ' informationDisplay' . $this->_sizeCSS . $this->_ratioCSS . ' informationDisplay' . $this->_type . '">';
        $result .= '<div class="objectTitleIcons informationTitleIcons informationTitleIcons' . $this->_type . '">';
        if ($this->_icon !== null) {
            $result .= $this->_getImageHTML($this->_icon, $this->_iconText);
            $padding = 1;
        }
        $result .= '</div>';
        $result .= '<div class="objectTitleText' . $padding . ' informationTitleText informationTitle' . $this->_sizeCSS . 'Text">';
        $result .= '<div class="objectTitleRefs objectTitle' . $this->_sizeCSS . 'Refs informationTitleRefs informationTitleRefs' . $this->_type . '">' . $this->_translateInstance->getTranslate($this->_iconText) . '</div>';
        $result .= '<div class="informationTitleName informationTitleName' . $this->_type . ' informationTitle' . $this->_sizeCSS . 'Name">' . $this->_message . '</div>';
        $result .= '</div></div></div>';
        return $result;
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
.layoutInformation { margin: 0; border: 0; background: none; display: inline-block; vertical-align: top; }

.informationDisplayTiny { font-size: 16px; width: 12em; }
.informationDisplaySmall { font-size: 32px; width: 8em; }
.informationDisplayMedium { font-size: 64px; width: 6em; }
.informationDisplayLarge { font-size: 128px; width: 5em; }
.informationDisplayFull { font-size: 256px; width: 4em; }

.informationDisplayTinyShort, .informationDisplayTinyLong { min-height: 1em; }
.informationDisplayTinySquare { height: 12em; }
.informationDisplaySmallShort, .informationDisplaySmallLong { min-height: 1em; }
.informationDisplaySmallSquare { height: 8em; }
.informationDisplayMediumShort, .informationDisplayMediumLong { min-height: 1em; }
.informationDisplayMediumSquare { height: 6em; }
.informationDisplayLargeShort, .informationDisplayLargeLong { min-height: 1em; }
.informationDisplayLargeSquare { height: 5em; }
.informationDisplayFullShort, .informationDisplayFullLong { min-height: 1em; }
.informationDisplayFullSquare { height: 4em; }

.informationDisplay {}
.informationDisplay a:link{ text-decoration: none; }
.informationDisplay a:visited{ text-decoration: none; }
.informationDisplay a:hover{ text-decoration: underline; }
.informationDisplay a:active{ text-decoration: underline; }

/* Colors */
.informationDisplayMessage     { background: #333333; }
.informationDisplayOk          { background: #103020; }
.informationDisplayWarn        { background: #ffe080; }
.informationDisplayError       { background: #ffa0a0; }
.informationDisplayInformation { background: #ababab; }
.informationDisplayGo          { background: #abbcab; }
.informationDisplayBack        { background: #abbccd; }

.informationTitleIcons img { background: none; }
.informationTitleText { background: none; height: auto; }

/*.informationDisplayTiny {}
.informationDisplaySmall { min-height: 32px; font-size: 32px; border: 0; }
.informationDisplayMedium { min-height: 64px; font-size: 64px; border: 0; }
.informationDisplayLarge { min-height: 128px; font-size: 128px; border: 0; }
.informationDisplayFull { min-height: 256px; font-size: 256px; border: 0; }*/

.informationTitleTinyText  { min-height: 16px; background: none; }
.informationTitleSmallText  { min-height: 30px; text-align: left; padding: 1px 0 1px 1px; color: #000000; }
.informationTitleMediumText { min-height: 58px; text-align: left; padding: 3px 0 3px 3px; color: #000000; }
.informationTitleLargeText  { min-height: 122px; text-align: left; padding: 3px 0 3px 3px; color: #000000; }
.informationTitleFullText   { min-height: 246px; text-align: left; padding: 5px 0 5px 5px; color: #000000; }

.informationTitleName { font-weight: normal; overflow: hidden; height: auto; }
.informationTitleNameMessage, .informationTitleRefsMessage { color: #ffffff; }
.informationTitleNameOk, .informationTitleRefsOk { color: #ffffff; }
.informationTitleNameWarn, .informationTitleRefsWarn { color: #ff8000; }
.informationTitleNameGo, .informationTitleRefsGo { color: #ffffff; }
.informationTitleNameBack, .informationTitleRefsBack { color: #ffffff; }
.informationTitleNameError, .informationTitleRefsError { color: #ff0000; }
.informationTitleNameInformation, .informationTitleRefsInformation { color: #000000; }
.informationTitleNameWarn { font-weight: bold; }
.informationTitleNameError { font-weight: bold; }

.informationTitleTinyName { height: 1rem; line-height: 1rem; font-size: 1rem; }
.informationTitleSmallName { line-height: 14px; overflow: hidden; white-space: normal; font-size: 1rem; }
.informationTitleMediumName { line-height: 22px; overflow: hidden; white-space: normal; font-size: 1.2rem; }
.informationTitleLargeName { line-height: 30px; overflow: hidden; white-space: normal; font-size: 1.5rem; }
.informationTitleFullName { line-height: 62px; overflow: hidden; white-space: normal; font-size: 2rem; }

        <?php
    }
}
