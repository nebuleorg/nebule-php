<?php
declare(strict_types=1);
namespace Nebule\Library;
use Nebule\Library\nebule;
use Nebule\Library\Node;
use Nebule\Library\Group;

/**
 * ------------------------------------------------------------------------------------------
 * La classe Conversation.
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 *
 * Attend à la création :
 * - l'instance nebule utilisé ;
 * - un texte contenant l'ID d'une conversation ou 'new' ;
 *
 * L'ID d'une conversation est forcément un texte en hexadécimal.
 *
 * Si une erreur survient lors de la lecture de la conversation ou lors de la création, assigne l'ID 0.
 *
 * Tout objet peut devenir une conversation sans avoir été préalablement marqué comme conversation.
 * Le simple faire de faire un lien pour désigner un objet comme membre de la conversation d'un autre objet
 *   suffit à créer la conversation.
 * ------------------------------------------------------------------------------------------
 */
class Conversation extends Group implements nodeInterface
{
    public const string DEFAULT_ICON_RID = '6e6562756c652f6f626a65742f636f6e766572736174696f6e000000000000000000.none.272';

    public const array SESSION_SAVED_VARS = array(
            '_id',
            '_fullName',
            '_cacheProperty',
            '_cacheProperties',
            '_cacheMarkProtected',
            '_idProtected',
            '_idUnprotected',
            '_idProtectedKey',
            '_idUnprotectedKey',
            '_markProtectedChecked',
            '_cacheCurrentEntityUnlocked',
            '_usedUpdate',
            '_isGroup',
            '_isConversation',
            '_isMarkClosed',
            '_isMarkProtected',
            '_isMarkObfuscated',
    );

    protected function _initialisation(): void {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_isNew) {
            $this->_createNew();
        }
        $this->_isConversation = true;
    }

    public function setAsConversation(bool $obfuscated = false): bool {
        return $this->setAsGroup($obfuscated, References::RID_OBJECT_CONVERSATION);
    }
    public function unsetAsConversation(bool $obfuscated = false): bool {
        return $this->unsetAsGroup($obfuscated, References::RID_OBJECT_CONVERSATION);
    }

    public function setAsGroupOfEntities(bool $obfuscated = false): bool { return false; }
    public function unsetAsGroupOfEntities(bool $obfuscated = false): bool { return false; }
}



abstract class HelpConversation {
    static public function echoDocumentationTitles(): void
    {
        ?>

        <li><a href="#oc">OC / Conversation</a>
            <ul>
                <li><a href="#oco">OCO / Objet</a></li>
                <li><a href="#ocn">OCN / Nommage</a></li>
                <li><a href="#ocp">OCP / Protection</a></li>
                <li><a href="#ocd">OCD / Dissimulation</a></li>
                <li><a href="#ocf">OCF / Fermeture</a></li>
                <li><a href="#ocpm">OCPM / Protection des membres</a></li>
                <li><a href="#ocdm">OCDM / Dissimulation des membres</a></li>
                <li><a href="#ocl">OCL / Liens</a></li>
                <li><a href="#occ">OCC / Création</a></li>
                <li><a href="#ocs">OCS / Stockage</a></li>
                <li><a href="#oct">OCT / Transfert</a></li>
                <li><a href="#ocr">OCR / Réservation</a></li>
                <li><a href="#ocio">OCIO / Implémentation des Options</a></li>
                <li><a href="#ocia">OCIA / Implémentation des Actions</a></li>
            </ul>
        </li>

        <?php
    }

