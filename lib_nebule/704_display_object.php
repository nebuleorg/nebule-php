<?php
declare(strict_types=1);
namespace Nebule\Library;

/**
 * Classe DisplayObject
 *       ---
 *  FIXME
 *  Retourne la représentation html de l'objet en fonction des paramètres passés.
 *  Les paramètres d'activation de contenus :
 *  - enableDisplayColor : Affiche le carré de couleur.
 *      Par défaut true : affiche le carré de couleur.
 *      enableDisplayIconApp doit être à false.
 *      Boolean
 *  - enableDisplayIcon : Affiche le carré avec l'image attaché à l'objet ou l'icône de son type sur la couleur de l'objet en fond.
 *      Par défaut true : affiche le carré de l'image/icône.
 *      enableDisplayIconApp doit être à false.
 *      Boolean
 *  - enableDisplayIconApp : Affiche le carré de couleur avec le nom long et court d'une application.
 *      Par défaut true : affiche le carré de couleur avec le nom.
 *      Boolean
 *  - enableDisplayRefs : Affiche le(s) référence(s) de l'objet (signataire du lien).
 *      enableDisplayName doit être à true.
 *      Par défaut false : n'affiche pas la référence.
 *      Boolean
 *  - enableDisplayName : Affiche le nom de l'objet.
 *      Par défaut true : affiche le nom.
 *      Boolean
 *  - enableDisplayID : Affiche l'ID de l'objet.
 *      Par défaut false : n'affiche pas l'ID.
 *      Boolean
 *  - enableDisplayFlags : Affiche les icônes d'état de l'objet (protection...).
 *      enableDisplayName doit être à true.
 *      Par défaut false : n'affiche pas les icônes d'état.
 *      Boolean
 *  - enableDisplayFlagEmotions : Affiche les icônes des émotions de l'objet sans les compteurs.
 *      enableDisplayFlags et l'option displayEmotions doivent être à true.
 *      Par défaut false : n'affiche pas les icônes.
 *      Boolean
 *  - enableDisplayFlagProtection : Affiche l'icône de protection de l'objet.
 *      enableDisplayFlags doit être à true.
 *      L'option permitProtectedObject doit être à true.
 *      Par défaut false : n'affiche pas l'icône.
 *      Boolean
 *  - enableDisplayFlagObfuscate : Affiche l'icône de dissimulation de l'objet.
 *      enableDisplayFlags doit être à true.
 *      L'option permitObfuscatedLink doit être à true.
 *      Par défaut false : n'affiche pas l'icône.
 *      Boolean
 *  - enableDisplayFlagUnlocked : Affiche l'icône de déverrouillage de l'entité.
 *      enableDisplayFlags doit être à true.
 *      Par défaut false : n'affiche pas l'icône.
 *      Boolean
 *  - enableDisplayFlagActivated : Affiche l'icône d'activation de l'objet.
 *      enableDisplayFlags doit être à true.
 *      Par défaut false : n'affiche pas l'icône.
 *      Boolean
 *  - enableDisplayFlagState : Affiche l'icône d'état de l'objet.
 *      enableDisplayFlags doit être à true.
 *      Par défaut false : n'affiche pas l'icône.
 *      Boolean
 *  - enableDisplayStatus : Affiche le status de l'objet (indicatif).
 *      Par défaut false : n'affiche pas le status.
 *      Boolean
 *  - enableDisplayContent : Affiche le contenu de l'objet si possible.
 *      Par défaut false : n'affiche pas le contenu.
 *      Boolean
 *  - enableDisplayLink2Object : Affiche le lien HTML vers l'objet :
 *      Sur le nom de l'objet.
 *      Sur le carré de couleur et sur l'image/icône de l'objet, ou si le menu des actions est activé le menu remplace le lien HTML.
 *      Par défaut true : affiche le lien ou le menu.
 *      Boolean
 *  - enableDisplayObjectActions : Affiche le menu des actions liées à l'objet.
 *      Sinon le lien de l'objet est utilisé à la place.
 *      enableDisplayLink2Object doit être à true.
 *      Par défaut true : affiche le menu.
 *      Boolean
 *  - enableDisplayLink2Refs : Affiche le lien HTML vers le(s) référence(s) de l'objet.
 *      enableDisplayRefs doit être à true.
 *      Par défaut true : affiche le lien.
 *      Boolean
 *  - enableDisplaySelfHook : Affiche les actions principales de l'objet utilisé.
 *      enableDisplayObjectActions doit être à true.
 *      Par défaut true : affiche les actions.
 *      Boolean
 *  - enableDisplayTypeHook : Affiche les actions secondaires de l'objet par rapport à son type.
 *      enableDisplayObjectActions doit être à true.
 *      Par défaut true si enableDisplayJS : affiche les actions.
 *      Par défaut false si pas enableDisplayJS : n'affiche pas les actions.
 *      Boolean
 *  - enableDisplayJS : Utilise le Java Script pour le menu des actions.
 *      Si false, le menu n'est pas caché et son contenu s'affiche sous la barre de titre de l'objet.
 *      Par défaut true : utilise le Java Script.
 *      Boolean
 *  Les paramètres de définition de contenus :
 *  - social : Détermine le niveau social de tri des liens.
 *      Par défaut vide : utilise le niveau social par défaut.
 *      String
 *  - setType : Détermine le type d'objet pour le traitement.
 *      Par défaut null : le type est extrait en fonction du niveau social.
 *      String
 *  - objectName : Détermine le nom de l'objet ou un texte de remplacement.
 *      enableDisplayName doit être à true.
 *      Par défaut null : le nom complet est extrait en fonction du niveau social.
 *      Si enableDisplayIconApp à true, le nom simple est extrait en fonction du niveau social.
 *      String
 *  - objectAppShortName : Détermine le nom de l'objet ou un texte de remplacement.
 *      enableDisplayIconApp doit être à true.
 *      Par défaut null : le nom court (prénom) est extrait en fonction du niveau social.
 *      String
 *  - objectIcon : Détermine l'image de l'objet.
 *      enableDisplayIcon doit être à true.
 *      Le fond est de la couleur de l'objet.
 *      Par défaut null : l'image est une icône représentant le type d'objet.
 *      String
 *  - objectRefs : Détermine la liste des références de l'objet affiché, ou autres entités.
 *      Si c'est un text, affiche juste le texte après un filtre.
 *      Par défaut vide.
 *      Array of string|Object ou string
 *  - link2Object : Détermine le lien HTML vers l'objet.
 *      Par défaut vide : le lien est préparé vers l'objet en fonction de son type.
 *      String
 *  - flagProtection : Détermine l'icône de protection de l'objet.
 *      enableDisplayFlags et enableDisplayFlagProtection doivent être à true.
 *      Par défaut false : icône éteinte.
 *      Boolean
 *  - flagProtectionIcon : Détermine l'icône de protection de l'objet.
 *      Permet de détourner le bouton de son usage primaire.
 *      enableDisplayFlags et enableDisplayFlagProtection doivent être à true.
 *      Par défaut vide : icône de lien de chiffrement LK.
 *      String
 *  - flagProtectionText : Détermine l'icône de protection de l'objet.
 *      Permet de détourner le bouton de son usage primaire.
 *      enableDisplayFlags et enableDisplayFlagProtection doivent être à true.
 *      Par défaut vide : Texte standard traduit.
 *      String
 *  - flagProtectionLink : Détermine le lien HTML de l'icône de protection de l'objet.
 *      Permet de détourner le bouton de son usage primaire.
 *      enableDisplayFlags et enableDisplayFlagProtection doivent être à true.
 *      Par défaut vide.
 *      String
 *  - flagObfuscate : Détermine l'icône de dissimulation de l'objet.
 *      enableDisplayFlags et enableDisplayFlagObfuscate doivent être à true.
 *      Par défaut false : icône éteinte.
 *      Boolean
 *  - flagObfuscateIcon : Détermine l'icône de dissimulation de l'objet.
 *      Permet de détourner le bouton de son usage primaire.
 *      enableDisplayFlags et enableDisplayFlagObfuscate doivent être à true.
 *      Par défaut vide : icône de lien de dissimulation LC.
 *      String
 *  - flagObfuscateText : Détermine l'icône de dissimulation de l'objet.
 *      Permet de détourner le bouton de son usage primaire.
 *      enableDisplayFlags et enableDisplayFlagObfuscate doivent être à true.
 *      Par défaut vide : Texte standard traduit.
 *      String
 *  - flagObfuscateLink : Détermine le lien HTML de l'icône de dissimulation de l'objet.
 *      Permet de détourner le bouton de son usage primaire.
 *      enableDisplayFlags et enableDisplayFlagProtection doivent être à true.
 *      Par défaut vide.
 *      String
 *  - flagUnlocked : Détermine l'icône de déverrouillage de l'entité.
 *      enableDisplayFlags et enableDisplayFlagUnlocked doivent être à true.
 *      Par défaut dépend de l'état de l'entité.
 *      Si pas une entité, par défaut false : icône éteinte.
 *      Boolean
 *  - flagUnlockedIcon : Détermine l'icône de déverrouillage de l'entité.
 *      Permet de détourner le bouton de son usage primaire.
 *      enableDisplayFlags et enableDisplayFlagUnlocked doivent être à true.
 *      Par défaut vide : icône de lien de chiffrement LK.
 *      String
 *  - flagUnlockedText : Détermine l'icône de déverrouillage de l'entité.
 *      Permet de détourner le bouton de son usage primaire.
 *      enableDisplayFlags et enableDisplayFlagUnlocked doivent être à true.
 *      Par défaut vide : Texte standard traduit.
 *      String
 *  - flagUnlockedLink : Détermine le lien HTML de l'icône de déverrouillage de l'entité.
 *      Permet de détourner le bouton de son usage primaire.
 *      enableDisplayFlags et enableDisplayFlagUnlocked doivent être à true.
 *      Par défaut vide.
 *      String
 *  - flagActivated : Détermine l'icône d'activation de l'objet.
 *      enableDisplayFlags et enableDisplayFlagActivateded doivent être à true.
 *      Par défaut false : icône rouge en croix.
 *      Si à true, icône verte validée.
 *      Boolean
 *  - flagActivatedDesc : Détermine le texte de description de l'activation de l'objet.
 *      enableDisplayFlags et enableDisplayFlagActivated doivent être à true.
 *      Par défaut vide : calcul la description de l'état de l'objet.
 *      Le texte de ces état est traduit.
 *      Par défaut est calculé par rapport à flagActivated :
 *        - false : '::display:content:NotActived'
 *        - true  : '::display:content:Actived'
 *      String
 *  - flagState : Détermine l'icône de l'état de l'objet.
 *      enableDisplayFlags et enableDisplayFlagState doivent être à true.
 *      Par défaut vide : calcul l'état de l'objet.
 *      Les états possibles sont :
 *        - e : l'objet est taggé 'banni' ;
 *        - w : l'objet est taggé 'warning' ;
 *        - n : l'objet n'est pas présent ;
 *        - o : OK tout va bien.
 *      String
 *  - flagStateDesc : Détermine le texte de description de l'état de l'objet.
 *      enableDisplayFlags et enableDisplayFlagState doivent être à true.
 *      Par défaut vide : calcul la description de l'état de l'objet.
 *      Le texte de ces état est traduit.
 *      Par défaut est calculé par rapport à flagState :
 *        - e : '::display:content:errorBan'
 *        - w : '::display:content:warningTaggedWarning'
 *        - n : '::display:content:errorNotAvailable'
 *        - o : '::display:content:OK'
 *      String
 *  - flagMessage : Détermine un message à afficher au niveau des flags dépliés.
 *      enableDisplayFlags doit être à true.
 *      N'apparait pas comme icône simple.
 *      Par défaut vide : pas de message.
 *      String
 *  - flagMessageList : Détermine une liste de messages successifs à afficher au niveau des flags dépliés.
 *      enableDisplayFlags doit être à true.
 *      N'apparait pas comme icône simple.
 *      Par défaut vide : pas de message.
 *      Est indépendant de flagMessage.
 *      Array
 *  - flagTargetObject : Détermine un objet 'cible' (ou pas) à afficher au niveau des flags dépliés.
 *      enableDisplayFlags doit être à true.
 *      N'apparait pas comme icône simple. L'objet est affiché sous forme tiny.
 *      Par défaut vide : pas d'objet.
 *      String (hex)
 *  - status : Détermine le status de l'objet.
 *      Par défaut vide : pas de status.
 *      String
 *  - displaySize : Détermine la taille de l'affichage de l'élément complet.
 *      Tailles disponibles :
 *      - tiny : très petite taille correspondant à un carré de base de 16 pixels de large.
 *          Certains éléments ne sont pas affichés.
 *      - small : petite taille correspondant à un carré de base de 32 pixels de large.
 *      - medium : taille moyenne correspondant à un carré de base de 64 pixels de large par défaut.
 *      - large : grande taille correspondant à un carré de base de 128 pixels de large par défaut.
 *      - full : très grande taille correspondant à un carré de base de 256 pixels de large par défaut.
 *      Par défaut medium : taille moyenne.
 *      String
 *  - displayRatio : Détermine la forme de l'affichage par son ratio dans la mesure du possible si pas d'affichage du contenu de l'objet.
 *      Ratios disponibles :
 *      - square : forme carrée de 2x2 displaySize.
 *      - short : forme plate courte de 6x1 displaySize.
 *      - long : forme plate longue de toute largeur disponible.
 *      Par défaut short : forme plate courte.
 *      String
 *  - selfHookList : Détermine la liste des point d'encrage à utiliser pour les actions sur l'objet utilisé.
 *      Par défaut vide : est préparé en fonction de selfHookName.
 *      Array
 *  - selfHookName : Détermine le nom du point d'encrage à utiliser pour les actions sur l'objet utilisé.
 *      Par défaut vide : est préparé en fonction du type d'objet :
 *      - objet : selfMenuObject
 *      - entité : selfMenuEntity
 *      - groupe : selfMenuGroup
 *      - conversation : selfMenuConversation
 *      String
 *  - typeHookName : Détermine le nom du point d'encrage à utiliser pour les actions sur l'objet par rapport à son type.
 *      Par défaut vide : est préparé en fonction du type d'objet :
 *      - objet : typeMenuObject
 *      - entité : typeMenuEntity
 *      - groupe : typeMenuGroup
 *      - conversation : typeMenuConversation
 *      String
 *  Exemple de table de paramètres avec les valeurs par défaut :
 *  $param = array(
 *  'enableDisplayColor' => true,
 *  'enableDisplayIcon' => true,
 *  'enableDisplayIconApp' => false,
 *  'enableDisplayRefs' => false,
 *  'enableDisplayName' => true,
 *  'enableDisplayID' => false,
 *  'enableDisplayFlags' => false,
 *  'enableDisplayFlagEmotions' => true,
 *  'enableDisplayFlagProtection' => false,
 *  'enableDisplayFlagObfuscate' => false,
 *  'enableDisplayFlagUnlocked' => false,
 *  'enableDisplayFlagActivated' => false,
 *  'enableDisplayFlagState' => false,
 *  'enableDisplayStatus' => false,
 *  'enableDisplayContent' => false,
 *  'enableDisplayLink2Object' => true,
 *  'enableDisplayObjectActions' => true,
 *  'enableDisplayLink2Refs' => true,
 *  'enableDisplaySelfHook' => true,
 *  'enableDisplayTypeHook' => true,
 *  'enableDisplayJS' => true,
 *  'social' => '',
 *  'setType' => null,
 *  'objectName' => null,
 *  'objectAppShortName' => null,
 *  'objectIcon' => null,
 *  'objectRefs' => array(),
 *  'link2Object' => '',
 *  'flagProtection' => false,
 *  'flagProtectionIcon' => '',
 *  'flagProtectionText' => '',
 *  'flagProtectionLink' => '',
 *  'flagObfuscate' => false,
 *  'flagObfuscateIcon' => '',
 *  'flagObfuscateText' => '',
 *  'flagObfuscateLink' => '',
 *  'flagUnlocked' => false,
 *  'flagUnlockedIcon' => '',
 *  'flagUnlockedText' => '',
 *  'flagUnlockedLink' => '',
 *  'flagActivated' => false,
 *  'flagActivatedDesc' => '',
 *  'flagState' => '',
 *  'flagStateDesc' => '',
 *  'flagMessage' => '',
 *  'flagMessageList' => array(),
 *  'flagTargetObject' => '',
 *  'status' => '',
 *  'displaySize' => 'medium',
 *  'displayRatio' => 'short',
 *  'selfHookList' => array(),
 *  'selfHookName' => '',
 *  'typeHookName' => '',
 *  );
 *      ---
 * Example:
 * $instance = new DisplayObject($this->_applicationInstance);
 * $instance->setNID($nid);
 * $instance->setEnableColor(true);
 * $instance->setEnableIconApp(false);
 * $instance->setEnableRefs(true);
 * $instance->setEnableName(true);
 * $instance->setEnableNID(true);
 * $instance->setEnableFlags(true);
 * $instance->setEnableFlagEmotions(true);
 * $instance->setEnableFlagProtection(true);
 * $instance->setEnableFlagObfuscate(true);
 * $instance->setEnableFlagUnlocked(true);
 * $instance->setEnableFlagActivated(true);
 * $instance->setEnableFlagState(true);
 * $instance->setEnableStatus(true);
 * $instance->setEnableContent(true);
 * $instance->setEnableLink(true);
 * $instance->setEnableActions(true);
 * $instance->setEnableLink2Refs(true);
 * $instance->setEnableSelfHook(true);
 * $instance->setEnableTypeHook(true);
 * $instance->setEnableJS(true);
 * $instance->setSocial('all');
 * $instance->setType('Node');
 * $instance->setName('Name');
 * $instance->setAppShortName('Shortname');
 * $icon = $this->_cacheInstance->newNode(Displays::DEFAULT_ICON_IOK);
 * $instance->setIcon($icon);
 * $instance->setRefs(array());
 * $instance->setLink('https://nebule.org');
 * $instance->setFlagProtection(false);
 * $instance->setFlagProtectionIcon($icon);
 * $instance->setFlagProtectionText('Text');
 * $instance->setFlagProtectionLink('https://nebule.org');
 * $instance->setFlagObfuscate(false);
 * $instance->setFlagObfuscateIcon($icon);
 * $instance->setFlagObfuscateText('Text');
 * $instance->setFlagObfuscateLink('https://nebule.org');
 * $instance->setFlagUnlocked(false);
 * $instance->setFlagUnlockedIcon($icon);
 * $instance->setFlagUnlockedText('Text');
 * $instance->setFlagUnlockedLink('https://nebule.org');
 * $instance->setEnableFlagForced(false);
 * $instance->setFlagForced(false);
 * $instance->setActivated(false);
 * $instance->setActivatedText('Text');
 * $instance->setFlagState('o');
 * $instance->setFlagStateText('Text');
 * $instance->setFlagMessage('Text');
 * $instance->setFlagTargetObject('https://nebule.org');
 * $instance->setStatus('');
 * $instance->setSize(self::SIZE_MEDIUM);
 * $instance->setRatio(self::RATIO_SHORT);
 * $instance->setSelfHookList(array());
 * $instance->setSelfHookName('Name');
 * $instance->setTypeHookName('Name');
 * $instance->display();
 *      ---
 * Usage:
 *  FIXME
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class DisplayObject extends DisplayItemIconMessageSizeable implements DisplayInterface
{
    protected ?Node $_nid = null;
    protected bool $_displayColor = true;
    protected bool $_displayIcon = false;
    protected bool $_displayIconApp = false;
    protected bool $_displayRefs = false;
    protected bool $_displayName = true;
    protected bool $_displayNID = false;
    protected bool $_displayType = false;
    protected bool $_displayFlags = false;
    protected bool $_displayFlagEmotions = false;
    protected bool $_displayFlagProtection = false;
    protected bool $_displayFlagObfuscate = false;
    protected bool $_displayFlagUnlocked = false;
    protected bool $_displayFlagActivated = false;
    protected bool $_displayFlagForced = false;
    protected bool $_displayFlagState = false;
    protected bool $_displayFlagMarkDanger = true;
    protected bool $_displayFlagMarkWarning = true;
    protected bool $_displayStatus = false;
    protected bool $_displayContent = false;
    protected bool $_displayActions = false;
    protected string $_actionsID = '';
    protected bool $_displayLink = true;
    protected bool $_displayLink2Refs = true;
    protected bool $_displayJS = true;
    protected bool $_displaySelfHook = true;
    protected bool $_displayTypeHook = true;
    protected string $_name = '';
    protected string $_appShortname = '';
    protected bool $_flagProtection = false;
    protected ?bool $_flagProtectionForced = null;
    protected ?Node $_flagProtectionIcon = null;
    protected string $_flagProtectionText = '::display:object:flag:unprotected';
    protected string $_flagProtectionLink = '';
    protected bool $_flagObfuscate = false;
    protected ?Node $_flagObfuscateIcon = null;
    protected string $_flagObfuscateText = '::display:object:flag:unobfuscated';
    protected string $_flagObfuscateLink = '';
    protected bool $_flagUnlocked = false;
    protected ?Node $_flagUnlockedIcon = null;
    protected string $_flagUnlockedText = '::display:object:flag:locked';
    protected string $_flagUnlockedLink = '';
    protected bool $_flagActivated = false;
    protected bool $_flagForced = false;
    protected string $_flagActivatedText = '::display:object:flag:unactivated';
    protected string $_flagState = '';
    protected ?Node $_flagStateIcon = null;
    protected bool $_flagMarkDanger = false;
    protected ?Node $_flagMarkDangerIcon = null;
    protected bool $_flagMarkWarning = false;
    protected ?Node $_flagMarkWarningIcon = null;
    protected string $_flagStateText = '';
    protected string $_flagMessage = '';
    protected array $_flagMessageList = array();
    protected ?Node $_flagTargetObject = null;
    protected string $_status = '';
    protected array $_refs = array();
    protected string $_selfHookName = '';
    protected string $_typeHookName = '';
    protected array $_selfHookList = array();

    protected function _initialisation(): void {
        $this->setSocial('');
        $this->setSize();
        $this->setRatio();
        $this->setEnableJS();
        $this->setActionsID();
    }

    public function getHTML(): string {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('get HTML content', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_nid === null) {
            return '';
        }

        $result = '';

        // FIXME

        $this->_solveConflicts();

        // Prépare les flags de marques danger et warning si affichés.
        if ($this->_displayFlags) {
            $this->_setFlagMarkDanger();
            $this->_setFlagMarkWarning();
            $this->_setFlagProtectionFromMark();
        }

        $titleMenuIcons = $this->_getObjectColorHTML() . $this->_getObjectIconHTML();

        $titleLinkOpenImg = '';
        $titleLinkOpenName = '';
        $titleLinkCloseImg = '';
        $titleLinkCloseName = '';
        if ($this->_displayLink) {
            if ($this->_displayActions
                && $this->_displayJS
            ) {
                if ($this->_link !== '') {
                    $titleLinkOpenName = '<a href="' . $this->_link . '">';
                } else {
                    $titleLinkOpenName = '<a href="' . $this->_displayInstance->prepareDefaultObjectOrGroupOrEntityHtlink($this->_nid) . '">';
                }
                $titleLinkCloseName = '</a>';
            } else {
                if ($this->_link !== '') {
                    $titleLinkOpenImg = '<a href="' . $this->_link . '">' . "\n";
                } else {
                    $titleLinkOpenImg = '<a href="' . $this->_displayInstance->prepareDefaultObjectOrGroupOrEntityHtlink($this->_nid) . '">';
                }
                $titleLinkOpenName = $titleLinkOpenImg;
                $titleLinkCloseImg = '</a>';
                $titleLinkCloseName = $titleLinkCloseImg;
            }
        }

        // Prépare le menu si besoin.
        $divTitleMenuOpen = '';
        $divTitleMenuClose = '';
        $divTitleMenuTitleOpen = '';
        $divTitleMenuTitleClose = '';
        $divTitleMenuIconsOpen = '';
        $divTitleMenuIconsClose = '';
        $divTitleMenuContentOpen = '';
        $divTitleMenuContentClose = '';
        $divTitleMenuActionsOpen = '';
        $divTitleMenuActionsClose = '';
        $divMenuContentOpen = '';
        $divMenuContentClose = '';
        $menuContent = '';
        $menuActions = '';
        if ($this->_displayLink
            && $this->_displayActions
        ) {
            $menuContent = '   <div class="objectMenuContentMsg objectMenuContentMsgID">ID:';
            $menuContent .= $this->_nid->getID();
            $menuContent .= '</div>' . "\n";
            if ($this->_displayFlags) {
                if ($this->_displayFlagState) {
                    $menuContent .= '   <div class="objectMenuContentMsg objectMenuContentMsg';
                    if ($this->_flagState === 'e') {
                        $menuContent .= 'Error';
                    } elseif ($this->_flagState === 'w') {
                        $menuContent .= 'Warn';
                    } elseif ($this->_flagState === 'n') {
                        $menuContent .= 'Error';
                    } else {
                        $menuContent .= 'OK';
                    }
                    $menuContent .= '">';
                    $menuContent .= $this->_getObjectFlagHTML(
                        false,
                        $this->_flagStateIcon->getID(),
                        $this->_flagStateText,
                        '');
                    $menuContent .= $this->_translateInstance->getTranslate($this->_flagStateText);
                    $menuContent .= '</div>' . "\n";
                }
                if ($this->_displayFlagMarkDanger
                    && $this->_flagMarkDanger
                    && $this->_flagMarkDangerIcon !== null
                ) {
                    $menuContent .= '   <div class="objectMenuContentMsg objectMenuContentMsgError">';
                    $menuContent .= $this->_getObjectFlagHTML(
                        $this->_flagMarkDanger,
                        $this->_flagMarkDangerIcon->getID(),
                        '::display:content:errorBan',
                        '::display:content:errorBan');
                    $menuContent .= $this->_translateInstance->getTranslate('::display:content:errorBan');
                    $menuContent .= '</div>' . "\n";
                }
                if ($this->_displayFlagMarkWarning
                    && $this->_flagMarkWarning
                    && $this->_flagMarkWarningIcon !== null
                ) {
                    $menuContent .= '   <div class="objectMenuContentMsg objectMenuContentMsgWarn">';
                    $menuContent .= $this->_getObjectFlagHTML(
                        $this->_flagMarkWarning,
                        $this->_flagMarkWarningIcon->getID(),
                        '::display:content:warningTaggedWarning',
                        '::display:content:warningTaggedWarning');
                    $menuContent .= $this->_translateInstance->getTranslate('::display:content:warningTaggedWarning');
                    $menuContent .= '</div>' . "\n";
                }
                if ($this->_displayFlagProtection) {
                    if ($this->_flagProtectionLink !== '') {
                        $menuContent .= '<a href="' . $this->_flagProtectionLink . '">';
                    }
                    $menuContent .= '   <div class="objectMenuContentMsg objectMenuContentMsg';
                    if ($this->_flagProtection) {
                        $menuContent .= 'OK';
                    } else {
                        $menuContent .= 'Info';
                    }
                    $menuContent .= '">';
                    $menuContent .= $this->_getObjectFlagHTML(
                        $this->_flagProtection,
                        $this->_flagProtectionIcon->getID(),
                        $this->_flagProtectionText,
                        $this->_flagProtectionText);
                    $menuContent .= $this->_translateInstance->getTranslate($this->_flagProtectionText);
                    $menuContent .= '</div>' . "\n";
                    if ($this->_flagProtectionLink !== '') {
                        $menuContent .= '</a>';
                    }
                }
                if ($this->_displayFlagObfuscate) {
                    if ($this->_flagObfuscateLink !== '') {
                        $menuContent .= '<a href="' . $this->_flagObfuscateLink . '">';
                    }
                    $menuContent .= '   <div class="objectMenuContentMsg objectMenuContentMsg';
                    if ($this->_flagObfuscate) {
                        $menuContent .= 'OK';
                    } else {
                        $menuContent .= 'Info';
                    }
                    $menuContent .= '">';
                    $menuContent .= $this->_getObjectFlagHTML(
                        $this->_flagObfuscate,
                        $this->_flagObfuscateIcon->getID(),
                        $this->_flagObfuscateText,
                        $this->_flagObfuscateText);
                    $menuContent .= $this->_translateInstance->getTranslate($this->_flagObfuscateText);
                    $menuContent .= '</div>' . "\n";
                    if ($this->_flagObfuscateLink !== '') {
                        $menuContent .= '</a>';
                    }
                }
                if ($this->_displayFlagUnlocked) {
                    if ($this->_flagUnlockedLink !== '') {
                        $menuContent .= '<a href="' . $this->_flagUnlockedLink . '">';
                    }
                    $menuContent .= '   <div class="objectMenuContentMsg objectMenuContentMsg';
                    if ($this->_flagUnlocked) {
                        $menuContent .= 'OK';
                    } else {
                        $menuContent .= 'Info';
                    }
                    $menuContent .= '">';
                    $menuContent .= $this->_getObjectFlagHTML(
                        $this->_flagUnlocked,
                        $this->_flagUnlockedIcon->getID(),
                        $this->_flagUnlockedText,
                        $this->_flagUnlockedText);
                    $menuContent .= $this->_translateInstance->getTranslate($this->_flagUnlockedText);
                    $menuContent .= '</div>' . "\n";
                    if ($this->_flagUnlockedLink !== '') {
                        $menuContent .= '</a>';
                    }
                }
                if ($this->_displayFlagActivated) {
                    $menuContent .= '   <div class="objectMenuContentMsg objectMenuContentMsg';
                    if ($this->_flagActivated) {
                        $menuContent .= 'OK';
                    } else {
                        $menuContent .= 'Info';
                    }
                    $menuContent .= '">';
                    $menuContent .= $this->_getObjectFlagHTML(
                        $this->_flagActivated,
                        Displays::DEFAULT_ICON_LL,
                        $this->_flagActivatedText,
                        $this->_flagActivatedText);
                    if ($this->_flagActivated) {
                        $menuContent .= $this->_translateInstance->getTranslate('::display:object:flag:activated');
                    } else {
                        $menuContent .= $this->_translateInstance->getTranslate('::display:object:flag:unactivated');
                    }
                    $menuContent .= '</div>' . "\n";
                }
                if ($this->_displayFlagForced) {
                    $menuContent .= '   <div class="objectMenuContentMsg objectMenuContentMsg';
                    if ($this->_flagForced) {
                        $menuContent .= 'OK';
                    } else {
                        $menuContent .= 'Info';
                    }
                    $menuContent .= '">';
                    $menuContent .= $this->_getObjectFlagHTML(
                        $this->_flagForced,
                        Displays::DEFAULT_ICON_LL,
                        '::display:object:flag:unforced',
                        '::display:object:flag:forced');
                    if ($this->_flagForced) {
                        $menuContent .= $this->_translateInstance->getTranslate('::display:object:flag:forced');
                    } else {
                        $menuContent .= $this->_translateInstance->getTranslate('::display:object:flag:unforced');
                    }
                    $menuContent .= '</div>' . "\n";
                }
                if ($this->_flagMessage !== '') {
                    $menuContent .= '   <div class="objectMenuContentMsg objectMenuContentMsgInfo">';
                    $menuContent .= $this->_getObjectFlagHTML(
                        false,
                        Displays::DEFAULT_ICON_IINFO,
                        '',
                        '-');
                    $menuContent .= $this->_flagMessage;
                    $menuContent .= '</div>' . "\n";
                }
                if (sizeof($this->_flagMessageList) > 0) {
                    foreach ($this->_flagMessageList as $_flagMessage) {
                        $menuContent .= '   <div class="objectMenuContentMsg objectMenuContentMsgInfo">';
                        $menuContent .= $this->_getObjectFlagHTML(
                            false,
                            Displays::DEFAULT_ICON_IINFO,
                            '',
                            '-');
                        $menuContent .= $_flagMessage;
                        $menuContent .= '</div>' . "\n";
                    }
                }
                if ($this->_flagTargetObject !== null) {
                    $menuContent .= '   <div class="objectMenuContentMsg objectMenuContentMsgtargetObject">';
                    // ATTENTION à une possible boucle infinie !

                    // TODO rewrite this...
                    $instanceNID = new DisplayObject($this->_applicationInstance);
                    $instanceNID->setNID($this->_flagTargetObject);
                    $instanceNID->setEnableColor(true);
                    $instanceNID->setEnableIcon(true);
                    $instanceNID->setEnableRefs(false);
                    $instanceNID->setEnableName(true);
                    $instanceNID->setEnableNID(false);
                    $instanceNID->setEnableFlags(false);
                    $instanceNID->setEnableStatus(false);
                    $instanceNID->setEnableContent(false);
                    $instanceNID->setSize(DisplayItem::SIZE_TINY);
                    $instanceNID->setRatio(DisplayItem::RATIO_SHORT);
                    $instanceNID->setEnableJS(false);
                    $instanceNID->setEnableActions(false);
                    $menuContent .= $instanceNID->getHTML();

                    $menuContent .= '</div>' . "\n";
                }
                if ($this->_displayFlagEmotions
                    && $this->_displayJS
                ) {
                    $menuContent .= '   <div class="objectMenuContentMsg objectMenuContentMsgEmotions">';
                    $menuContent .= $this->_getObjectFlagEmotionsHTML($this->_nid, true);
                    $menuContent .= '</div>' . "\n";
                }
            }

            if ($this->_displayJS) {
                $divTitleMenuOpen = '  <div class="objectTitleMenuContentLayout" id="objectTitleMenu-' . $this->_actionsID . '" '
                    . "onclick=\"display_hide('objectTitleMenu-" . $this->_actionsID . "');\" >\n";
                $divTitleMenuOpen .= '   <div class="objectTitleMenuContent">' . "\n";
                $divTitleMenuTitleOpen = '    <div class="objectTitleMedium objectTitleMediumLong">' . "\n";
                $divTitleMenuIconsOpen = '    <div class="objectTitleIcons">' . "\n";
                $divTitleMenuIconsClose = '    </div>' . "\n";
                $divTitleMenuTitleClose = '    </div>' . "\n";
                $divTitleMenuContentOpen = '    <div class="objectMenuContent">' . "\n";
                $divTitleMenuContentClose = '    </div>' . "\n";
                $menuActions = $this->_displayInstance->getDisplayObjectHookList(
                    $this->_selfHookName,
                    $this->_typeHookName,
                    $this->_nid,
                    true,
                    $this->_sizeCSS . 'Long',
                    $this->_selfHookList);
                if ($menuActions !== '') {
                    $divTitleMenuActionsOpen = '<div class="objectMenuContentActions objectMenuContentActions' . $this->_sizeCSS . 'Long">' . "\n";
                    $divTitleMenuActionsClose = ' <div class="objectMenuContentAction-close"></div>' . "\n</div>\n";
                }
                $divTitleMenuClose = '   </div></div>' . "\n";
            } else {
                $divMenuContentOpen = '  <div class="objectMenuContent objectDisplay' . $this->_sizeCSS . ' objectDisplay' . $this->_sizeCSS . $this->_ratioCSS . '">' . "\n";
                $divMenuContentClose = '  </div>' . "\n";
                $menuActions = $this->_displayInstance->getDisplayObjectHookList(
                    $this->_selfHookName,
                    $this->_typeHookName,
                    $this->_nid,
                    false,
                    $this->_sizeCSS . $this->_ratioCSS,
                    $this->_selfHookList);
                if ($menuActions !== '') {
                    $divTitleMenuActionsOpen = '<div class="objectMenuContentActions objectMenuContentActions' . $this->_sizeCSS . $this->_ratioCSS . '">' . "\n";
                    $divTitleMenuActionsClose = ' <div class="objectMenuContentAction-close"></div>' . "\n</div>\n";
                }
            }
        }

        // Assemble les contenus.
        $divDisplayOpen = '';
        $divDisplayClose = '';
        $divTitleOpen = '';
        $divTitleClose = '';
        $titleContent = '';
        $divTitleIconsOpen = '';
        $divTitleIconsClose = '';
        $titleIconsContent = '';
        $divTitleTextOpen = '';
        $divTitleTextClose = '';
        $titleTextContent = '';
        $divTitleRefsOpen = '';
        $divTitleRefsClose = '';
        $titleRefsContent = '';
        $divTitleNameOpen = '';
        $divTitleNameClose = '';
        $titleNameContent = '';
        $divTitleIdOpen = '';
        $divTitleIdClose = '';
        $titleIdContent = '';
        $divTitleFlagsOpen = '';
        $divTitleFlagsClose = '';
        $titleFlagsContent = '';
        $divTitleStatusOpen = '';
        $divTitleStatusClose = '';
        $titleStatusContent = '';
        $divObjectOpen = '';
        $divObjectClose = '';
        $objectContent = '';
        if ($this->_sizeCSS === 'tiny') {
            $result = $titleLinkOpenName . '<span style="font-size:1em" class="objectTitleIconsInline">' . $titleMenuIcons . '</span>' . $this->_name . $titleLinkCloseName;
        } else {
            $divDisplayOpen = '<div class="layoutObject">' . "\n";
            $divDisplayClose = '</div>' . "\n";
            $divTitleOpen = ' <div class="objectTitle objectDisplay' . $this->_sizeCSS . ' objectTitle' . $this->_sizeCSS . ' objectDisplay' . $this->_sizeCSS . $this->_ratioCSS . '">' . "\n";
            $divTitleClose = ' </div>' . "\n";
            $divTitleIconsOpen = '  <div class="objectTitleIcons">';
            $divTitleIconsClose = '</div>' . "\n";
            if ($this->_displayName) {
                $padding = 0;
                if ($this->_displayColor) {
                    ++$padding;
                }
                if ($this->_displayIcon) {
                    ++$padding;
                }
                if ($this->_displayIconApp) {
                    ++$padding;
                }
                $divTitleTextOpen = '  <div class="objectTitleText objectTitle' . $this->_sizeCSS . 'Text objectTitleText' . $padding . '">' . "\n";
                $divTitleTextClose = '  </div>' . "\n";
                $divTitleRefsOpen = '   <div class="objectTitleRefs objectTitle' . $this->_sizeCSS . 'Refs">';
                $divTitleRefsClose = '</div>' . "\n";
                $divTitleNameOpen = '   <div class="objectTitleName objectTitle' . $this->_sizeCSS . 'Name">';
                $divTitleNameClose = '</div>' . "\n";
                $divTitleFlagsOpen = '   <div class="objectTitleFlags objectTitle' . $this->_sizeCSS . 'Flags">' . "\n";
                $divTitleFlagsClose = '   </div>' . "\n";
                $divTitleStatusOpen = '    <div class="objectTitleStatus">';
                $divTitleStatusClose = '</div>' . "\n";
                if ($this->_displayRefs && sizeof($this->_refs) > 0) {
                    $titleRefsContent = $this->_getObjectRefsHTML($this->_refs);
                }
                if ($this->_displayNID) {
                    $divTitleIdOpen = '    <div class="objectTitleID">';
                    $divTitleIdClose = '</div>' . "\n";
                    $titleIdContent = $this->_nid->getID();
                }
                $titleNameContent = $this->_name;
                if ($this->_displayFlags) {
                    if ($this->_displayFlagState) {
                        $titleFlagsContent .= $this->_getObjectFlagHTML(
                            false,
                            $this->_flagStateIcon->getID(),
                            $this->_flagStateText,
                            '');
                    }
                    if ($this->_displayFlagMarkDanger
                        && $this->_flagMarkDanger
                        && $this->_flagMarkDangerIcon !== null
                    ) {
                        $titleFlagsContent .= $this->_getObjectFlagHTML(
                            $this->_flagMarkDanger,
                            $this->_flagMarkDangerIcon->getID(),
                            '::display:content:errorBan',
                            '::display:content:errorBan');
                    }
                    if ($this->_displayFlagMarkWarning
                        && $this->_flagMarkWarning
                        && $this->_flagMarkWarningIcon !== null
                    ) {
                        $titleFlagsContent .= $this->_getObjectFlagHTML(
                            $this->_flagMarkWarning,
                            $this->_flagMarkWarningIcon->getID(),
                            '::display:content:warningTaggedWarning',
                            '::display:content:warningTaggedWarning');
                    }
                    if ($this->_displayFlagProtection) {
                        if ($this->_flagProtectionLink !== '') {
                            $titleFlagsContent .= '<a href="' . $this->_flagProtectionLink . '">';
                        }
                        $titleFlagsContent .= $this->_getObjectFlagHTML(
                            $this->_flagProtection,
                            $this->_flagProtectionIcon->getID(),
                            $this->_flagProtectionText,
                            $this->_flagProtectionText);
                        if ($this->_flagProtectionLink !== '') {
                            $titleFlagsContent .= '</a>';
                        }
                    }
                    if ($this->_displayFlagObfuscate) {
                        if ($this->_flagObfuscateLink !== '') {
                            $titleFlagsContent .= '<a href="' . $this->_flagObfuscateLink . '">';
                        }
                        $titleFlagsContent .= $this->_getObjectFlagHTML(
                            $this->_flagObfuscate,
                            $this->_flagObfuscateIcon->getID(),
                            $this->_flagObfuscateText,
                            $this->_flagObfuscateText);
                        if ($this->_flagObfuscateLink !== '') {
                            $titleFlagsContent .= '</a>';
                        }
                    }
                    if ($this->_displayFlagUnlocked) {
                        if ($this->_flagUnlockedLink !== '') {
                            $titleFlagsContent .= '<a href="' . $this->_flagUnlockedLink . '">';
                        }
                        $titleFlagsContent .= $this->_getObjectFlagHTML(
                            $this->_flagUnlocked,
                            $this->_flagUnlockedIcon->getID(),
                            $this->_flagUnlockedText,
                            $this->_flagUnlockedText);
                        if ($this->_flagUnlockedLink !== '') {
                            $titleFlagsContent .= '</a>';
                        }
                    }
                    if ($this->_displayFlagActivated) {
                        $titleFlagsContent .= $this->_getObjectFlagHTML(
                            $this->_flagActivated,
                            Displays::DEFAULT_ICON_LL,
                            '::display:object:flag:unactivated',
                            '::display:object:flag:activated');
                    }
                    if ($this->_displayFlagForced) {
                        $titleFlagsContent .= $this->_getObjectFlagHTML(
                            $this->_flagForced,
                            Displays::DEFAULT_ICON_LL,
                            '::display:object:flag:unforced',
                            '::display:object:flag:forced');
                    }
                    if ($this->_displayFlagEmotions) {
                        $titleFlagsContent .= $this->_getObjectFlagEmotionsHTML($this->_nid, false);
                    }
                }
                if ($this->_displayStatus) {
                    $titleStatusContent = $this->_status;
                }
            }
            $titleContent = $titleLinkOpenImg . "\n" . $divTitleIconsOpen . $titleMenuIcons . $divTitleIconsClose . $titleLinkCloseImg . "\n";
            $titleContent .= $divTitleTextOpen;
            $titleContent .= $divTitleRefsOpen . $titleRefsContent . $divTitleRefsClose;
            $titleContent .= $divTitleNameOpen . $titleLinkOpenName . $titleNameContent . $titleLinkCloseName . $divTitleNameClose;
            //$titleContent .= $divTitleIdOpen . $titleIdContent . $divTitleIdClose;
            $titleContent .= $divTitleFlagsOpen . $titleFlagsContent;
            $titleContent .= $divTitleStatusOpen . $titleStatusContent . $divTitleStatusClose;
            $titleContent .= $divTitleFlagsClose;
            $titleContent .= $divTitleTextClose;
            if ($this->_displayJS
                && $this->_displayActions
            ) {
                $titleContent .= $divTitleMenuOpen;
                $titleContent .= $divTitleMenuTitleOpen;
                $titleContent .= $divTitleMenuIconsOpen . $titleMenuIcons . "\n" . $divTitleMenuIconsClose;
                $titleContent .= $divTitleTextOpen;
                $titleContent .= $divTitleRefsOpen . $titleRefsContent . $divTitleRefsClose;
                $titleContent .= $divTitleNameOpen . $titleLinkOpenName . $titleNameContent . $titleLinkCloseName . $divTitleNameClose;
                $titleContent .= $divTitleIdOpen . $titleIdContent . $divTitleIdClose;
                $titleContent .= $divTitleFlagsOpen . $titleFlagsContent;
                $titleContent .= $divTitleStatusOpen . $titleStatusContent . $divTitleStatusClose;
                $titleContent .= $divTitleFlagsClose;
                $titleContent .= $divTitleTextClose;
                $titleContent .= $divTitleMenuTitleClose;
                $titleContent .= $divTitleMenuContentOpen . $menuContent . $divTitleMenuContentClose;
                $titleContent .= $divTitleMenuActionsOpen . $menuActions . $divTitleMenuActionsClose;
                $titleContent .= $divTitleMenuClose;
            }

            if ($this->_displayContent) {
                $objectContent = $this->_displayInstance->getDisplayObjectContent($this->_nid, $this->_sizeCSS, $this->_ratioCSS);
            }

            // Prepare result to display.
            $result = $divDisplayOpen;
            $result .= $divTitleOpen . $titleContent . $divTitleClose;
            if (!$this->_displayJS
                && $this->_displayActions
            ) {
                $result .= $divMenuContentOpen . $menuContent . $divMenuContentClose;
                $result .= $divTitleMenuActionsOpen . $menuActions . $divTitleMenuActionsClose;
            }
            $result .= $divObjectOpen . $objectContent . $divObjectClose;
            $result .= $divDisplayClose;
        }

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

        if ($this->_sizeCSS === 'Tiny') {
            $this->_displayLink2Refs = false;
            $this->_displayActions = false;
            $this->_displayRefs = false;
            $this->_displayFlags = false;
            $this->_displayStatus = false;
            $this->_displayContent = false;
        }

        if ($this->_sizeCSS === 'Small') {
            $this->_displayFlags = false;
            $this->_displayStatus = false;
        }

        if ($this->_displayContent
            && $this->_ratioCSS === 'Square'
        ) {
            $this->_ratioCSS = 'Short';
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

        if (!$this->_displayName) {
            $this->_displayRefs = false;
            $this->_displayFlags = false;
            $this->_displayStatus = false;
        }

        if (!$this->_configurationInstance->getOptionAsBoolean('displayEmotions')) {
            $this->_displayFlagEmotions = false;
        }

        if ($this->_sizeCSS === self::SIZE_TINY
            || $this->_sizeCSS === self::SIZE_SMALL
            || ($this->_sizeCSS === self::SIZE_MEDIUM && $this->_displayFlags)
            || !$this->_displayName
        ) {
            $this->_displayNID = false;
        }
    }

    protected function _getObjectColorHTML(): string {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_displayColor) {
            return '';
        }

        $colorInstance = new DisplayColor($this->_applicationInstance);
        $colorInstance->setNID($this->_nid);
        if ($this->_name !== '') {
            $colorInstance->setName($this->_name);
        }
        $colorInstance->setActionsID($this->_actionsID);
        $colorInstance->setEnableActions($this->_displayActions);
        $colorInstance->setSize($this->_sizeCSS);
        $colorInstance->setEnableJS($this->_displayJS);
        return $colorInstance->getHTML();
    }

    protected function _getObjectIconHTML(): string {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_displayIcon) {
            return '';
        }

        if ($this->_displayIconApp) {
            $iconInstance = new DisplayIconApplication($this->_applicationInstance);
            $iconInstance->setNID($this->_nid);
            if ($this->_appShortname !== '') {
                $iconInstance->setShortName($this->_appShortname);
            }
        } else {
            $iconInstance = new DisplayIcon($this->_applicationInstance);
            $iconInstance->setNID($this->_nid);
            $iconInstance->setIcon($this->_icon);
        }
        if ($this->_name !== '') {
            $iconInstance->setName($this->_name);
        }
        $iconInstance->setActionsID($this->_actionsID);
        $iconInstance->setEnableActions($this->_displayActions);
        $iconInstance->setSize($this->_sizeCSS);
        $iconInstance->setEnableJS($this->_displayJS);
        return $iconInstance->getHTML();
    }

    /**
     * For getDisplayObject() and getDisplayMessage() functions.
     * Prepare the list of references (signers).
     *
     * @param array $list
     * @return string
     */
    protected function _getObjectRefsHTML(array $list): string {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        // FIXME add $this->_displayLink2Refs support.
        $result = '';

        if (count($list) === 0) {
            return '';
        }

        $size = count($list);
        $count = 0;

        foreach ($list as $object) {
            if (is_string($object) && Node::checkNID($object)) {
                $object = $this->_cacheInstance->newNodeByType($object);
            }
            if (!$object instanceof \Nebule\Library\Node || $object->getID() === '0') {
                $this->_metrologyInstance->addLog('not a node', Metrology::LOG_LEVEL_ERROR, __METHOD__, '34ef9500');
                continue;
            }
            $htLink = $this->_displayInstance->prepareDefaultObjectOrGroupOrEntityHtlink($object);
            $color = $this->_displayInstance->prepareObjectColor($object);
            $icon = '';
            if ($size < 11) {
                $icon = $this->_displayInstance->prepareObjectFace($object);
            }
            $name = '';
            if ($size < 3) {
                $name = $this->_displayInstance->truncateName($object->getFullName('all'));
            }
            $result .= $this->_displayInstance->convertHypertextLink($color . $icon . $name, $htLink);
            if ($size < 11) {
                $result .= ' ';
            }

            $count++;
            if ($count > 30) {
                $result .= '+';
                break;
            }
        }

        return $result;
    }

    /**
     * Pour la fonction getDisplayObject().
     * Prépare les icônes des indicateurs (flags).
     *
     * @param boolean $on
     * @param string  $image
     * @param string  $descOff
     * @param string  $descOn
     * @return string
     */
    protected function _getObjectFlagHTML(bool $on, string $image, string $descOff, string $descOn): string {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $result = '';

        $image = $this->_displayInstance->prepareIcon($image);
        if ($on) {
            $desc = $this->_translateInstance->getTranslate($descOn);
        } else {
            $desc = $this->_translateInstance->getTranslate($descOff);
        }
        $result .= '<img title="' . $desc . '" ';
        if ($on) {
            $result .= 'class="objectFlagOn" ';
        }
        $result .= 'alt="[C]" src="' . $image . '" />';

        return $result;
    }

    /**
     * Pour les fonctions getDisplayObject() et getDisplayMessage().
     * Prépare les icônes des émotions avec ou sans les compteurs ($counts).
     *
     * @param Node    $object
     * @param boolean $counts
     * @return string
     */
    protected function _getObjectFlagEmotionsHTML(Node $object, bool $counts = false): string {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        // Vérifie si les émotions doivent être affichées.
        if (!$this->_configurationInstance->getOptionUntyped('displayEmotions')) {
            return '';
        }
        $result = '';

        $listEmotions = array(
            References::REFERENCE_NEBULE_OBJET_EMOTION_JOIE,
            References::REFERENCE_NEBULE_OBJET_EMOTION_CONFIANCE,
            References::REFERENCE_NEBULE_OBJET_EMOTION_PEUR,
            References::REFERENCE_NEBULE_OBJET_EMOTION_SURPRISE,
            References::REFERENCE_NEBULE_OBJET_EMOTION_TRISTESSE,
            References::REFERENCE_NEBULE_OBJET_EMOTION_DEGOUT,
            References::REFERENCE_NEBULE_OBJET_EMOTION_COLERE,
            References::REFERENCE_NEBULE_OBJET_EMOTION_INTERET,
        );
        $listEmotions0 = array(
            References::REFERENCE_NEBULE_OBJET_EMOTION_JOIE => Displays::REFERENCE_ICON_EMOTION_JOIE0,
            References::REFERENCE_NEBULE_OBJET_EMOTION_CONFIANCE => Displays::REFERENCE_ICON_EMOTION_CONFIANCE0,
            References::REFERENCE_NEBULE_OBJET_EMOTION_PEUR => Displays::REFERENCE_ICON_EMOTION_PEUR0,
            References::REFERENCE_NEBULE_OBJET_EMOTION_SURPRISE => Displays::REFERENCE_ICON_EMOTION_SURPRISE0,
            References::REFERENCE_NEBULE_OBJET_EMOTION_TRISTESSE => Displays::REFERENCE_ICON_EMOTION_TRISTESSE0,
            References::REFERENCE_NEBULE_OBJET_EMOTION_DEGOUT => Displays::REFERENCE_ICON_EMOTION_DEGOUT0,
            References::REFERENCE_NEBULE_OBJET_EMOTION_COLERE => Displays::REFERENCE_ICON_EMOTION_COLERE0,
            References::REFERENCE_NEBULE_OBJET_EMOTION_INTERET => Displays::REFERENCE_ICON_EMOTION_INTERET0,
        );
        $listEmotions1 = array(
            References::REFERENCE_NEBULE_OBJET_EMOTION_JOIE => Displays::REFERENCE_ICON_EMOTION_JOIE1,
            References::REFERENCE_NEBULE_OBJET_EMOTION_CONFIANCE => Displays::REFERENCE_ICON_EMOTION_CONFIANCE1,
            References::REFERENCE_NEBULE_OBJET_EMOTION_PEUR => Displays::REFERENCE_ICON_EMOTION_PEUR1,
            References::REFERENCE_NEBULE_OBJET_EMOTION_SURPRISE => Displays::REFERENCE_ICON_EMOTION_SURPRISE1,
            References::REFERENCE_NEBULE_OBJET_EMOTION_TRISTESSE => Displays::REFERENCE_ICON_EMOTION_TRISTESSE1,
            References::REFERENCE_NEBULE_OBJET_EMOTION_DEGOUT => Displays::REFERENCE_ICON_EMOTION_DEGOUT1,
            References::REFERENCE_NEBULE_OBJET_EMOTION_COLERE => Displays::REFERENCE_ICON_EMOTION_COLERE1,
            References::REFERENCE_NEBULE_OBJET_EMOTION_INTERET => Displays::REFERENCE_ICON_EMOTION_INTERET1,
        );

        // Résout le contexte des émotions : l'élément courant du module en
        // cours, sauf dans le module des objets où l'émotion est sans contexte.
        $context = $this->_displayInstance->getEmotionsContextOID();

        // Reprend les arguments d'affichage du module des objets s'ils sont présents :
        // dspgrp (ModuleObjects::COMMAND_DISPLAY_GROUPS) ;
        // dspdsc (ModuleObjects::COMMAND_DISPLAY_DESCRIPTION) ;
        // dscgrp (ModuleObjects::COMMAND_DESCRIPTION_GROUP).
        $moduleObjectsArgs = '';
        if ($this->getHaveInput('dspgrp')) {
            $moduleObjectsArgs .= '&dspgrp=1';
        }
        if ($this->getHaveInput('dspdsc')) {
            $moduleObjectsArgs .= '&dspdsc=1';
        }
        $descriptionGroup = $this->getFilterInput('dscgrp');
        if ($descriptionGroup !== ''
            && Node::checkNID($descriptionGroup)
        ) {
            $moduleObjectsArgs .= '&dscgrp=' . $descriptionGroup;
        }

        foreach ($listEmotions as $emotion) {
            // Génère la base du lien html pour revenir au bon endroit en toute situation.
            $httpLink = '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this->_applicationInstance->getDisplayInstance()->getCurrentDisplayMode()
                . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this->_applicationInstance->getDisplayInstance()->getCurrentDisplayView()
                . '&' . References::COMMAND_SELECT_OBJECT . '=' . $object->getID()
                . '&' . References::COMMAND_SELECT_ENTITY . '=' . $this->_entitiesInstance->getGhostEntityEID()
                . '&' . References::COMMAND_SELECT_GROUP . '=' . $this->_nebuleInstance->getCurrentGroupOID()
                . '&' . References::COMMAND_SELECT_CONVERSATION . '=' . $this->_nebuleInstance->getCurrentConversationOID()
                . $moduleObjectsArgs;

            // Préparation du lien : l>émotion>objet>[contexte].
            $nid1 = $this->getNidFromData($emotion);
            $nid2 = $object->getID();
            $nid3 = $context;

            // Détermine si l'émotion a été marquée par l'entité en cours
            // et retient le contexte du lien qui génère l'affichage.
            $listMyEmotion = $object->getMarkEmotionList($emotion, 'myself', $context);
            if (count($listMyEmotion) > 0) {
                $firstMyEmotion = reset($listMyEmotion);
                $nid3 = $firstMyEmotion->getParsed()['bl/rl/nid3'] ?? '';
                if ($nid3 === '0') {
                    $nid3 = '';
                }
                $req = 'x';
                $rid = $this->_cacheInstance->newNodeByType($listEmotions1[$emotion]);
            } else {
                $req = 'l';
                $rid = $this->_cacheInstance->newNodeByType($listEmotions0[$emotion]);
            }
            $link = $req . '>' . $nid1 . '>' . $nid2;
            if ($nid3 !== '') {
                $link .= '>' . $nid3;
            }
            $httpLink .= '&' . ActionsLinks::SIGN1 . '=' . $link . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand();
            $icon = $this->_displayInstance->convertReferenceImage($rid, $emotion, 'iconInlineDisplay');

            // Si connecté, l'icône est active.
            if ($this->_entitiesInstance->getConnectedEntityIsUnlocked()
                && $this->_configurationInstance->getOptionAsBoolean('permitWrite')
                && $this->_configurationInstance->getOptionAsBoolean('permitWriteLink')
            ) {
                $result .= $this->_displayInstance->convertHypertextLink($icon, $httpLink);
            } else {
                $result .= $icon;
            }

            // Détermine le nombre d'entités qui ont marqué cette émotion.
            if ($counts) {
                $count = $object->getMarkEmotionSize($emotion, 'all', $context);
                if ($count > 0) {
                    $result .= $count . ' ';
                }
            }
        }

        return $result;
    }

    public function setNID(?Node $nid): void {
        if ($nid === null) {
//            $this->_nebuleInstance->getMetrologyInstance()->addLog('set nid=null', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
            $this->_nid = null;
        } elseif ($nid->getID() !== '0') {
//            $this->_nebuleInstance->getMetrologyInstance()->addLog('set ' . get_class($nid) . ' nid=' . $nid->getID(), Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
            $this->_nid = $nid;
            $this->setType();
            $this->setName();
        }
    }

    public function setEnableColor(bool $enable = true): void { $this->_displayColor = $enable; }
    public function setEnableIcon(bool $enable = true): void { $this->_displayIcon = $enable; }
    public function setEnableIconApp(bool $enable = true): void { $this->_displayIconApp = $enable; }
    public function setEnableName(bool $enable = true): void { $this->_displayName = $enable; }
    public function setEnableNID(bool $enable = true): void { $this->_displayNID = $enable; }
    public function setEnableType(bool $enable = true): void { $this->_displayType = $enable; $this->setType(); }
    public function setEnableFlags(bool $enable = true): void { $this->_displayFlags = $enable; }
    public function setEnableFlagEmotions(bool $enable = true): void { $this->_displayFlagEmotions = $enable; }
    public function setEnableContent(bool $enable = true): void { $this->_displayContent = $enable; }
    public function setEnableActions(bool $enable = true): void // TODO rétrocompatibilité, en double de enableJS, à supprimer.
    {
        $this->_displayActions = $enable;
    }

    public function setActionsID(string $id = ''): void
    {
        if ($id === '') {
            $this->_actionsID = bin2hex($this->_nebuleInstance->getCryptoInstance()->getRandom(8, Crypto::RANDOM_PSEUDO));
        } else {
            $this->_actionsID = trim((string)htmlspecialchars($id));
        }

        if ($this->_actionsID !== '') {
            $this->_displayActions = true;
        }
    }

    public function setEnableLink(bool $enable = true): void { $this->_displayLink = $enable; }

    public function setEnableJS(bool $enable = true): void {
        if ($this->_configurationInstance->getOptionAsBoolean('permitJavaScript')) {
            $this->_displayJS = $enable;
        } else {
            $this->_displayJS = false;
        }
    }
    
    public function setType(string $type = ''): void {
        if ($this->_nid !== null && $type === '') {
            $this->_type = $this->_nid->getType($this->_social);
        } else {
            $this->_type = trim((string)htmlspecialchars($type));
        }
    }
    
    public function setName(string $name = ''): void {
        if ($name !== '') {
            $this->_name = trim((string)htmlspecialchars($name));
        } elseif ($this->_nid !== null) {
            if ($this->_displayIconApp) {
                $this->_name = $this->_nid->getName($this->_social);
            } else {
                $this->_name = $this->_nid->getFullName($this->_social);
            }
        }
    }

    public function setAppShortName(string $name): void {
        if ($name !== '') {
            $this->_appShortname = trim((string)htmlspecialchars($name));
        } elseif ($this->_nid !== null) {
            if ($this->_displayIconApp) {
                $this->_appShortname = $this->_nid->getSurname($this->_social);
            } else {
                $this->_appShortname = '';
            }
        }
    }

    public function setEnableRefs(bool $enable = true): void { $this->_displayRefs = $enable; }
    public function setRefs(array $refs): void { $this->_refs = $refs; }
    public function setEnableLink2Refs(bool $enable = true): void { $this->_displayLink2Refs = $enable; }
    public function setLink(string $link): void { $this->_link = trim((string)filter_var($link, FILTER_SANITIZE_URL)); }

    public function setEnableFlagProtection(bool $enable): void {
        if ($this->_configurationInstance->getOptionAsBoolean('permitProtectedObject')) {
            $this->_displayFlagProtection = $enable;
        }
        
        if ($enable) {
            $this->_flagProtectionIcon = $this->_displayInstance->getImageByReference($this->_cacheInstance->newNodeByType(Displays::REFERENCE_ICON_LINK_LK));
        }
    }

    public function setFlagProtection(bool $enable = true): void {
        $this->_flagProtection = $enable;
        $this->_flagProtectionForced = $enable;
        $this->_setFlagProtection();
    }

    protected function _setFlagProtection(): void {
        if ($this->_flagProtection) {
            $this->_flagProtectionText = '::display:object:flag:protected';
        } else {
            $this->_flagProtectionText = '::display:object:flag:unprotected';
        }
    }

    /**
     * Calcule le flag de protection depuis la marque de l'objet.
     * Sans effet si le flag d'affichage est coupé ou si l'appelant a
     * explicitement posé le flag par setFlagProtection().
     */
    protected function _setFlagProtectionFromMark(): void {
        if ($this->_displayFlagProtection
            && $this->_flagProtectionForced === null
        ) {
            $this->_flagProtection = $this->_nid->getMarkProtected();
            $this->_setFlagProtection();
        }
    }

    public function setFlagProtectionIcon(?Node $oid): void {
        if ($oid === null) {
//            $this->_nebuleInstance->getMetrologyInstance()->addLog('set nid=null', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
            $this->_flagProtectionIcon = null;
        } elseif ($oid->getID() !== '0' && $oid->checkPresent()) {
//            $this->_nebuleInstance->getMetrologyInstance()->addLog('set ' . get_class($oid) . ' oid=' . $oid->getID(), Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
            $this->_flagProtectionIcon = $oid;
        }
    }

    public function setFlagProtectionText(string $text): void { $this->_flagProtectionText = trim((string)htmlspecialchars($text)); }
    public function setFlagProtectionLink(string $link): void { $this->_flagProtectionLink = trim((string)filter_var($link, FILTER_SANITIZE_URL)); }

    public function setEnableFlagObfuscate(bool $enable = true): void {
        if ($this->_configurationInstance->getOptionAsBoolean('permitObfuscatedLink')) {
            $this->_displayFlagObfuscate = $enable;
        }

        if ($enable) {
            $this->_flagObfuscateIcon = $this->_displayInstance->getImageByReference($this->_cacheInstance->newNodeByType(Displays::REFERENCE_ICON_LINK_LC));
        }
    }

    public function setFlagObfuscate(bool $enable = true): void {
        $this->_flagObfuscate = $enable;
        $this->_setFlagObfuscate();
    }

    protected function _setFlagObfuscate(): void {
        if ($this->_flagObfuscate) {
            $this->_flagObfuscateText = '::display:object:flag:obfuscated';
        } else {
            $this->_flagObfuscateText = '::display:object:flag:unobfuscated';
        }
    }

    public function setFlagObfuscateIcon(?Node $oid): void {
        if ($oid === null) {
//            $this->_nebuleInstance->getMetrologyInstance()->addLog('set nid=null', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
            $this->_flagObfuscateIcon = null;
        } elseif ($oid->getID() !== '0' && $oid->checkPresent()) {
//            $this->_nebuleInstance->getMetrologyInstance()->addLog('set ' . get_class($oid) . ' oid=' . $oid->getID(), Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
            $this->_flagObfuscateIcon = $oid;
        }
    }

    public function setFlagObfuscateText(string $text): void {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('set obfuscate text ' . $text, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_flagObfuscateText = trim((string)htmlspecialchars($text));
    }

    public function setFlagObfuscateLink(string $link): void {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('set obfuscate link ' . $link, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_flagObfuscateLink = trim((string)filter_var($link, FILTER_SANITIZE_URL));
    }

    public function setEnableFlagUnlocked(bool $enable = true): void {
        $this->_displayFlagUnlocked = $enable;
        if ($enable) {
            $this->_flagUnlockedIcon = $this->_displayInstance->getImageByReference($this->_cacheInstance->newNodeByType(Displays::REFERENCE_ICON_KEY));
        }
    }

    public function setFlagUnlocked(bool $enable): void {
        $this->_flagUnlocked = $enable;
        $this->_setFlagUnlocked();
    }

    protected function _setFlagUnlocked(): void {
        if ($this->_flagUnlocked) {
            $this->_flagUnlockedText = '::display:object:flag:unlocked';
        } else {
            $this->_flagUnlockedText = '::display:object:flag:locked';
        }
    }

    public function setFlagUnlockedIcon(?Node $oid): void {
        if ($oid === null) {
//            $this->_nebuleInstance->getMetrologyInstance()->addLog('set nid=null', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
            $this->_flagUnlockedIcon = null;
        } elseif ($oid->getID() !== '0' && $oid->checkPresent()) {
//            $this->_nebuleInstance->getMetrologyInstance()->addLog('set ' . get_class($oid) . ' oid=' . $oid->getID(), Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
            $this->_flagUnlockedIcon = $oid;
        }
    }

    public function setFlagUnlockedText(string $text): void {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('set unlocked text ' . $text, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_flagUnlockedText = trim((string)htmlspecialchars($text));
    }

    public function setFlagUnlockedLink(string $link): void {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('set unlocked link ' . $link, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_flagUnlockedLink = trim((string)filter_var($link, FILTER_SANITIZE_URL));
    }

    public function setEnableFlagActivated(bool $enable = true): void {
        $this->_displayFlagActivated = $enable;
    }

    public function setActivated(bool $enable = true): void {
        $this->_flagActivated = $enable;
        $this->_setActivated();
    }

    protected function _setActivated(): void {
        if ($this->_flagActivated) {
            $this->_flagActivatedText = '::display:object:flag:activated';
        } else {
            $this->_flagActivatedText = '::display:object:flag:unactivated';
        }
    }
    
    public function setActivatedText(string $text): void { $this->_flagActivatedText = trim((string)htmlspecialchars($text)); }

    public function setEnableFlagForced(bool $enable = true): void {
        $this->_displayFlagForced = $enable;
    }

    public function setFlagForced(bool $enable = true): void {
        $this->_flagForced = $enable;
    }

    public function setEnableFlagState(bool $enable = true): void {
        $this->_displayFlagState = $enable;
        $this->_setFlagState();
    }

    public function setEnableFlagMarkDanger(bool $enable = true): void {
        $this->_displayFlagMarkDanger = $enable;
    }

    public function setFlagMarkDanger(bool $enable = true): void {
        $this->_flagMarkDanger = $enable;
    }

    protected function _setFlagMarkDanger(): void {
        if ($this->_nid !== null) {
            $this->_flagMarkDanger = $this->_nid->getMarkDanger();
        }
        $this->_flagMarkDangerIcon = $this->_displayInstance->getImageByReference($this->_cacheInstance->newNodeByType(Displays::REFERENCE_ICON_INFO_ERROR));
    }

    public function setEnableFlagMarkWarning(bool $enable = true): void {
        $this->_displayFlagMarkWarning = $enable;
    }

    public function setFlagMarkWarning(bool $enable = true): void {
        $this->_flagMarkWarning = $enable;
    }

    protected function _setFlagMarkWarning(): void {
        if ($this->_nid !== null) {
            $this->_flagMarkWarning = $this->_nid->getMarkWarning();
        }
        $this->_flagMarkWarningIcon = $this->_displayInstance->getImageByReference($this->_cacheInstance->newNodeByType(Displays::REFERENCE_ICON_INFO_WARN));
    }

    protected function _setFlagState(): void {
        if ($this->_nid === null) {
            $this->setFlagState('n');
        } elseif ($this->_nid->getMarkDanger()) {
            $this->setFlagState('e');
        } elseif ($this->_nid->getMarkWarning()) {
            $this->setFlagState('w');
        } elseif ($this->_nebuleInstance->getIsRID($this->_nid->getID())) {
            $this->setFlagState('r');
        } elseif ($this->_nid->checkPresent()) {
            $this->setFlagState('o');
        } else {
            $this->setFlagState('n');
        }
    }

    public function setFlagState(string $state): void {
        if ($state === 'e') {
            $this->_flagState = 'e';
            $this->_flagStateIcon = $this->_displayInstance->getImageByReference($this->_cacheInstance->newNodeByType(Displays::REFERENCE_ICON_INFO_ERROR));
            $this->_flagStateText = '::display:content:errorBan';
        } elseif ($state === 'w') {
            $this->_flagState = 'w';
            $this->_flagStateIcon = $this->_displayInstance->getImageByReference($this->_cacheInstance->newNodeByType(Displays::REFERENCE_ICON_INFO_WARN));
            $this->_flagStateText = '::display:content:warningTaggedWarning';
        } elseif ($state === 'r') {
            $this->_flagState = 'r';
            $this->_flagStateIcon = $this->_displayInstance->getImageByReference($this->_cacheInstance->newNodeByType(Displays::REFERENCE_ICON_INFO_WARN));
            $this->_flagStateText = '::display:content:notAnObject';
        } elseif ($state === 'o') {
            $this->_flagState = 'o';
            $this->_flagStateIcon = $this->_displayInstance->getImageByReference($this->_cacheInstance->newNodeByType(Displays::REFERENCE_ICON_INFO_OK));
            $this->_flagStateText = '::display:content:OK';
        } else {
            $this->_flagState = 'n';
            $this->_flagStateIcon = $this->_displayInstance->getImageByReference($this->_cacheInstance->newNodeByType(Displays::REFERENCE_ICON_INFO_ERROR));
            $this->_flagStateText = '::display:content:errorNotAvailable';
        }
    }

    public function setFlagStateText(string $text): void { $this->_flagStateText = trim((string)htmlspecialchars($text)); }

    public function setEnableStatus(bool $enable = true): void { $this->_displayStatus = $enable; }

    public function setStatus(string $status): void {
        if ($status === '') {
            $this->_status = $this->_translateInstance->getTranslate($this->_type);
        } else {
            $this->_status = $this->_translateInstance->getTranslate(trim((string)htmlspecialchars($status)));
        }
        
        if ($this->_status === '') {
                $this->_displayStatus = false;
        }
    }

    public function setFlagMessage(string $text): void {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('set flag message ' . $text, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_flagMessage = trim((string)htmlspecialchars($text));
    }

    public function setFlagMessageList(array $list): void {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('set flag message list', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        foreach ($list as $value) {
            $this->_flagMessageList[] = trim((string)htmlspecialchars($value));
        }
    }

    public function setFlagTargetObject(?Node $nid): void {
        if ($nid === null) {
//            $this->_nebuleInstance->getMetrologyInstance()->addLog('set nid=null', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
            $this->_flagTargetObject = null;
        } elseif ($nid->getID() !== '0') {
//            $this->_nebuleInstance->getMetrologyInstance()->addLog('set ' . get_class($nid) . ' nid=' . $nid->getID(), Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
            $this->_flagTargetObject = $nid;
        }
    }

    public function setEnableSelfHook(bool $enable = true): void {
        $this->_displaySelfHook = $enable;
        if ($enable) {
            $this->_setSelfHookName();
        }
    }

    protected function _setSelfHookName(): void {
        if ($this->_nid instanceof \Nebule\Library\Entity) {
            $this->_selfHookName = 'selfMenuEntity';
        } elseif ($this->_nid instanceof \Nebule\Library\Conversation) {
            $this->_selfHookName = 'selfMenuConversation';
        } elseif ($this->_nid instanceof \Nebule\Library\Group) {
            $this->_selfHookName = 'selfMenuGroup';
        } elseif ($this->_nid instanceof \Nebule\Library\Transaction) {
            $this->_selfHookName = 'selfMenuTransaction';
        } elseif ($this->_nid instanceof \Nebule\Library\Wallet) {
            $this->_selfHookName = 'selfMenuWallet';
        } elseif ($this->_nid instanceof \Nebule\Library\Token) {
            $this->_selfHookName = 'selfMenuToken';
        } elseif ($this->_nid instanceof \Nebule\Library\TokenPool) {
            $this->_selfHookName = 'selfMenuTokenPool';
        } elseif ($this->_nid instanceof \Nebule\Library\Currency) {
            $this->_selfHookName = 'selfMenuCurrency';
        } else {
            $this->_selfHookName = 'selfMenuObject';
        }
    }

    public function setSelfHookName(string $name): void { $this->_selfHookName = trim((string)htmlspecialchars($name)); }

    public function setEnableTypeHook(bool $enable = true): void {
        $this->_displayTypeHook = $enable;
        if ($enable) {
            $this->_setTypeHookName();
        }
    }

    protected function _setTypeHookName(): void {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions ' . $this->_nid, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_nid instanceof \Nebule\Library\Entity) {
            $this->_typeHookName = 'typeMenuEntity';
        } elseif ($this->_nid instanceof \Nebule\Library\Conversation) {
            $this->_typeHookName = 'typeMenuConversation';
        } elseif ($this->_nid instanceof \Nebule\Library\Group) {
            $this->_typeHookName = 'typeMenuGroup';
        } elseif ($this->_nid instanceof \Nebule\Library\Transaction) {
            $this->_typeHookName = 'typeMenuTransaction';
        } elseif ($this->_nid instanceof \Nebule\Library\Wallet) {
            $this->_typeHookName = 'typeMenuWallet';
        } elseif ($this->_nid instanceof \Nebule\Library\Token) {
            $this->_typeHookName = 'typeMenuToken';
        } elseif ($this->_nid instanceof \Nebule\Library\TokenPool) {
            $this->_typeHookName = 'typeMenuTokenPool';
        } elseif ($this->_nid instanceof \Nebule\Library\Currency) {
            $this->_typeHookName = 'typeMenuCurrency';
        } else {
            $this->_typeHookName = 'typeMenuObject';
        }
    }

    public function setTypeHookName(string $name): void { $this->_typeHookName = trim((string)htmlspecialchars($name)); }
    
    public function setSelfHookList(array $list): void { $this->_selfHookList = $list; }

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
.layoutObject { margin: 0; border: 0; background: none; display: inline-block; vertical-align: top; }
.objectDisplayTiny { font-size: 16px; }
.objectDisplaySmall { font-size: 32px; }
.objectDisplayMedium { font-size: 64px; }
.objectDisplayLarge { font-size: 128px; }
.objectDisplayFull { font-size: 256px; }

.objectTitle a:link, .objectTitle a:visited {
    font-weight: bold;
    text-decoration: none;
    color: #000000;
}

.objectTitle a:hover, .objectTitle a:active {
    font-weight: bold;
    text-decoration: underline;
    color: #000000;
}

.objectTitleTiny {
    height: 16px;
    font-size: 16px;
    border: 0;
}

.objectTitleSmall {
    height: 32px;
    font-size: 32px;
    border: 0;
}

.objectTitleMedium {
    height: 64px;
    font-size: 64px;
    border: 0;
}

.objectTitleLarge {
    height: 128px;
    font-size: 128px;
    border: 0;
}

.objectTitleFull {
    height: 256px;
    font-size: 256px;
    border: 0;
}

.objectTitleText {
    background: rgba(255, 255, 255, 0.5);
}

.objectTitleTinyText {
    height: 16px;
    background: none;
}

.objectTitleSmallText {
    height: 30px;
    text-align: left;
    padding: 1px 0 1px 1px;
    color: #000000;
}

.objectTitleMediumText {
    height: 58px;
    text-align: left;
    padding: 3px 0 3px 3px;
    color: #000000;
}

.objectTitleLargeText {
    height: 122px;
    text-align: left;
    padding: 3px 0 3px 3px;
    color: #000000;
}

.objectTitleFullText {
    height: 246px;
    text-align: left;
    padding: 5px 0 5px 5px;
    color: #000000;
}

.objectTitleTinyRefs {
    visibility: hidden;
}

.objectTitleTinyRefs img {
    visibility: hidden;
}

.objectTitleSmallRefs {
    height: 12px;
    line-height: 12px;
    overflow: hidden;
    white-space: nowrap;
    font-size: 9px;
}

.objectTitleSmallRefs img {
    height: 12px;
    width: 12px;
}

.objectTitleMediumRefs {
    height: 16px;
    line-height: 16px;
    overflow: hidden;
    white-space: nowrap;
    font-size: 12px;
}

.objectTitleMediumRefs img {
    height: 16px;
    width: 16px;
}

.objectTitleLargeRefs {
    height: 16px;
    line-height: 16px;
    overflow: hidden;
    white-space: nowrap;
    font-size: 12px;
}

.objectTitleLargeRefs img {
    height: 16px;
    width: 16px;
}

.objectTitleFullRefs {
    height: 32px;
    line-height: 32px;
    overflow: hidden;
    white-space: nowrap;
    font-size: 20px;
}

.objectTitleFullRefs img {
    height: 32px;
    width: 32px;
}

.objectTitleTinyName {
    height: 1rem;
    line-height: 1rem;
    font-size: 1rem;
}

.objectTitleSmallName {
    height: 16px;
    line-height: 16px;
    overflow: hidden;
    white-space: nowrap;
    font-size: 14px;
}

.objectTitleMediumName {
    height: 24px;
    line-height: 24px;
    overflow: hidden;
    white-space: nowrap;
    font-size: 20px;
}

.objectTitleLargeName {
    height: 32px;
    line-height: 32px;
    overflow: hidden;
    white-space: nowrap;
    font-size: 28px;
}

.objectTitleFullName {
    height: 64px;
    line-height: 64px;
    overflow: hidden;
    white-space: nowrap;
    font-size: 40px;
}

.objectTitleID {
    height: 16px;
    font-size: 10px;
    overflow: hidden;
}

.objectTitleTinyFlags {
    visibility: hidden;
}

.objectTitleTinyFlags img {
    visibility: hidden;
}

.objectTitleSmallFlags {
    visibility: hidden;
}

.objectTitleSmallFlags img {
    visibility: hidden;
}

.objectTitleMediumFlags {
    height: 16px;
    font-size: 16px;
}

.objectTitleMediumFlags img {
    height: 16px;
    width: 16px;
    margin: 0 1px 0 0;
    float: left;
}

.objectTitleLargeFlags {
    height: 16px;
    font-size: 16px;
}

.objectTitleLargeFlags img {
    height: 16px;
    width: 16px;
    margin: 0 2px 0 0;
    float: left;
}

.objectTitleFullFlags {
    height: 32px;
    font-size: 32px;
}

.objectTitleFullFlags img {
    height: 32px;
    width: 32px;
    margin: 0 4px 0 0;
    float: left;
}

.objectTitleIcons img {
    height: 1em;
    width: 1em;
    float: left;
}

.objectTitleIconsInline img {
    height: 1em;
    width: 1em;
}

.objectTitleText0 {
    margin-left: 0;
}

.objectTitleText1 {
    margin-left: 1em;
}

.objectTitleText2 {
    margin-left: 2em;
}

.objectTitleStatus {
    height: 1em;
    line-height: 1em;
    overflow: hidden;
    white-space: nowrap;
    font-weight: bold;
    text-align: right;
    padding-right: 2px;
}

.objectDisplayTinyShort {}
.objectDisplaySmallShort { width: 8em; }
.objectDisplayMediumShort { width: 6em; }
.objectDisplayLargeShort { width: 5em; }
.objectDisplayFullShort { width: 4em; }

.objectDisplayTinyLong, .objectDisplaySmallLong, .objectDisplayMediumLong, .objectDisplayLargeLong, .objectDisplayFullLong { width: 256px; }
@media screen and (min-width: 320px) { .objectDisplayTinyLong, .objectDisplaySmallLong, .objectDisplayMediumLong, .objectDisplayLargeLong, .objectDisplayFullLong { width: 310px; } }
@media screen and (min-width: 480px) { .objectDisplayTinyLong, .objectDisplaySmallLong, .objectDisplayMediumLong, .objectDisplayLargeLong, .objectDisplayFullLong { width: 470px; } }
@media screen and (min-width: 600px) { .objectDisplayTinyLong, .objectDisplaySmallLong, .objectDisplayMediumLong, .objectDisplayLargeLong, .objectDisplayFullLong { width: 590px; } }
@media screen and (min-width: 768px) { .objectDisplayTinyLong, .objectDisplaySmallLong, .objectDisplayMediumLong, .objectDisplayLargeLong, .objectDisplayFullLong { width: 758px; } }
@media screen and (min-width: 1024px) { .objectDisplayTinyLong, .objectDisplaySmallLong, .objectDisplayMediumLong, .objectDisplayLargeLong, .objectDisplayFullLong { width: 1014px; } }
@media screen and (min-width: 1200px) { .objectDisplayTinyLong, .objectDisplaySmallLong, .objectDisplayMediumLong, .objectDisplayLargeLong, .objectDisplayFullLong { width: 1190px; } }
@media screen and (min-width: 1600px) { .objectDisplayTinyLong, .objectDisplaySmallLong, .objectDisplayMediumLong, .objectDisplayLargeLong, .objectDisplayFullLong { width: 1590px; } }
@media screen and (min-width: 1920px) { .objectDisplayTinyLong, .objectDisplaySmallLong, .objectDisplayMediumLong, .objectDisplayLargeLong, .objectDisplayFullLong { width: 1910px; } }
@media screen and (min-width: 2048px) { .objectDisplayTinyLong, .objectDisplaySmallLong, .objectDisplayMediumLong, .objectDisplayLargeLong, .objectDisplayFullLong { width: 2038px; } }
@media screen and (min-width: 2400px) { .objectDisplayTinyLong, .objectDisplaySmallLong, .objectDisplayMediumLong, .objectDisplayLargeLong, .objectDisplayFullLong { width: 2390px; } }
@media screen and (min-width: 3840px) { .objectDisplayTinyLong, .objectDisplaySmallLong, .objectDisplayMediumLong, .objectDisplayLargeLong, .objectDisplayFullLong { width: 3830px; } }
@media screen and (min-width: 4096px) { .objectDisplayTinyLong, .objectDisplaySmallLong, .objectDisplayMediumLong, .objectDisplayLargeLong, .objectDisplayFullLong { width: 4086px; } }

.objectFlagOn {
    background: #00ff20;
}

.objectTitleMenuContentLayout {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.33);
    z-index: 100;
    display: none;
    font-size: 0;
}

.objectTitleMenuContent {
    position: fixed;
    top: 10%;
    left: 10%;
    width: 80%;
    background: rgba(240, 240, 240, 0.5);
    padding: 16px;
}

.objectTitleMenuContent .objectTitleTinyLong, .objectTitleMenuContent .objectTitleSmallLong, .objectTitleMenuContent .objectTitleMediumLong, .objectTitleMenuContent .objectTitleLargeLong, .objectTitleMenuContent .objectTitleFullLong {
    width: 100%;
}

.objectTitleMenuContent .objectTitleText {
    background: rgba(255, 255, 255, 0.66);
}

.objectTitleMenuContentIcons {
    height: 64px;
    width: 128px;
}

.objectTitleMenuContentIcons img {
    height: 64px;
    width: 64px;
}

.objectMenuContent {
    background: rgba(255, 255, 255, 0.2);
    padding-top: 4px;
}

.objectMenuContentMsg {
    background-origin: border-box;
    font-size: 14px;
    text-align: left;
    margin-top: 1px;
    width: 100%;
    overflow: hidden;
    white-space: normal;
    min-height: 16px;
}

.objectMenuContentMsg img {
    height: 16px;
    width: 16px;
    margin: 0 2px 0 0;
    float: left;
}

.objectMenuContentMsgOK {
    background: #103020;
    color: #ffffff;
}

.objectMenuContentMsgWarn {
    background: #ffe080;
    color: #ff8000;
}

.objectMenuContentMsgError {
    background: #ffa0a0;
    color: #ff0000;
    font-family: monospace;
}

.objectMenuContentMsgInfo {
    background: rgba(0, 0, 0, 0.4);
    color: #ffffff;
}

.objectMenuContentMsgID {
    background: rgba(255, 255, 255, 0.4);
    color: #000000;
    font-family: monospace;
    font-size: 9px;
    overflow: hidden;
    white-space: nowrap;
    min-height: 4px;
}

.objectMenuContentMsgEmotions {
    background: rgba(255, 255, 255, 0.1);
    color: #000000;
    text-align: center;
    min-height: 24px;
}

.objectMenuContentMsgEmotions img {
    height: 24px;
    width: 24px;
    margin: 0 1px 0 3px;
    float: none;
}

.objectMenuContentMsgtargetObject {
    background: rgba(0, 0, 0, 0.4);
    font-size: 12px;
    color: #ffffff;
    white-space: nowrap;
}

.objectMenuContentMsgtargetObject img {
    height: 16px;
    width: 16px;
    margin: 0;
    float: none;
}

.objectMenuContentMsgtargetObject a:link, .objectMenuContentMsgtargetObject a:visited {
    font-weight: bold;
    text-decoration: none;
    color: #ffffff;
}

.objectMenuContentMsgtargetObject a:hover, .objectMenuContentMsgtargetObject a:active {
    font-weight: bold;
    text-decoration: underline;
    color: #ffffff;
}

.objectMenuContentActions {
    margin: 1px 0 0 0;
    min-height: 32px;
    padding-top: 5px;
    background: rgba(255, 255, 255, 0.2);
}

.objectMenuContentActionsTinyShort {
}

.objectMenuContentActionsSmallShort {
    width: 256px;
}

.objectMenuContentActionsMediumShort {
    width: 384px;
}

.objectMenuContentActionsLargeShort {
    width: 640px;
}

.objectMenuContentActionsFullShort {
    width: 1024px;
}

.objectMenuContentActionsTinyLong, .objectMenuContentActionsSmallLong, .objectMenuContentActionsMediumLong, .objectMenuContentActionsLargeLong, .objectMenuContentActionsFullLong {
    width: 100%;
}

.objectMenuContentAction {
    height: 64px;
    display: inline-block;
    margin-top: 5px;
    margin-left: 5px;
    text-align: left;
}

/* Correction à vérifier */
.objectMenuContentActionNoJS {
    height: 32px;
    display: inline-block;
    margin-bottom: 1px;
    text-align: left;
}

.objectMenuContentActionTinyShort {
}

.objectMenuContentActionSmallShort {
    width: 256px;
}

.objectMenuContentActionMediumShort {
    width: 384px;
}

.objectMenuContentActionLargeShort {
    width: 210px;
    margin-right: 5px;
}

.objectMenuContentActionFullShort {
    width: 251px;
    margin-right: 5px;
}

.objectMenuContentActionTinyLong, .objectMenuContentActionSmallLong, .objectMenuContentActionMediumLong, .objectMenuContentActionLargeLong, .objectMenuContentActionFullLong {
    width: 251px;
}

.objectMenuContentActionSelf {
    background: rgba(255, 255, 255, 0.5);
    color: #000000;
}

.objectMenuContentActionSelf a:link, .objectMenuContentActionSelf a:visited {
    font-weight: bold;
    text-decoration: none;
    color: #000000;
}

.objectMenuContentActionSelf a:hover, .objectMenuContentActionSelf a:active {
    font-weight: bold;
    text-decoration: underline;
    color: #000000;
}

.objectMenuContentActionType {
    background: rgba(0, 0, 0, 0.66);
    color: #ffffff;
}

.objectMenuContentActionType a:link, .objectMenuContentActionType a:visited {
    font-weight: bold;
    text-decoration: none;
    color: #ffffff;
}

.objectMenuContentActionType a:hover, .objectMenuContentActionType a:active {
    font-weight: bold;
    text-decoration: underline;
    color: #ffffff;
}

.objectMenuContentAction-icon, .objectMenuContentAction-iconNoJS {
    float: left;
    margin-right: 5px;
}

.objectMenuContentAction-icon img {
    height: 64px;
    width: 64px;
}

.objectMenuContentAction-iconNoJS img {
    height: 32px;
    width: 32px;
}

.objectMenuContentAction-modname p {
    font-size: 0.7rem;
    font-style: italic;
    font-weight: normal;
    overflow: hidden;
    white-space: nowrap;
    margin: 0;
}

.objectMenuContentAction-title p {
    font-size: 1.1rem;
    font-weight: bold;
    overflow: hidden;
    white-space: nowrap;
    margin: 0;
}

.objectMenuContentAction-text p {
    font-size: 0.8rem;
    font-weight: normal;
    overflow: hidden;
    white-space: nowrap;
    margin: 0;
}

.objectMenuContentAction-close {
    height: 1px;
    clear: both;
}

        <?php
    }
}
