<?php
declare(strict_types=1);
namespace Nebule\Library;

interface ModuleInterface {
    public function __construct(nebule $nebuleInstance);
    public function __toString(): string;

    public function getClassName(): string;
    public function getHookList(string $hookName, ?Node $instance = null): array;
    public function displayModule(): void;
}

Interface ModuleTranslateInterface {
    public function __construct(nebule $nebuleInstance);
    public function __destruct();
    public function __toString(): string;
}



abstract class HelpModules {
    static public function echoDocumentationTitles(): void
    {
        ?>

        <li><a href="#oam">OAM / Module</a>
            <ul>
                <li><a href="#oamn">OAMN / Nommage</a></li>
                <li><a href="#oamp">OAMP / Protection</a></li>
                <li><a href="#oamd">OAMD / Dissimulation</a></li>
                <li><a href="#oaml">OAML / Liens</a></li>
                <li><a href="#oamc">OAMC / Création</a></li>
                <li><a href="#oamu">OAMU / Mise à Jour</a></li>
                <li><a href="#oams">OAMS / Stockage</a></li>
                <li><a href="#oamt">OAMT / Transfert</a></li>
                <li><a href="#oamr">OAMR / Réservation et références</a></li>
            </ul>
        </li>

        <?php
    }

    static public function echoDocumentationCore(): void
    {
        ?>

        <?php Displays::docDispTitle(3, 'oam', 'Module'); ?>
        <p>Le module est une classe enfant de la classe <i>Module</i>. Cela permet d'étendre les fonctionnalités d'une
            application. Un module peut être par défaut présent dans une application, c'est-à-dire présent dans l'objet
            de l'application. Dans ce cas son nom doit être présent dans la liste des modules intégrés à l'application.
        </p>
        <p>Il y a plusieurs types de modules dans une application :</p>
        <ul>
            <li>Le type interne (internal) correspond aux modules intégrés dans l'objet de l'application.</li>
            <li>Le type externe (external) correspond aux modules non intégrés dans l'objet de l'application. Ils sont
                détectés par des liens dédiés et chargés puis instanciés par l'application.</li>
            <li>Le type traduction (translate) correspond aux modules externes à l'application et dédiés à la
                traduction, mais avec des capacités réduites.</li>
        </ul>
        <p>Pour qu'une application puisse utiliser des modules, elle doit permettre l'utilisation des modules. De façon
            globale, des options permettent d'utiliser des modules ou non, elles sont prioritaires sur le choix des
            applications.</p>
        <p>Pour activer les modules, internes et/ou externes, dans la classe <i>Application</i> d'une application, il
            faut positionner la constante <b>USE_MODULES = true</b>. L'option <i>permitApplicationModules</i> doit être
            à true. Les modules internes sont intégrés par défaut dans l'objet d'une application. Pour être utilisé, ils
            doivent tous être déclarés dans la constante <b>LIST_MODULES_INTERNAL</b> sous forme d'une liste.</p>
        <p>Les modules externes peuvent être pris en compte via le lien des modules si la constante
            <b>USE_MODULES_EXTERNAL = true</b> en plus de la <b>USE_MODULES = true</b>. Les options
            <i>permitApplicationModules</i> et <i>permitApplicationModulesExternal</i> doivent être à true.</p>
        <p>Les modules externes de traduction peuvent être pris en compte via le lien des modules si la constante
            <b>USE_MODULES_TRANSLATE = true</b> en plus de la <b>USE_MODULES = true</b>. Ces modules n'exécutent aucune
            fonctionnalité et exposent uniquement un tableau avec des traductions. Les options <i>permitApplicationModules</i>
            et <i>permitApplicationModulesTranslate</i> doivent être à true.</p>
        <p>Chaque module déclare ses constantes :</p>
        <ul>
            <li><code>MODULE_TYPE</code> : le type, <code>Model</code>, <code>Application</code> ou
                <code>Traduction</code> ;</li>
            <li><code>MODULE_NAME</code>, <code>MODULE_MENU_NAME</code> et <code>MODULE_DESCRIPTION</code> :
                le nom, le nom au menu et la description ;</li>
            <li><code>MODULE_COMMAND_NAME</code>, <code>MODULE_DEFAULT_VIEW</code> et
                <code>MODULE_REGISTERED_VIEWS</code> : la commande qui sélectionne le module, la vue par
                défaut et les vues enregistrées ;</li>
            <li><code>MODULE_AUTHOR</code>, <code>MODULE_VERSION</code>, <code>MODULE_LICENCE</code>,
                <code>MODULE_LOGO</code> et <code>MODULE_HELP</code> : l'auteur, la version, la licence, le
                logo et l'aide.</li>
        </ul>
        <p>Le module courant est sélectionné par le mode d'affichage : quand la commande de mode d'affichage
            vaut <code>MODULE_COMMAND_NAME</code>, c'est ce module qui est rendu. Le chargement et
            l'instanciation des modules sont gérés par la classe <i>ApplicationModules</i>, instanciée par
            chaque application.</p>

        <?php Displays::docDispTitle(4, 'oamn', 'Nommage'); ?>
        <p>Un module applicatif est une classe enfant de la classe <i>Module</i> qui implémente l'interface
            <i>ModuleInterface</i>. Son nom de classe doit commencer par <b>Module</b>. Elle est définie dans l'espace
            de nom de l'application et le nom de la classe doit être présent dans la liste <b>LIST_MODULES_INTERNAL</b>
            pour être chargée comme module interne.</p>
        <p>Un module de traduction est une classe enfant de la classe <i>ModuleTranslates</i> qui implémente l'interface
            <i>ModuleTranslateInterface</i>. Son nom de classe doit commencer par <b>ModuleTranslate</b>.</p>

        <?php Displays::docDispTitle(4, 'oamp', 'Protection'); ?>
        <p style="color: red; font-weight: bold">A revoir...</p>
        <p>Un module externe est du code inclus et exécuté : sa protection repose sur le contrôle des liens
            qui le désignent et sur le type de son objet de code, <code>application/x-httpd-php</code>, le
            tout signé d'une autorité locale (cf <a href="#oail">OAIL</a>). Les options
            <i>permitApplicationModules</i>, <i>permitApplicationModulesExternal</i> et
            <i>permitApplicationModulesTranslate</i> contrôlent globalement l'usage des modules, au-dessus
            des choix des applications.</p>
        <p>A faire : le lien d'activation d'un module externe n'est pas vérifié au chargement, et le
            contenu de l'objet de code n'est pas vérifié avant inclusion.</p>

        <?php Displays::docDispTitle(4, 'oamd', 'Dissimulation'); ?>
        <p style="color: red; font-weight: bold">A revoir...</p>
        <p>Un module n'a pas de contenu à dissimuler. La dissimulation est un mécanisme porté par les liens,
            global à tous les liens (cf <a href="#lsd">LSD</a>). Pour un module externe, elle porte sur les
            liens de son objet de référence : dissimulés, le module n'est plus trouvé par l'application.</p>

        <?php Displays::docDispTitle(4, 'oaml', 'Liens'); ?>
        <p>Un module interne n'a pas de liens : il est déclaré dans la constante
            <code>LIST_MODULES_INTERNAL</code> de l'application et présent dans son code.</p>
        <p>Un module externe est décrit par des liens, dans la continuité des applications d'interface
            (cf <a href="#oail">OAIL</a>) :</p>
        <ul>
            <li>enregistrement : <code>l > {RID modules} > {RID module} > {RID propriété modules}</code> ;</li>
            <li>code : <code>l > {RID module} > {OID code} > {RID propriété modules}</code> ;</li>
            <li>activation : <code>f > {RID module} > {RID modules actifs} > {RID module}</code>, signé
                d'une autorité locale.</li>
        </ul>
        <p>Pour un module de traduction, la propriété d'enregistrement et de code est
            <i>RID propriété modules de traduction</i>. Les références sont listées en
            <a href="#oamr">OAMR</a>.</p>

        <?php Displays::docDispTitle(4, 'oamc', 'Création'); ?>
        <p>Un module est une classe enfant de la classe <i>Module</i> ou de la classe <i>ModuleTranslates</i>.</p>
        <p>Les modules sont chargés par la classe <i>ApplicationModules</i> instanciée par la classe <i>Applications</i>
            dont héritent toutes les applications. </p>
        <p>Un module interne s'écrit dans l'espace de nom de l'application : sa classe est déclarée dans
            <code>LIST_MODULES_INTERNAL</code> et son code est présent dans le code de l'application. Pas
            de lien à générer.</p>
        <p>Un module externe suit le chemin d'une application d'interface : générer un objet de référence
            pour le module, nébuliser son code comme objet, puis poser les liens d'enregistrement, de code
            et d'activation décrits en <a href="#oaml">OAML</a>, signés d'une autorité locale.</p>

        <?php Displays::docDispTitle(4, 'oamu', 'Mise à Jour'); ?>
        <p>La mise à jour d'un module externe suit le même chemin que celle d'une application d'interface :
            le nouveau code est nébulisé comme nouvel objet, puis déclaré par un nouveau lien de code sur
            l'objet de référence du module (cf <a href="#oaml">OAML</a>). Au chargement, l'objet de code
            retenu par le filtrage social est inclus ; son type doit être
            <code>application/x-httpd-php</code> et son contenu présent.</p>
        <p>A faire : le contenu du nouvel objet de code n'est pas vérifié avant inclusion (cf
            <a href="#oamp">OAMP</a>).</p>