    static public function echoDocumentationCore(): void
    {
        ?>

        <?php Displays::docDispTitle(2, 'oc', 'Conversation'); ?>
        <p>En tant que tel, la conversation est un objet, c'est-à-dire qu’elle doit avoir un type mime <code>nebule/objet/conversation</code>.
        </p>
        <p>Fondamentalement, la conversation est un groupe de plusieurs objets et est donc géré de la même façon qu'un
            groupe. Ainsi, un membre de la conversation n'est pas une entité, mais un message, une entité est dite entité
            contributrice. Certains liens générés sont communs avec ceux des groupes et si un objet est marqué comme
            groupe et conversation, ses membres seront les mêmes.</p>
        <p>La conversation va permettre de regrouper, et donc d’associer et de retrouver, des messages. L’objet de la
            conversation va avoir des liens vers d’autres objets afin de les définir comme messages (membres) de la
            conversation.</p>
        <p>Une conversation peut avoir des liens de membres vers des objets définis aussi comme conversations. Ces
            objets peuvent être vus comme des sous-conversations. La bibliothèque <em>nebule</em> ne prend en compte
            qu’un seul niveau de conversation, c'est-à-dire que les sous-conversations sont gérés simplement comme des
            objets.</p>

        <?php Displays::docDispTitle(3, 'oco', 'Objet'); ?>
        <p>L’objet de la conversation peut être de deux natures.</p>
        <p>Soit c’est un objet existant qui est en plus définit comme une conversation. L’objet peut avoir un contenu et
            a sûrement d’autres types mime propres. Dans ce cas l’identifiant de conversation est l’identifiant de
            l’objet utilisé.</p>
        <p>Soit c’est un objet dit virtuel qui n’a pas et n’aura jamais de contenu. Cela n’empêche pas qu’il puisse
            avoir d’autres types mime. Dans ce cas l’identifiant de conversation a une forme commune aux objets
            virtuels.</p>
        <p>La création d’un objet virtuel comme conversation se fait en créant pour identifiant la concaténation d’une
            valeur aléatoire de 288bits mise en hexadécimal et de la chaîne <code>.none.288</code>.
            Soit un identifiant complet de la taille de 81 caractères.</p>

        <?php Displays::docDispTitle(3, 'ocn', 'Nommage'); ?>
        <p>Le nommage à l’affichage du nom des conversations repose sur une seule propriété :</p>
        <ol>
            <li>nom</li>
        </ol>
        <p>Cette propriété est matérialisée par un lien de type <code>l</code> avec comme objets nid3 :</p>
        <ol>
            <li><code>nebule/objet/nom</code></li>
        </ol>
        <p>Par convention, voici le nommage des conversations :</p>
        <ul>
            <li><code>nom</code></li>
        </ul>

        <?php Displays::docDispTitle(3, 'ocp', 'Protection'); ?>
        <p>En tant que tel la conversation ne nécessite pas de protection puisque soit l’objet de la conversation n’a
            pas de contenu soit on n’utilise pas son contenu directement.</p>
        <p>La gestion de la protection est désactivée dans une instance de conversation.</p>

        <?php Displays::docDispTitle(3, 'ocd', 'Dissimulation'); ?>
        <p>La conversation peut en tant que tel être dissimulée, c'est-à-dire que l’on dissimule l’existence de la
            conversation, donc sa création.</p>
        <p>La dissimulation devrait se faire lors de la création de la conversation.</p>
        <p>L’annulation de la dissimulation d’une conversation revient à révéler le lien de création de la
            conversation.</p>
        <p>La dissimulation peut se (re)faire après la création de la conversation mais son efficacité est incertaine si
            les liens de création ont déjà été diffusés. En cas de dissimulation à posteriori, il faut générer un lien
            de suppression de la conversation puis générer un nouveau lien dissimulée de création de la conversation à
            une date postérieure au lien de suppression.</p>

        <?php Displays::docDispTitle(3, 'ocf', 'Fermeture'); ?>
        <p>La conversation va contenir un certain nombre de membres (messages) ajouter par différentes entités. Il est
            possible de limiter le nombre des membres à utiliser dans une conversation en restreignant artificiellement
            les entités contributrices de la conversation. Ainsi, on marque la conversation comme fermée et on filtre sur
            les membres uniquement ajoutés par des entités définies.</p>
        <p>Dans nebule, l’objet réservé <code>nebule/objet/conversation/fermee</code> est dédié à la gestion des
            conversations fermées. Une conversation est considéré fermée quand on a l’objet réservé en champ NID3,
            l’entité en cours en champ NID2 et l’ID de la conversation en champ NID1. Si au lieu d’utiliser
            l’entité en cours pour le champ NID2 on utilise une autre entité, cela revient à prendre aussi en compte
            ses liens dans la conversation fermée. Dans ce cas c’est une entité contributrice.</p>
        <p>C’est uniquement un affichage de la conversation que l’on a et non la suppression de membres de la
            conversation.</p>
        <p>Lorsque l’on a marqué une conversation comme fermée, on doit explicitement ajouter des entités que l’on veut
            voir contribuer.</p>
        <p>Il est possible indéfiniment de fermer et ouvrir une conversation.</p>
        <p>Il est possible de fermer une conversation qui ne nous appartient afin par exemple de la rendre plus
            lisible.</p>
        <p>Lorsque l’on a marqué une conversation comme fermée, on peut voir la liste des entités explicitement que l’on
            veut voir contribuer. On peut aussi voir les entités que les autres entités veulent voir contribuer et
            décider ou non de les ajouter.</p>
        <p>Lorsqu’une conversation est marqué comme fermée, l’interface de visualisation de la conversation peut
            permettre de la visualiser temporairement comme une conversation ouvert.</p>
        <p>Le traitement des liens de fermeture d’une conversation doit être fait exclusivement avec le traitement
            social <em>self</em>.</p>

        <?php Displays::docDispTitle(4, 'ocpm', 'Protection des membres'); ?>
        <p>La conversation va contenir un certain nombre de membres (messages) ajouter par différentes entités. Il est
            possible de limiter la visibilité du contenu des membres utilisés dans une conversation en restreignant
            artificiellement les entités destinataires qui pourront les consulter.</p>
        <p>Dans nebule, l’objet réservé <code>nebule/objet/conversation/protegee</code> est dédié à la gestion des
            conversations protégées. Une conversation est considéré protégée quand on a l’objet réservé en champ NID3,
            l’entité en cours en champ NID2 et l’ID de la conversation en champ NID1. Si au lieu d’utiliser
            l’entité en cours pour le champ NID2 on utilise une autre entité, cela revient à partager aussi les objets
            protégées créés pour cette conversation. Cela ne repartage pas la protection des objets déjà protégés.</p>
        <p>Dans une conversation marqué protégée, tous les nouveaux membres ajoutés à la conversation ont leur contenu
            protégé. Ce n’est valable que pour l’entité en cours et éventuellement celles qui lui font confiance.</p>
        <p>Lorsque l’on a marqué une conversation comme protégée, on doit explicitement ajouter des entités avec qui on
            veut partager les contenus.</p>
        <p>Il est possible indéfiniment de protéger et déprotéger une conversation.</p>
        <p>Il est possible de protéger une conversation qui ne nous appartient afin de masquer le contenu des membres
            que l’on y ajoute.</p>
        <p>Lorsque l’on a marqué une conversation comme protégée, on peut voir la liste des entités explicitement a qui
            on veut partager les contenus. On peut aussi voir les entités a qui les autres entités veulent partager les
            contenus et décider ou non de les ajouter.</p>
        <p>Le traitement des liens de protection d’une conversation doit être fait exclusivement avec le traitement
            social <em>self</em>.</p>

        <?php Displays::docDispTitle(4, 'ocdm', 'Dissimulation des membres'); ?>
        <p>La conversation va contenir un certain nombre de membres (messages) ajouter par différentes entités. Il est
            possible de limiter la visibilité de l’appartenance des membres utilisés dans une conversation en
            restreignant artificiellement les entités destinataires qui pourront les voir.</p>
        <p>Dans nebule, l’objet réservé <code>nebule/objet/conversation/dissimulee</code> est dédié à la gestion des
            conversations dissimulées. Une conversation est considéré dissimulée quand on a l’objet réservé en champ
            NID3, l’entité en cours en champ NID2 et l’ID de la conversation en champ NID1. Si au lieu d’utiliser
            l’entité en cours pour le champ NID2 on utilise une autre entité, cela revient à partager aussi les objets
            dissimulées créés pour cette conversation. Cela ne repartage pas la dissimulation des objets déjà
            dissimulés.</p>
        <p>Dans une conversation marqué dissimulée, tous les nouveaux membres ajoutés à la conversation sont dissimulés.
            Ce n’est valable que pour l’entité en cours et éventuellement celles qui lui font confiance.</p>
        <p>Lorsque l’on a marqué une conversation comme dissimulée, on doit explicitement ajouter des entités avec qui
            on veut partager les membres de la conversation.</p>
        <p>Il est possible indéfiniment de dissimuler et dé-dissimuler une conversation.</p>
        <p>Il est possible de dissimuler une conversation qui ne nous appartient afin de masquer le contenu des membres
            que l’on y ajoute.</p>
        <p>Lorsque l’on a marqué une conversation comme dissimulée, on peut voir la liste des entités explicitement a
            qui on veut partager les contenus. On peut aussi voir les entités a qui les autres entités veulent partager
            les contenus et décider ou non de les ajouter.</p>
        <p>Le traitement des liens de dissimulation d’une conversation doit être fait exclusivement avec le traitement
            social <em>self</em>.</p>

        <?php Displays::docDispTitle(3, 'ocl', 'Liens'); ?>
        <p>Une entité doit être déverrouillée pour la création de liens.</p>
        <ul>
            <li>Le lien de définition de la conversation :
                <ul>
                    <li>Signature du lien</li>
                    <li>Identifiant du signataire</li>
                    <li>Horodatage</li>
                    <li>action : <code>l</code></li>
                    <li>nid1 : ID de la conversation</li>
                    <li>nid2 : hash(‘nebule/objet/conversation’)</li>
                    <li>nid3 : hash(‘nebule/objet/type’)</li>
                </ul>
            </li>
            <li>Le lien de suppression d’une conversation :
                <ul>
                    <li>Signature du lien</li>
                    <li>Identifiant du signataire</li>
                    <li>Horodatage</li>
                    <li>action : <code>x</code></li>
                    <li>nid1 : ID de la conversation</li>
                    <li>nid2 : hash(‘nebule/objet/conversation’)</li>
                    <li>nid3 : hash(‘nebule/objet/type’)</li>
                </ul>
            </li>
            <li>Le lien de suivi de la conversation :
                <ul>
                    <li>Signature du lien</li>
                    <li>Identifiant du signataire</li>
                    <li>Horodatage</li>
                    <li>action : <code>l</code></li>
                    <li>nid1 : ID de l'entité, par défaut l’entité signataire</li>
                    <li>nid2 : ID de la conversation</li>
                    <li>nid3 : hash(‘nebule/objet/conversation/suivie’)</li>
                </ul>
            </li>
            <li>Le lien de suppression de suivi de la conversation :
                <ul>
                    <li>Signature du lien</li>
                    <li>Identifiant du signataire</li>
                    <li>Horodatage</li>
                    <li>action : <code>x</code></li>
                    <li>nid1 : ID de l'entité, par défaut l’entité signataire</li>
                    <li>nid2 : ID de la conversation</li>
                    <li>nid3 : hash(‘nebule/objet/conversation/suivie’)</li>
                </ul>
            </li>
            <li>Le lien de dissimulation d’une conversation est le lien de définition caché dans une lien de type <code>c</code>.
            </li>
            <li>Le lien de rattachement d’un membre (message) de la conversation :
                <ul>
                    <li>Signature du lien</li>
                    <li>Identifiant du signataire</li>
                    <li>Horodatage</li>
                    <li>action : <code>l</code></li>
                    <li>nid1 : ID de la conversation</li>
                    <li>nid2 : ID de l’objet</li>
                    <li>nid3 : ID de la conversation</li>
                </ul>
            </li>
            <li>Le lien de suppression de rattachement d’un membre (message) de la conversation :
                <ul>
                    <li>Signature du lien</li>
                    <li>Identifiant du signataire</li>
                    <li>Horodatage</li>
                    <li>action : <code>x</code></li>
                    <li>nid1 : ID de la conversation</li>
                    <li>nid2 : ID de l’objet</li>
                    <li>nid3 : ID de la conversation</li>
                </ul>
            </li>
            <li>Le lien de fermeture d’une conversation :
                <ul>
                    <li>Signature du lien</li>
                    <li>Identifiant du signataire</li>
                    <li>Horodatage</li>
                    <li>action : <code>l</code></li>
                    <li>nid1 : ID de la conversation</li>
                    <li>nid2 : ID de l’entité, par défaut l’entité signataire.</li>
                    <li>nid3 : hash(‘nebule/objet/conversation/fermee’)</li>
                </ul>
            </li>
            <li>Le lien de suppression de fermeture d’une conversation :
                <ul>
                    <li>Signature du lien</li>
                    <li>Identifiant du signataire</li>
                    <li>Horodatage</li>
                    <li>action : <code>x</code></li>
                    <li>nid1 : ID de la conversation</li>
                    <li>nid2 : ID de l’entité, par défaut l’entité signataire.</li>
                    <li>nid3 : hash(‘nebule/objet/conversation/fermee’)</li>
                </ul>
            </li>
            <li>Le lien de protection des membres d’une conversation :
                <ul>
                    <li>Signature du lien</li>
                    <li>Identifiant du signataire</li>
                    <li>Horodatage</li>
                    <li>action : <code>l</code></li>
                    <li>nid1 : ID de la conversation</li>
                    <li>nid2 : ID de l’entité, par défaut l’entité signataire.</li>
                    <li>nid3 : hash(‘nebule/objet/conversation/protegee’)</li>
                </ul>
            </li>
            <li>Le lien de suppression de protection des membres d’une conversation :
                <ul>
                    <li>Signature du lien</li>
                    <li>Identifiant du signataire</li>
                    <li>Horodatage</li>
                    <li>action : <code>x</code></li>
                    <li>nid1 : ID de la conversation</li>
                    <li>nid2 : ID de l’entité, par défaut l’entité signataire.</li>
                    <li>nid3 : hash(‘nebule/objet/conversation/protegee’)</li>
                </ul>
            </li>
            <li>Le lien de dissimulation des membres d’une conversation :
                <ul>
                    <li>Signature du lien</li>
                    <li>Identifiant du signataire</li>
                    <li>Horodatage</li>
                    <li>action : <code>l</code></li>
                    <li>nid1 : ID de la conversation</li>
                    <li>nid2 : ID de l’entité, par défaut l’entité signataire.</li>
                    <li>nid3 : hash(‘nebule/objet/conversation/dissimulee’)</li>
                </ul>
            </li>
            <li>Le lien de suppression de dissimulation des membres d’une conversation :
                <ul>
                    <li>Signature du lien</li>
                    <li>Identifiant du signataire</li>
                    <li>Horodatage</li>
                    <li>action : <code>x</code></li>
                    <li>nid1 : ID de la conversation</li>
                    <li>nid2 : ID de l’entité, par défaut l’entité signataire.</li>
                    <li>nid3 : hash(‘nebule/objet/conversation/dissimulee’)</li>
                </ul>
            </li>
        </ul>

        <?php Displays::docDispTitle(3, 'occ', 'Création'); ?>
        <p>Liste des liens à générer lors de la création d'une conversation :</p>
        <ul>
            <li>Le lien de définition de la conversation :
                <ul>
                    <li>Signature du lien</li>
                    <li>Identifiant du signataire</li>
                    <li>Horodatage</li>
                    <li>action : <code>l</code></li>
                    <li>nid1 : ID de la conversation</li>
                    <li>nid2 : hash(‘nebule/objet/conversation’)</li>
                    <li>nid3 : hash(‘nebule/objet/type’)</li>
                </ul>
            </li>
            <li>Le lien de nommage de la conversation :
                <ul>
                    <li>Signature du lien</li>
                    <li>Identifiant du signataire</li>
                    <li>Horodatage</li>
                    <li>action : <code>l</code></li>
                    <li>nid1 : ID de la conversation</li>
                    <li>nid2 : hash(nom de la conversation)</li>
                    <li>nid3 : hash(‘nebule/objet/nom’)</li>
                </ul>
            </li>
            <li>Le lien de suivi de la conversation :
                <ul>
                    <li>Signature du lien</li>
                    <li>Identifiant du signataire</li>
                    <li>Horodatage</li>
                    <li>action : <code>l</code></li>
                    <li>nid1 : ID de l'entité, par défaut l’entité signataire</li>
                    <li>nid2 : ID de la conversation</li>
                    <li>nid3 : hash(‘nebule/objet/conversation/suivie’)</li>
                </ul>
            </li>
        </ul>
        <p>On peut aussi au besoin ajouter ces liens :</p>
        <ul>
            <li>Le lien de fermeture d’une conversation :
                <ul>
                    <li>Signature du lien</li>
                    <li>Identifiant du signataire</li>
                    <li>Horodatage</li>
                    <li>action : <code>l</code></li>
                    <li>nid1 : ID de la conversation</li>
                    <li>nid2 : ID de l’entité, par défaut l’entité signataire</li>
                    <li>nid3 : hash(‘nebule/objet/conversation/ferme’)</li>
                </ul>
            </li>
            <li>Le lien de protection des membres d’une conversation :
                <ul>
                    <li>Signature du lien</li>
                    <li>Identifiant du signataire</li>
                    <li>Horodatage</li>
                    <li>action : <code>l</code></li>
                    <li>nid1 : ID de la conversation</li>
                    <li>nid2 : ID de l’entité, par défaut l’entité signataire</li>
                    <li>nid3 : hash(‘nebule/objet/conversation/protege’)</li>
                </ul>
            </li>
            <li>Le lien de dissimulation des membres d’une conversation :
                <ul>
                    <li>Signature du lien</li>
                    <li>Identifiant du signataire</li>
                    <li>Horodatage</li>
                    <li>action : <code>l</code></li>
                    <li>nid1 : ID de la conversation</li>
                    <li>nid2 : ID de l’entité, par défaut l’entité signataire</li>
                    <li>nid3 : hash(‘nebule/objet/conversation/dissimule’)</li>
                </ul>
            </li>
        </ul>

        <?php Displays::docDispTitle(3, 'ocs', 'Stockage'); ?>
        <p>Voir <a href="#oos">OOS</a>, pas de particularité de stockage.</p>

        <?php Displays::docDispTitle(3, 'oct', 'Transfert'); ?>
        <p>A faire...</p>

        <?php Displays::docDispTitle(3, 'ocr', 'Réservation'); ?>
        <p>Les objets réservés spécifiquement pour les conversations :</p>
        <ul>
            <li>nebule/objet/conversation</li>
            <li>nebule/objet/conversation/suivie</li>
            <li>nebule/objet/conversation/fermee</li>
            <li>nebule/objet/conversation/protegee</li>
            <li>nebule/objet/conversation/dissimulee</li>
        </ul>

        <?php Displays::docDispTitle(4, 'ocio', 'Implémentation des Options'); ?>
        <p>Les options spécifiques aux conversations :</p>
        <ul>
            <li><code>permitWriteConversation</code> : permet toute écriture de conversations.</li>
        </ul>
        <p>Les options qui ont une influence sur les conversations :</p>
        <ul>
            <li><code>permitWrite</code> : permet toute écriture d’objets et de liens ;</li>
            <li><code>permitWriteObject</code> : permet toute écriture d’objets ;</li>
            <li><code>permitCreateObject</code> : permet la création locale d’objets ;</li>
            <li><code>permitWriteLink</code> : permet toute écriture de liens ;</li>
            <li><code>permitCreateLink</code> : permet la création locale de liens ;</li>
            <li><code>permitProtectedObject</code> : permet la protection des objets, et donc des membres ;</li>
            <li><code>permitObfuscatedLink</code> : permet la dissimulation des liens, et donc des conversations.</li>
        </ul>
        <p>Il est nécessaire à la création d’une conversation de pouvoir écrire des objets comme le nom de la
            conversation, même si l’objet de la conversation ne sera pas créé.</p>

        <?php Displays::docDispTitle(4, 'ocia', 'Implémentation des Actions'); ?>
        <p>Dans les actions, on retrouve les chaînes :</p>
        <ul>
            <li><code>creacvt</code> : Crée une conversation.</li>
            <li><code>creacvtnam</code> : Nomme la conversation à créer.</li>
            <li><code>creacvtcld</code> : Marque fermée la conversation à créer.</li>
            <li><code>creacvtprt</code> : Marque protégée la conversation à créer.</li>
            <li><code>creacvtobf</code> : Dissimule les liens de la conversation à créer.</li>
            <li><code>actdelcvt</code> : Supprime une conversation.</li>
            <li><code>actaddtocvt</code> : Ajoute l’objet courant membre à la conversation passée en argument.</li>
            <li><code>actremtocvt</code> : Retire l’objet courant membre de la conversation passée en argument.</li>
            <li><code>actadditocvt</code> : Abonne l’objet courant à la conversation passée en argument.</li>
            <li><code>actremitocvt</code> : Retire l’objet courant abonné de la conversation passée en argument.</li>
            <li><code>creamsg</code> : Crée un message dans la conversation courante.</li>
            <li><code>creamsgprt</code> : Protège le contenu du message à créer.</li>
            <li><code>creamsgobf</code> : Dissimule les liens du message à créer.</li>
            <li><code>creaupprot</code> : Protège le contenu du message à créer.</li>
            <li><code>creaupobf</code> : Dissimule les liens du message à créer.</li>
        </ul>
        <p>Les chaînes <code>creamsgprt</code> et <code>creamsgobf</code> sont définies pour le message à créer, mais
            ce sont les chaînes <code>creaupprot</code> et <code>creaupobf</code>, héritées du téléversement de texte,
            qui sont lues avec <code>creamsg</code> pour protéger et dissimuler le message.</p>

        <?php
    }
}
