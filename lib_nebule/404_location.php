<?php
declare(strict_types=1);
namespace Nebule\Library;
use Nebule\Library\nebule;
use Nebule\Library\Node;

/**
 * ------------------------------------------------------------------------------------------
 * La classe Localisation.
 * @todo à revoir complètement !
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 *
 * Attend à la création :
 * - l'instance nebule utilisé ;
 * - un texte contenant l'ID de la localisation ou la localisation.
 *
 * La localisation est forcément un texte et est passée automatiquement en minuscule.
 * ------------------------------------------------------------------------------------------
 */
class Localisation extends Node implements nodeInterface
{
    private $_localisation = '';
    private $_protocol = '';

    /**
     * Specific part of constructor for an entity.
     *
     * @return void
     */
    protected function _initialisation(): void
    {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_cacheCurrentEntityUnlocked = $this->_entitiesInstance->getConnectedEntityIsUnlocked();

        if ($this->_id != '0') {
            $this->_localisation = trim(strtolower($this->_ioInstance->getObject($this->_id)));
            $this->_parseURL();
        }
    }

    /**
     * Donne le texte par défaut lorsque l'instance est utilisée comme texte.
     *
     * @return string
     */
    public function __toString(): string
    {
        return $this->_localisation;
    }

    private function _parseURL(): void
    {
        switch (preg_split('/:/', $this->_localisation)[0]) {
            case 'http':
            case 'https':
                // TODO Test la validité de l'adresse.
                $this->_protocol = 'HTTP';
                break;
            /*case 'smtp':
                $this->_protocol = 'SMTP';
                break;
            case 'xmpp':
                $this->_protocol = 'XMPP';
                break;*/
            default:
                $this->_protocol = '';
        }
    }

    /**
     * Create new URL localisation.
     *
     * @param string $url
     * @param bool   $protected
     * @param bool   $obfuscated
     * @return bool
     */
    public function setNewLocalisation(string $url, bool $protected = false, bool $obfuscated = false): bool
    {
        $this->_localisation = trim(strtolower($url));
        $this->_parseURL();
        if ($this->_protocol == '') {
            $this->_localisation = '';
            return false;
        }
        return true;
    }

    // Synchronise l'objet avec l'ID donné si non présent localement.
    public function syncObjectID($id)
    {
        // @todo
    }

    // Synchronise les liens.
    public function syncLinksID($id)
    {
        // @todo
    }

    // Synchronise à la fois les liens et l'objet avec l'ID donné.
    public function syncID($id)
    {
        $this->syncLinksID($id);
        $this->syncObjectID($id);
    }

    private function _addPonderate($time)
    {
        if ($this->_configurationInstance->getOptionAsBoolean('permitLocalisationStats')) {
            return false;
        }

        // @todo
    }
}



abstract class HelpLocalisation {
    static public function echoDocumentationTitles(): void
    {
        ?>

        <li><a href="#ol">OL / Localisation</a>
            <ul>
                <li><a href="#oln">OLN / Nommage</a></li>
                <li><a href="#olp">OLP / Protection</a></li>
                <li><a href="#old">OLD / Dissimulation</a></li>
                <li><a href="#oll">OLL / Liens</a></li>
                <li><a href="#olc">OLC / Création</a></li>
                <li><a href="#ols">OLS / Stockage</a></li>
                <li><a href="#olt">OLT / Transfert</a></li>
                <li><a href="#olr">OLR / Réservation</a></li>
                <li><a href="#olio">OLIO / Implémentation des Options</a></li>
                <li><a href="#olia">OLIA / Implémentation des Actions</a></li>
            </ul>
        </li>

        <?php
    }

