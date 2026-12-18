<?php
declare(strict_types=1);
namespace Nebule\Library;

/**
* Classe Modules
*
* @author Projet nebule
* @license GNU GPLv3
* @copyright Projet nebule
* @link www.nebule.org
*/
abstract class ModuleTranslates implements ModuleTranslateInterface {
    public const string MODULE_TYPE = 'Traduction';
    public const string MODULE_LANGUAGE = '/';
    public const string MODULE_NAME = 'None';
    public const string MODULE_MENU_NAME = 'None';
    public const string MODULE_DESCRIPTION = 'Description';
    public const string MODULE_VERSION = '020261129';
    public const string MODULE_AUTHOR = 'Projet nebule';
    public const string MODULE_LICENCE = '(c) GLPv3 nebule 2013-2026';
    public const string MODULE_LOGO = '47e168b254f2dfd0a4414a0b96f853eed3df0315aecb8c9e8e505fa5d0df0e9c.sha2.256';
    public const string MODULE_INTERFACE = '3.0';
    
    protected ?Applications $_applicationInstance = null;

    public function __construct(nebule $nebuleInstance) {}

    public function __destruct() { return true; }
    public function __toString(): string { return self::MODULE_TYPE; }
}