        <?php Displays::docDispTitle(4, 'oams', 'Stockage'); ?>
        <p>Voir <a href="#oos">OOS</a>, pas de particularité de stockage.</p>

        <?php Displays::docDispTitle(4, 'oamt', 'Transfert'); ?>
        <p>Un module interne n'a rien à transférer : il est dans le code de l'application. Un module
            externe se transfère comme une application d'interface : sa référence est virtuelle et n'a rien
            à transférer, mais son objet de code et les liens d'enregistrement suivent le mécanisme des
            objets (cf <a href="#oot">OOT</a>) et des liens (cf <a href="#ls">LS</a>).</p>

        <?php Displays::docDispTitle(4, 'oamr', 'Réservation et références'); ?>
        <p>Pas d'objet réservé spécifiquement pour les modules d'applications.</p>
        <p>Les références :</p>
        <ul>
            <li>REFERENCE_NEBULE_OBJET_INTERFACE_APP_MODULES=<?php echo References::REFERENCE_NEBULE_OBJET_INTERFACE_APP_MODULES; ?> : Référence pour retrouver les modules d'une application.</li>
            <li>REFERENCE_NEBULE_OBJET_INTERFACE_APP_MODULES_TRANSLATE=<?php echo References::REFERENCE_NEBULE_OBJET_INTERFACE_APP_MODULES_TRANSLATE; ?> : Référence pour retrouver les modules de traduction d'une application.</li>
            <li>REFERENCE_NEBULE_OBJET_INTERFACE_APP_MODULES_ACTIVE=<?php echo References::REFERENCE_NEBULE_OBJET_INTERFACE_APP_MODULES_ACTIVE; ?> : Référence pour retrouver les modules activés.</li>
        </ul>

        <?php
    }
}