    static public function echoDocumentationCore(): void
    {
        ?>

        <?php Displays::docDispTitle(2, 'ol', 'Localisation'); ?>
        <p>Une localisation permet de trouver l’emplacement des objets et liens générés par une entité :
            c’est l’adresse, sous forme d’URL, d’une instance susceptible de les détenir — le carburant de
            la synchronisation (cf <a href="#oot">OOT</a>).</p>
        <p>Un emplacement n’a de sens que pour une entité.</p>
        <p>Une entité peut disposer de plusieurs localisations. Il faut considérer que toute entité qui héberge l’objet
            d’une autre entité devient de fait une localisation valide même si cela n’est pas explicitement définit.</p>
        <p>A faire : la classe <i>Localisation</i> est marquée à revoir complètement — la pondération des
            localisations et ses statistiques restent à implémenter (cf <a href="#olio">OLIO</a>).</p>

        <?php Displays::docDispTitle(3, 'oln', 'Nommage'); ?>
        <p>Une localisation est matérialisée par un objet dont le contenu est l'adresse sous forme de texte. Le
            contenu est passé en minuscules et les espaces extrêmes sont supprimés. Les protocoles reconnus sont
            <code>http</code> et <code>https</code> ; une adresse sans protocole reconnu est refusée.</p>

        <?php Displays::docDispTitle(3, 'olp', 'Protection'); ?>
        <p>Une localisation est un objet comme un autre : la protection d’une adresse est celle des objets
            (cf <a href="#oop">OOP</a>). L’objet adresse peut être chiffré, et seules les entités disposant
            d’une délégation d’accès retrouvent l’adresse en clair.</p>
        <p>Le lien de localisation, lui, n’est pas un contenu mais un lien <code>l</code> : il reste
            public et désigne l’objet adresse par son identifiant. Une localisation protégée masque donc
            l’adresse, pas l’existence du lien — une entité sans délégation voit qu’un objet a une
            localisation, sans savoir laquelle. Masquer le lien lui-même relève de la dissimulation
            (cf <a href="#lsd">LSD</a>).</p>
        <p>Cet usage a un coût direct : la synchronisation lit le contenu de l’objet adresse pour
            joindre l’instance distante (cf <a href="#ceto">CETO</a>). Une localisation protégée n’est
            suivable que par les entités déléguées ; pour les autres, l’objet annoncé ailleurs devient
            introuvable. Protéger une localisation revient à ne publier l’objet que pour un cercle
            d’entités : c’est un choix de visibilité, pas une anomalie, mais une instance qui veut
            servir de relais public à des objets n’a pas intérêt à protéger ses localisations.</p>

        <?php Displays::docDispTitle(3, 'old', 'Dissimulation'); ?>
        <p style="color: red; font-weight: bold">A revoir...</p>
        <p>Une localisation n’a pas de contenu à dissimuler. La dissimulation est un mécanisme porté par les
            liens, global à tous les liens (cf <a href="#lsd">LSD</a>).</p>

        <?php Displays::docDispTitle(3, 'oll', 'Liens'); ?>
        <p>La localisation est une propriété portée par un lien de type <code>l</code>, avec comme objet
            réservé <code>nebule/objet/localisation</code> :</p>
        <ul>
            <li>action : <code>l</code> ;</li>
            <li>nid1 : ID de l’objet ou de l’entité localisé ;</li>
            <li>nid2 : ID de l’objet adresse, nébulisé ;</li>
            <li>nid3 : ID de l’objet réservé <code>nebule/objet/localisation</code>.</li>
        </ul>

        <?php Displays::docDispTitle(3, 'olc', 'Création'); ?>
        <p>Créer une localisation, c’est nébuliser l’adresse : le texte de l’URL est passé en minuscules,
            débarrassé de ses espaces extrêmes, et un objet en est écrit — son ID est l’empreinte de
            l’adresse (cf <a href="#ooc">OOC</a>). Une adresse sans protocole reconnu, <code>http</code>
            ou <code>https</code>, est refusée.</p>
        <p>Le lien à générer pour attacher la localisation :</p>
        <ul>
            <li>le lien de localisation : <code>l > {ID de l’objet localisé} > {ID de l’adresse nébulisée} >
                {RID nebule/objet/localisation}</code> (cf <a href="#oll">OLL</a>).</li>
        </ul>
        <p>La bibliothèque expose ce lien par la méthode <code>Node::setLocation()</code>. Sur les entités,
            des actions dédiées existent : à la création de l’entité, en ajout et en suppression
            (cf <a href="#olia">OLIA</a>).</p>

        <?php Displays::docDispTitle(3, 'ols', 'Stockage'); ?>
        <p>Voir <a href="#oos">OOS</a>, pas de particularité de stockage.</p>

        <?php Displays::docDispTitle(3, 'olt', 'Transfert'); ?>
        <p>L’objet adresse se transfère comme tout objet (cf <a href="#oot">OOT</a>), et son lien de
            localisation comme tout lien (cf <a href="#ls">LS</a> et <a href="#bt">BT</a>).</p>
        <p>La localisation est d’abord un moyen de transfert : c’est en lisant les adresses d’un objet que
            la synchronisation sait où aller le chercher (cf <a href="#oot">OOT</a>). A faire : les
            méthodes de synchronisation dédiées de la classe <i>Localisation</i> sont à implémenter ; le
            mécanisme passe aujourd’hui par la synchronisation générique des objets et des liens.</p>

        <?php Displays::docDispTitle(3, 'olr', 'Réservation'); ?>
        <p>Les objets réservés pour les localisations :</p>
        <ul>
            <li><code>nebule/objet/localisation</code> : la propriété de localisation, commune aux
            objets et aux entités.</li>
        </ul>

        <?php Displays::docDispTitle(4, 'olio', 'Implémentation des Options'); ?>
        <p>L'option <code>permitLocalisationStats</code> permet l'usage de statistiques sur les localisations.
            Elle est prise en compte par la classe <i>Localisation</i> dans le mécanisme de pondération des
            localisations, encore à implémenter. Activée par défaut.</p>

        <?php Displays::docDispTitle(4, 'olia', 'Implémentation des Actions'); ?>
        <p>La classe <i>ActionsLocations</i> (756_actions_locations.php) ne définit aucune chaîne d’action.
            Les actions sur les localisations des entités sont portées par la classe <i>ActionsEntities</i>
            (754_actions_entities.php) :</p>
        <ul>
            <li><code>action_entity_create_location</code> : porte l’adresse de l’entité à créer, signée
                par elle-même (vue <i>crea</i> du module <i>entities</i>) ;</li>
            <li><code>action_entity_add_location</code> : ajoute une localisation à l’entité en cours,
                signée de l’entité connectée. Les localisations sont multiples. Nécessite l’option
                groupée <code>GroupCreateObject</code> (vue <i>loca</i> du module <i>entities</i>) ;</li>
            <li><code>action_entity_del_location</code> : supprime une localisation de l’entité en cours,
                portée par l’empreinte de l’objet adresse, par un lien de révocation <code>x</code>.
                Nécessite l’option groupée <code>GroupDeleteObject</code>.</li>
        </ul>

        <?php
    }
}
