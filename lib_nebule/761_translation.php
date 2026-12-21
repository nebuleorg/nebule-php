<?php
declare(strict_types=1);
namespace Nebule\Library;

use Nebule\Application\Autent\Application;
use Nebule\Application\Autent\Translate;

/**
 * Classe Traductions
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
abstract class Translates extends Functions
{
    public const string DEFAULT_COMMAND_LANGUAGE = 'lang';
    public const string DEFAULT_LANGUAGE = 'en-en';
    public const string MODULE_LOGO = '25a0ea1b1d88d7a659ff0fa3d1b70d0cf7ae788023f897da845b1ce8d1cc7e00.sha2.256';
    public const string MODULE_NAME = '/';
    public CONST array TRANSLATE_TABLE = [
        'en-en' => [
            '::Welcome' => 'Welcome',
            '::INFO' => 'Information',
            '::OK' => 'OK',
            '::INFORMATION' => 'Message',
            '::WARN' => 'WARNING!',
            '::ERROR' => 'ERROR!',
            '::RESCUE' => 'Rescue mode!',
            '::GO' => 'Continue',
            '::BACK' => 'Go back',
            '::SecurityChecks' => 'Security checks',
            '::icon:DEFAULT_ICON_LO' => 'Object',
            '::HtmlHeadDescription' => 'Client web page sylabe for nebule.',
            '::Experimental' => '[Experimental]',
            '::Developpement' => '[Under developpement]',
            '::help' => 'Help',
            '::IDprivateKey' => 'Private ID',
            '::IDpublicKey' => 'Public ID',
            '::privateKey' => 'Private key',
            '::Password' => 'Password',
            '::Switch' => 'Switching',
            '::Query' => 'Query',
            '::node' => 'node',
            '::group' => 'group',
            '::entity' => 'entity',
            '::location' => 'location',
            '::conversation' => 'conversation',
            '::currency' => 'currency',
            '::tokenpool' => 'token pool',
            '::token' => 'token',
            '::wallet' => 'wallet',
            '::display:content:errorBan' => "This object is banned, it can't be displayed!",
            '::display:content:warningTaggedWarning' => "This object is marked as dangerous, be carfull with it's content!",
            '::display:content:ObjectProtected' => "This object is marked as protected!",
            '::display:content:warningObjectProtected' => "This object is marked as protected, be careful when it's content is displayed in public!",
            '::display:content:OK' => 'The object content is valid.',
            '::display:content:warningTooBig' => "This object is too big, it's content have not been checked!",
            '::display:content:errorNotDisplayable' => "This object can't be displayed!",
            '::display:content:errorNotAvailable' => "This object is not available, it can't be displayed!",
            '::display:content:notAnObject' => 'This reference object do not have content.',
            '::display:content:ObjectHaveUpdate' => 'This object have been updated to:',
            '::display:content:Activated' => 'This object is activated.',
            '::display:content:NotActivated' => 'This object is not activated.',
            '::display:link:OK' => 'This link is valid.',
            '::display:link:errorInvalid' => 'This link is invalid!',
            '::warn_ServNotPermitWrite' => 'This server do not permit modifications.',
            '::warn_flushSessionAndCache' => 'All datas of this connexion have been flushed.',
            '::err_NotPermit' => 'Non autorisé sur ce serveur !',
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
            '::info_OnlySignedLinks' => 'Only signed links!',
            '::info_OnlyLinksFromCodeMaster' => 'Only links signed by the code master!',
            '::display:object:flag:protected' => 'This object is protected.',
            '::display:object:flag:unprotected' => 'This object is not protected.',
            '::display:object:flag:obfuscated' => 'This object is obfuscated.',
            '::display:object:flag:unobfuscated' => 'This object is not obfuscated.',
            '::display:object:flag:locked' => 'This entity is locked.',
            '::display:object:flag:unlocked' => 'This entity is unlocked.',
            '::display:object:flag:activated' => 'This object is activated.',
            '::display:object:flag:unactivated' => 'This object is not activated.',
            '::display:object:flag:forced' => 'This object is forced.',
            '::display:object:flag:unforced' => 'This object is not forced.',
            '::list:empty' => 'Empty list',
            '::yes' => 'Yes',
            '::no' => 'No',
            '::lock' => 'Locking',
            '::unlock' => 'Unlocking',
            '::connexion' => 'Connection',
            '::logout' => 'Disconnecting',
            '::selfLogout' => 'Disconnecting myself',
            '::flush' => 'Disconnecting all',
            '::return' => 'Return to application',
            '::err_NoPrivKey' => 'No private key!',
            '::entity:locked' => 'Entity locked. Unlock?',
            '::entity:unlocked' => 'Entity unlocked. Lock?',
            '::allApplications' => 'Bootstrap and applications',
            '::previousPage' => 'Previous page',
            '::nextPage' => 'Next page',
            '::page%s%s%s%s%s' => 'Page %s/%s (%s-%s on %s)',
        ],
    ];

    protected bool $_useModules = false;
    protected ?ApplicationModules $_applicationModulesInstance = null;
    protected string $_currentLanguage = '';
    protected string $_currentLanguageIcon = '';
    protected string $_defaultLanguage = '';
    protected array $_languageList = array();
    //protected ?\Nebule\Library\ModuleTranslates $_currentLanguageInstance = null;
    //protected ?\Nebule\Library\ModuleTranslates $_defaultLanguageInstance = null;
    protected $_currentLanguageInstance = null;
    protected $_defaultLanguageInstance = null;

    public function __toString() { return 'Traduction'; }
    public function __sleep() { return array(); } // TODO do not cache



    protected function _initialisation(): void {
        $this->_metrologyInstance->addLog('initialisation translate', Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'c845beb4');
        $this->_applicationModulesInstance = $this->_applicationInstance->getApplicationModulesInstance();

        $this->_findDefaultLanguage();
        $this->_findLanguages();
        $this->_findCurrentLanguage();
    }



    protected function _findDefaultLanguage(): void {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_defaultLanguage = self::DEFAULT_LANGUAGE;

        if ($this->_applicationInstance::USE_MODULES && $this->_applicationInstance::USE_MODULES_TRANSLATE) {
            foreach ($this->_applicationModulesInstance->getModulesTranslateListName() as $module) {
                //$this->_metrologyInstance->addLog('compare module language ' . $module::MODULE_LANGUAGE . ' to default ' . $this->_defaultLanguage, Metrology::LOG_LEVEL_DEVELOP, __METHOD__, '0bcdaa0d');
                if ($module::MODULE_LANGUAGE == $this->_defaultLanguage) {
                    //$this->_metrologyInstance->addLog('find module language ' . $module::MODULE_LANGUAGE, Metrology::LOG_LEVEL_DEVELOP, __METHOD__, '6bcf2c7e');
                    $this->_defaultLanguageInstance = $module;
                }
            }
        }
        $this->_metrologyInstance->addLog('find default language : ' . $this->_defaultLanguage, Metrology::LOG_LEVEL_DEBUG, __METHOD__, '376c6fa5');
    }


    protected function _findLanguages(): void {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_applicationInstance::USE_MODULES && $this->_applicationInstance::USE_MODULES_TRANSLATE) { // FIXME find nothing
            foreach ($this->_applicationModulesInstance->getModulesTranslateListName() as $module) {
                $this->_languageList[$module::MODULE_LANGUAGE] = $module::MODULE_LANGUAGE;
                //$this->_applicationModulesInstance->getModulesTranslateListName()[$module::MODULE_LANGUAGE]; // FIXME
                $this->_metrologyInstance->addLog('find new language : ' . $module::MODULE_LANGUAGE, Metrology::LOG_LEVEL_DEVELOP, __METHOD__, '7e21187d');
            }
        } else
            $this->_languageList = array(self::DEFAULT_LANGUAGE);
    }



    protected function _findCurrentLanguage(): void {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $arg_lang = $this->getFilterInput(Displays::COMMAND_DISPLAY_LANG, FILTER_FLAG_ENCODE_LOW);
        $ok_lang = '';
        if ($arg_lang == ''
            || strlen($arg_lang) != 5
            || substr($arg_lang, 2, 1) != '-'
        ) {
            $arg_lang = '';
        }
        foreach ($this->_languageList as $lang) {
            if ($arg_lang == $lang) {
                $ok_lang = $arg_lang;
            }
        }
        if ($ok_lang != '') {
            $this->_setLanguage($arg_lang);
        } else {
            $cache = $this->_sessionInstance->getSessionStoreAsString('DisplayLanguage');
            if ($cache != '') {
                $this->_currentLanguage = $cache;
            } else {
                $this->_setLanguage($this->_defaultLanguage);
            }
        }
        $this->_metrologyInstance->addLog('current language : ' . $this->_currentLanguage, Metrology::LOG_LEVEL_DEVELOP, __METHOD__, '0edc11b2');
    }

    protected function _setLanguage(string $lang): void {
        $this->_currentLanguage = $lang;
        // $this->_applicationInstance->getClassName() . 'DisplayLanguage'
        $this->_sessionInstance->setSessionStoreAsString('DisplayLanguage', $lang);
    }



    public function getLanguageList(): array { return $this->_languageList; }
    public function getDefaultLanguage(): string { return $this->_defaultLanguage; }
    public function getCurrentLanguage(): string { return $this->_currentLanguage; }
    public function getCurrentLanguageIcon(): string { return $this->_currentLanguageIcon; }
    public function getLanguageModuleList(): array { return $this->_applicationModulesInstance->getModulesTranslateListName(); }



    public function getTranslate(string $text, string $lang = ''): string {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        //$this->_nebuleInstance->getMetrologyInstance()->addLog('ask translate (' . $lang .  ') : ' . strtok(substr($text, 0, 100), "\n"), Metrology::LOG_LEVEL_DEBUG, __METHOD__, '00000000');

        if ($lang === '') {
            $lang = $this->_currentLanguage;
        }

        if (str_starts_with($text, '<')) {
            return $text;
        }

        $classAppTranslate = $this->_applicationInstance->getNamespace() . '\\' . 'Translate';

        if (isset(Translates::TRANSLATE_TABLE[$lang][$text])) {
            return Translates::TRANSLATE_TABLE[$lang][$text];
        }
        if (is_a($this->_applicationModulesInstance->getCurrentModuleInstance(), '\Nebule\Library\Module')
            && isset($this->_applicationModulesInstance->getCurrentModuleInstance()::TRANSLATE_TABLE[$lang][$text])
        ) {
            return $this->_applicationModulesInstance->getCurrentModuleInstance()::TRANSLATE_TABLE[$lang][$text];
        }

        foreach ($this->_applicationModulesInstance->getModulesTranslateListName() as $module) {
            if (isset($module::TRANSLATE_TABLE[$lang][$text])) {
                return $module::TRANSLATE_TABLE[$lang][$text];
            }
        }
        foreach ($this->_applicationModulesInstance->getModulesListInstances() as $instance) {
            if (isset($instance::TRANSLATE_TABLE[$lang][$text])) {
                return $instance::TRANSLATE_TABLE[$lang][$text];
            }
        }

        if (isset(Translates::TRANSLATE_TABLE[self::DEFAULT_LANGUAGE][$text])) {
            return Translates::TRANSLATE_TABLE[self::DEFAULT_LANGUAGE][$text];
        }
        if (isset($classAppTranslate::TRANSLATE_TABLE[self::DEFAULT_LANGUAGE][$text])) {
            return $classAppTranslate::TRANSLATE_TABLE[self::DEFAULT_LANGUAGE][$text];
        }
        if (is_a($this->_applicationModulesInstance->getCurrentModuleInstance(), '\Nebule\Library\Module')
            && isset($this->_applicationModulesInstance->getCurrentModuleInstance()::TRANSLATE_TABLE[self::DEFAULT_LANGUAGE][$text])
        ) {
            return $this->_applicationModulesInstance->getCurrentModuleInstance()::TRANSLATE_TABLE[self::DEFAULT_LANGUAGE][$text];
        }

        foreach ($this->_applicationModulesInstance->getModulesTranslateListName() as $module) {
            if (isset($module::TRANSLATE_TABLE[self::DEFAULT_LANGUAGE][$text])) {
                return $module::TRANSLATE_TABLE[self::DEFAULT_LANGUAGE][$text];
            }
        }
        foreach ($this->_applicationModulesInstance->getModulesListInstances() as $instance) {
            if (isset($instance::TRANSLATE_TABLE[self::DEFAULT_LANGUAGE][$text])) {
                return $instance::TRANSLATE_TABLE[self::DEFAULT_LANGUAGE][$text];
            }
        }

        $this->_metrologyInstance->addLog('no translate, keep same value : ' . strtok(substr($text, 0, 100), "\n"), Metrology::LOG_LEVEL_DEBUG, __METHOD__, '74bd1f3a');
        return $text;
    }

    private function _getTranslateFromModules(string $text, string $lang): string {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        //$this->_nebuleInstance->getMetrologyInstance()->addLog('ask translate (' . $lang .  ') : ' . strtok(substr($text, 0, 100), "\n"), Metrology::LOG_LEVEL_DEBUG, __METHOD__, '00000000');
        $result = '';
        foreach ($this->_applicationModulesInstance->getModulesTranslateListName() as $module) {
            if ($module::MODULE_LANGUAGE === $lang && isset($module::TRANSLATE_TABLE[$lang][$text])) {
                $result = $module::TRANSLATE_TABLE[$lang][$text];
                //$this->_metrologyInstance->addLog('find translate : ' . strtok(substr($result, 0, 100), "\n"), Metrology::LOG_LEVEL_DEBUG, __METHOD__, '65349a7b');
            }
        }
        return $result;
    }
}
