<?php
declare(strict_types=1);
namespace Nebule\Application\Modules;
use Nebule\Library\nebule;
use Nebule\Library\References;
use Nebule\Library\Metrology;
use Nebule\Library\Applications;
use Nebule\Library\Displays;
use Nebule\Library\Actions;
use Nebule\Library\Translates;
use Nebule\Library\ModuleInterface;
use Nebule\Library\Module;
use Nebule\Library\ModelModuleHelp;
use Nebule\Library\ModuleTranslates;

/**
 * This module can manage blogs with posts (articles), pages, and messages in posts (but not in pages).
 *
 * This module is an application module out of the nebule library. This documentation is specific to this
 * module and is not integrated into the central library documentation (cf lib_nebule/013_documentation.php
 * and Help* classes). It is the technical reference of the module implementation, notably for the links.
 * Any evolution of this module must be reflected here as its reference source.
 * The terms 'must', 'should' and 'can' are used as normative terms.
 *
 *  - Definition of new blog with 'BlogNID' NID as a group with specific context:
 *    - l>BlogNID>References::REFERENCE_NEBULE_OBJET_GROUPE>References::REFERENCE_NEBULE_OBJET_TYPE>RESTRICTED_CONTEXT
 * BlogNID should have content with one eid value or more. If not, should have a virtual NID.
 * BlogNID should have name.
 * BlogNID must not have update.
 * RESTRICTED_CONTEXT is specific to blogs.
 *  - Definition of the default blog for display : a property of the ghost entity:
 *    - l>GhostEntity_EID>BlogNID>RID_BLOG_DEFAULT
 * The default blog is read by Module::_getDefaultItem(self::RID_BLOG_DEFAULT) when no blog is selected.
 *  - On a blog 'BlogNID', definition of a new post with 'PostNID' NID and link to content 'ContentOID' OID:
 *    - f>BlogNID>PostNID>RID_BLOG_POST
 *    - l>PostNID>References::REFERENCE_NEBULE_OBJET_GROUPE>References::REFERENCE_NEBULE_OBJET_TYPE>POST_CONTEXT
 * PostNID should not have content.
 * PostNID should have name.
 * PostNID can have update.
 *    - f>PostNID>ContentOID>RID_BLOG_CONTENT>OrderNID
 * ContentOID must have content.
 * ContentOID should not have name.
 * ContentOID can have update.
 * OrderNID reflect the order of a content on the list of contents to display.
 *  - On a post 'PostNID', definition of a new answer with 'AnswerOID' OID:
 *    - f>PostNID>AnswerOID>RID_BLOG_ANSWER
 *    - l>AnswerOID>References::REFERENCE_OBJECT_TEXT>References::REFERENCE_NEBULE_OBJET_TYPE
 * AnswerOID must have content.
 * AnswerOID should not have name.
 * AnswerOID can have update.
 * Only one level of answer for now.
 *  - On a blog 'BlogNID', definition of a new page with 'PageNID' NID and link to content 'PageOID' OID:
 *    - f>BlogNID>PageNID>RID_BLOG_PAGE
 *    - l>PageNID>References::REFERENCE_NEBULE_OBJET_GROUPE>References::REFERENCE_NEBULE_OBJET_TYPE>PAGE_CONTEXT
 * PageNID should not have content.
 * PageNID should have name.
 * PageNID can have update.
 *    - f>PageNID>ContentOID>RID_BLOG_CONTENT>OrderNID
 * PageOID must have content.
 * PageOID should not have name.
 * PageOID can have update.
 *  - A blog can be linked to entities (EID) or groups (GroupNID) to add rights:
 *    - f>BlogNID>EID>References::RID_OWNER
 *    - f>BlogNID>EID>References::RID_WRITER
 *    - f>BlogNID>EID>References::RID_FOLLOWER
 *    - f>BlogNID>GroupNID>References::RID_OWNER TODO
 *    - f>BlogNID>GroupNID>References::RID_WRITER TODO
 *    - f>BlogNID>GroupNID>References::RID_FOLLOWER TODO
 *  - Name of a blog, post or page is set as property:
 *    - l>ItemNID>NameOID>References::REFERENCE_NEBULE_OBJET_NOM>Signer_EID
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class ModuleNeblog extends Module
{
    public const string MODULE_TYPE = 'Application';
    public const string MODULE_NAME = '::ModuleName';
    public const string MODULE_MENU_NAME = '::MenuName';
    public const string MODULE_COMMAND_NAME = 'blog';
    public const string MODULE_DEFAULT_VIEW = 'blog';
    public const string MODULE_DESCRIPTION = '::ModuleDescription';
    public const string MODULE_VERSION = '020261223';
    public const string MODULE_AUTHOR = 'Project nebule';
    public const string MODULE_LICENCE = 'GNU GLP v3 2024-2026';
    public const string MODULE_LOGO = '26d3b259b94862aecac064628ec02a38e30e9da9b262a7307453046e242cc9ee.sha2.256';
    public const string MODULE_HELP = '::ModuleHelp';
    public const string MODULE_INTERFACE = '3.0';

    public const array MODULE_REGISTERED_VIEWS = array(
        'blogs',        // 0
        'blog',         // 1
        'new_blog',     // 2
        'mod_blog',     // 3
        'del_blog',     // 4
        'get_blog',     // 5
        'syn_blog',     // 6
        'rights_blog',  // 7
        'options',      // 8
        'post',         // 9
        'new_post',     // 10
        'mod_post',     // 11
        'del_post',     // 12
        'page',         // 13
        'pages',        // 14
        'new_page',     // 15
        'mod_page',     // 16
        'del_page',     // 17
    );
    public const array MODULE_REGISTERED_ICONS = array(
        Displays::DEFAULT_ICON_LO,
        Displays::DEFAULT_ICON_LSTOBJ,
        Displays::DEFAULT_ICON_ADDOBJ,
        Displays::DEFAULT_ICON_IMODIFY,
        Displays::DEFAULT_ICON_LD,
        Displays::DEFAULT_ICON_HELP,
        Displays::DEFAULT_ICON_LL,
        Displays::DEFAULT_ICON_LX,
        Displays::DEFAULT_ICON_SYNOBJ,
    );
    public const array MODULE_APP_TITLE_LIST = array('::AppTitle1');
    public const array MODULE_APP_ICON_LIST = array('26d3b259b94862aecac064628ec02a38e30e9da9b262a7307453046e242cc9ee.sha2.256');
    public const array MODULE_APP_DESC_LIST = array('::AppDesc1');
    public const array MODULE_APP_VIEW_LIST = array('blog');

    public const string RESTRICTED_TYPE = 'blog';
    public const string RESTRICTED_CONTEXT = 'ad34c6d9368499b303927c616197f653e3a08d37e7803f3cd46fe163114d91d437d9.none.272';
    public const string POST_CONTEXT = 'f741383d6aeb6c2b669c546ac12c789d456fefa40ba20615261878e27bd9d90a977a.none.272';
    public const string PAGE_CONTEXT = '8c3626349ace2fc204d707d551a731d8f01a3068dbaaa1e42c7c4e850da36fa77c0d.none.272';
    public const string COMMAND_SELECT_BLOG = 'blog';
    public const string COMMAND_SELECT_ITEM = 'blog';
    public const string COMMAND_SELECT_POST = 'post';
    public const string COMMAND_SELECT_PAGE= 'page';
    public const string COMMAND_ACTION_GET_BLOG_NID = 'actiongetblognid';
    public const string COMMAND_ACTION_GET_BLOG_URL = 'actiongetblogurl';
    public const string COMMAND_ACTION_SYNC_BLOG_NID = 'actionsyncblognid';
    public const string COMMAND_ACTION_SYNC_BLOG = 'actionsyncblog';
    public const string COMMAND_ACTION_SYNC_POST = 'actionsyncpost';
    public const string COMMAND_ACTION_SYNC_PAGE = 'actionsyncpage';
    public const string RID_BLOG_NODE = 'cd9fd328c6b2aadd42ace4254bd70f90d636600db6ed9079c0138bd80c4347755d98.none.272';
    public const string RID_BLOG_DEFAULT = 'dd7a63bd324437ac05e82f5e278844f9a260082270f7cb18f37066f9ed83a5a06be4.none.272';
    public const string RID_BLOG_POST = '29d07ad0f843ab88c024811afb74af1590d7c1877c67075c5f4f42e702142baea0fa.none.272';
    public const string RID_BLOG_ANSWER = 'a3fe5534f7c9537145f5f5c7eba4a2c747cb781614f66898a4779a3ffaf6538856c7.none.272';
    public const string RID_BLOG_PAGE = '0188e8440a7cb80ade4affb0449ae92b089bed48d380024a625ab54826d4a2c2ca67.none.272';
    public const string RID_BLOG_CONTENT = '6178f3de25e2acad0a4dfe5b8bffabec8e5eac50898a8efcb52d2c635697f25d680a.none.272';

    protected ?\Nebule\Library\node $_instanceBlogNodeRID = null;
    protected ?\Nebule\Library\Group $_instanceCurrentBlog = null;
    protected ?\Nebule\Library\Group $_instanceCurrentBlogPost = null;
    protected ?\Nebule\Library\Group $_instanceCurrentBlogPage = null;
    protected array $_listSigners = array();
    protected array $_listTypes = array();

    protected function _initialisation(): void {
        $this->_unlocked = $this->_entitiesInstance->getConnectedEntityIsUnlocked();
        $this->_socialClass = $this->getFilterInput(Displays::COMMAND_SOCIAL, FILTER_FLAG_ENCODE_LOW);
        $this->_instanceBlogNodeRID = $this->_cacheInstance->newNodeByType(self::RID_BLOG_NODE);

        $this->_getCurrentItem(self::COMMAND_SELECT_BLOG, 'Blog', $this->_instanceCurrentBlog, $this->_getDefaultItem($this::RID_BLOG_DEFAULT));
        if (! is_a($this->_instanceCurrentBlog, 'Nebule\Library\Node') || $this->_instanceCurrentBlog->getID() == '0') {
            $this->_instanceCurrentBlog = null;
        }
        $this->_getCurrentBlogPost();
        $this->_getCurrentBlogPage();
        $this->_getCurrentItemFounders($this->_instanceCurrentBlog);
        $this->_getCurrentItemSocialList($this->_instanceCurrentBlog);
        $this->_instanceCurrentItem = $this->_instanceCurrentBlog;
    }

    protected function _getCurrentBlogPost(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (! is_a($this->_instanceCurrentBlog, 'Nebule\Library\Node')) {
            return;
        }
        $nid = $this->getFilterInput(self::COMMAND_SELECT_POST);
        if ($nid == '') {
            $nid = $this->_sessionInstance->getSessionStoreAsString('instanceCurrentBlogPost');
        }
        if ($nid == '') {
            return;
        }
        $this->_instanceCurrentBlogPost = $this->_cacheInstance->newGroup($nid);
        $this->_metrologyInstance->addLog('extract current blog post nid=' . $this->_instanceCurrentBlogPost->getID(), Metrology::LOG_LEVEL_AUDIT, __METHOD__, 'df3fcf87');
        $this->_sessionInstance->setSessionStoreAsString('instanceCurrentBlogPost', $nid);
    }

    protected function _getCurrentBlogPage(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (! is_a($this->_instanceCurrentBlog, 'Nebule\Library\Node')) {
            return;
        }
        $nid = $this->getFilterInput(self::COMMAND_SELECT_PAGE);
        if ($nid == '') {
            $nid = $this->_sessionInstance->getSessionStoreAsString('instanceCurrentBlogPage');
        }
        if ($nid == '') {
            return;
        }
        $this->_instanceCurrentBlogPage = $this->_cacheInstance->newGroup($nid);
        $this->_metrologyInstance->addLog('extract current blog page nid=' . $this->_instanceCurrentBlogPage->getID(), Metrology::LOG_LEVEL_AUDIT, __METHOD__, 'c7298189');
        $this->_sessionInstance->setSessionStoreAsString('instanceCurrentBlogPage', $nid);
    }



    public function getHookList(string $hookName, ?\Nebule\Library\Node $instance = null): array {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $nid = $this->_applicationInstance->getCurrentObjectID();
        if ($instance !== null) {
            $nid = $instance->getID();
        }
        $blogNID = '0';
        if ($this->_instanceCurrentBlog !== null) {
            $blogNID = $this->_instanceCurrentBlog->getID();
        }
        $hookArray = $this->getCommonHookList($hookName, $nid, 'Blogs', 'Blog');
        switch ($hookName) {
            case 'selfMenu':
            case 'selfMenuNeblog':
                if ($this->_displayInstance->getCurrentDisplayView() == self::MODULE_REGISTERED_VIEWS[1]) {
                    $hookArray[] = array(
                            'name' => '::rights',
                            'icon' => Displays::DEFAULT_ICON_IMODIFY,
                            'desc' => '',
                            'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                                    . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[7]
                                    . '&' . self::COMMAND_SELECT_BLOG . '=' . $blogNID
                                    . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                    );
                    if ($this->_unlocked) {
                        $hookArray[] = array(
                                'name' => '::modifyBlog',
                                'icon' => Displays::DEFAULT_ICON_IMODIFY,
                                'desc' => '',
                                'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                                        . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[3]
                                        . '&' . self::COMMAND_SELECT_BLOG . '=' . $blogNID
                                        . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                        );
                    }
                }
                if ($this->_displayInstance->getCurrentDisplayView() == self::MODULE_REGISTERED_VIEWS[8]
                    && $this->_unlocked) {
                    $hookArray[] = array(
                        'name' => '::removeBlog',
                        'icon' => Displays::DEFAULT_ICON_LX,
                        'desc' => '',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[4]
                            . '&' . self::COMMAND_SELECT_BLOG . '=' . $blogNID
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                    );
                }
                if ($this->_applicationInstance->getDisplayInstance()->getCurrentDisplayView() == $this::MODULE_REGISTERED_VIEWS[1]) {
                    $hookArray[] = array(
                        'name' => '::page:list',
                        'icon' => $this::MODULE_REGISTERED_ICONS[1],
                        'desc' => '',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[14]
                            . '&' . self::COMMAND_SELECT_BLOG . '=' . $blogNID
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                    );
                }
                if ($this->_applicationInstance->getDisplayInstance()->getCurrentDisplayView() == $this::MODULE_REGISTERED_VIEWS[9]) {
                    $hookArray[] = array(
                        'name' => '::modify',
                        'icon' => $this::MODULE_REGISTERED_ICONS[3],
                        'desc' => '',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[11]
                            . '&' . self::COMMAND_SELECT_BLOG . '=' . $blogNID
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                    );
                }
                if ($this->_applicationInstance->getDisplayInstance()->getCurrentDisplayView() == $this::MODULE_REGISTERED_VIEWS[11]) {
                    $hookArray[] = array(
                        'name' => '::returnToPost',
                        'icon' => $this::MODULE_REGISTERED_ICONS[0],
                        'desc' => '',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[9]
                            . '&' . self::COMMAND_SELECT_BLOG . '=' . $blogNID
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                    );
                }
                if ($this->_applicationInstance->getDisplayInstance()->getCurrentDisplayView() == $this::MODULE_REGISTERED_VIEWS[13]) {
                    $hookArray[] = array(
                        'name' => '::modify',
                        'icon' => $this::MODULE_REGISTERED_ICONS[3],
                        'desc' => '',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[16]
                            . '&' . self::COMMAND_SELECT_BLOG . '=' . $blogNID
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                    );
                }
                if ($this->_applicationInstance->getDisplayInstance()->getCurrentDisplayView() == $this::MODULE_REGISTERED_VIEWS[16]) {
                    $hookArray[] = array(
                        'name' => '::returnToPage',
                        'icon' => $this::MODULE_REGISTERED_ICONS[0],
                        'desc' => '',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[13]
                            . '&' . self::COMMAND_SELECT_BLOG . '=' . $blogNID
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                    );
                }
                /*if ($this->_applicationInstance->getDisplayInstance()->getCurrentDisplayView() == $this::MODULE_REGISTERED_VIEWS[14]
                    && $this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink', 'permitWriteObject', 'unlocked'))
                    && $blogNID != '0'
                ) {
                    $hookArray[] = array(
                        'name' => '::page:new',
                        'icon' => $this::MODULE_REGISTERED_ICONS[2],
                        'desc' => '',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[15]
                            . '&' . self::COMMAND_SELECT_BLOG . '=' . $blogNID
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                    );
                }*/
                break;

            case 'typeMenuEntity':
                $hookArray[] = array(
                    'name' => '::myBlogs',
                    'icon' => $this::MODULE_LOGO,
                    'desc' => '',
                    'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                        . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[0]
                        . '&' . Displays::COMMAND_SOCIAL . '=myself'
                        . '&' . References::COMMAND_SELECT_ENTITY . '=' . $nid
                        . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                );
                break;

            case 'selfBlog':
                if ($this->_instanceCurrentBlog !== null) {
                    if ($this->_unlocked && isset($this->_currentItemWritersList[$this->_entitiesInstance->getConnectedEntityEID()])) {
                        $hookArray[] = array(
                            'name' => '::post:new',
                            'icon' => $this::MODULE_REGISTERED_ICONS[2],
                            'desc' => '',
                            'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                                . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[10]
                                . '&' . $this::COMMAND_SELECT_BLOG . '=' . $nid
                                . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                        );
                    }
                    $hookArray[] = array(
                        'name' => '::refreshList',
                        'icon' => References::REF_IMG['synobj'],
                        'desc' => '',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this->_displayInstance->getCurrentDisplayView()
                            . '&' . $this::COMMAND_SELECT_BLOG . '=' . $nid
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                    );
                }
                break;

            case 'selfMenuBlogs':
                if ($this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink', 'permitWriteObject', 'unlocked'))) {
                    $hookArray[] = array(
                            'name' => '::blog:mod',
                            'icon' => Displays::DEFAULT_ICON_HELP,
                            'desc' => '',
                            'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                                    . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[3]
                                    . '&' . self::COMMAND_SELECT_BLOG . '=' . $nid
                                    . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                    );
                    $hookArray[] = array(
                            'name' => '::blog:del',
                            'icon' => Displays::DEFAULT_ICON_LD,
                            'desc' => '',
                            'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                                    . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[4]
                                    . '&' . self::COMMAND_SELECT_BLOG . '=' . $nid
                                    . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                    );
                    if ($this->_configurationInstance->checkBooleanOptions(array('permitSynchronizeLink', 'permitSynchronizeObject'))) {
                        $hookArray[] = array(
                                'name' => '::blog:sync',
                                'icon' => Displays::DEFAULT_ICON_SYNOBJ,
                                'desc' => '',
                                'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                                        . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[1]
                                        . '&' . self::COMMAND_SELECT_BLOG . '=' . $nid
                                        . '&' . self::COMMAND_ACTION_SYNC_BLOG
                                        . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                        );
                    }
                }
                break;
            case 'selfMenuBlog':
                if ($this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink', 'permitWriteObject', 'unlocked'))
                    && $blogNID != '0') {
                    $hookArray[] = array(
                            'name' => '::post:new',
                            'icon' => Displays::DEFAULT_ICON_ADDOBJ,
                            'desc' => '',
                            'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                                    . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[10]
                                    . '&' . self::COMMAND_SELECT_BLOG . '=' . $blogNID
                                    . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                    );
                    if ($this->_configurationInstance->checkBooleanOptions(array('permitSynchronizeLink', 'permitSynchronizeObject'))) {
                        $hookArray[] = array(
                                'name' => '::blog:sync',
                                'icon' => Displays::DEFAULT_ICON_SYNOBJ,
                                'desc' => '',
                                'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                                        . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[1]
                                        . '&' . self::COMMAND_SELECT_BLOG . '=' . $blogNID
                                        . '&' . self::COMMAND_ACTION_SYNC_BLOG
                                        . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                        );
                    }
                }
                if ($blogNID != '0') {
                    $hookArray[] = array(
                            'name' => '::page:list',
                            'icon' => Displays::DEFAULT_ICON_LSTOBJ,
                            'desc' => '',
                            'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                                    . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[14]
                                    . '&' . self::COMMAND_SELECT_BLOG . '=' . $blogNID
                                    . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                    );
                }
                break;
            case 'selfMenuPost':
                if ($this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink', 'permitWriteObject', 'permitSynchronizeLink', 'permitSynchronizeObject', 'unlocked'))
                    && $blogNID != '0' && $this->_instanceCurrentBlogPost !== null) {
                    $hookArray[] = array(
                            'name' => '::post:sync',
                            'icon' => Displays::DEFAULT_ICON_SYNOBJ,
                            'desc' => '',
                            'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                                    . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[9]
                                    . '&' . self::COMMAND_SELECT_BLOG . '=' . $blogNID
                                    . '&' . self::COMMAND_SELECT_POST . '=' . $this->_instanceCurrentBlogPost->getID()
                                    . '&' . self::COMMAND_ACTION_SYNC_POST
                                    . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                    );
                }
                break;
            case 'selfMenuPage':
                if ($this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink', 'permitWriteObject', 'permitSynchronizeLink', 'permitSynchronizeObject', 'unlocked'))
                    && $blogNID != '0' && $this->_instanceCurrentBlogPage !== null) {
                    $hookArray[] = array(
                            'name' => '::page:sync',
                            'icon' => Displays::DEFAULT_ICON_SYNOBJ,
                            'desc' => '',
                            'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                                    . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[13]
                                    . '&' . self::COMMAND_SELECT_BLOG . '=' . $blogNID
                                    . '&' . self::COMMAND_SELECT_POST . '=' . $this->_instanceCurrentBlogPage->getID()
                                    . '&' . self::COMMAND_ACTION_SYNC_PAGE
                                    . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                    );
                }
                break;

            case 'groupsOfObject':
                $hookArray = array_merge($hookArray, $this->_getHookListGroupsOfObject($nid));
                break;
        }
        return $hookArray;
    }


    /**
     * Construit la liste des liens de retour vers les blogs, articles et pages
     * qui contiennent l'objet donné.
     * Utilisé par le hook 'groupsOfObject' du module des objets pour la vue disp
     * avec l'argument URL dspgrp.
     *
     * @param string $nid
     * @return array
     */
    private function _getHookListGroupsOfObject(string $nid): array {
        $hookArray = array();
        if (!\Nebule\Library\Node::checkNID($nid)) {
            return $hookArray;
        }
        $socialClass = $this->_socialClass;
        if ($socialClass === '') {
            $socialClass = 'all';
        }
        $node = $this->_cacheInstance->newNode($nid);
        foreach ($this->_getListGroupsOfObject($node) as $groupID => $group) {
            // Si le groupe est un blog.
            if ($group->getHaveProperty(\Nebule\Library\References::RID_OBJECT_TYPE, \Nebule\Library\References::RID_OBJECT_GROUP, $socialClass, $this::RESTRICTED_CONTEXT)) {
                $hookArray[] = array(
                    'name' => $group->getName($socialClass),
                    'icon' => $this::MODULE_LOGO,
                    'desc' => '',
                    'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                        . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[1]
                        . '&' . self::COMMAND_SELECT_BLOG . '=' . $groupID
                        . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                );
                continue;
            }
            // Si le groupe est un article.
            if ($group->getHaveProperty(\Nebule\Library\References::RID_OBJECT_TYPE, \Nebule\Library\References::RID_OBJECT_GROUP, $socialClass, $this::POST_CONTEXT)) {
                $blogID = $this->_findBlogOfGroup($groupID, $this::RID_BLOG_POST, $socialClass);
                if ($blogID === '') {
                    continue;
                }
                $hookArray[] = array(
                    'name' => $group->getName($socialClass),
                    'icon' => $this::MODULE_LOGO,
                    'desc' => '',
                    'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                        . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[9]
                        . '&' . self::COMMAND_SELECT_BLOG . '=' . $blogID
                        . '&' . self::COMMAND_SELECT_POST . '=' . $groupID
                        . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                );
                continue;
            }
            // Si le groupe est une page.
            if ($group->getHaveProperty(\Nebule\Library\References::RID_OBJECT_TYPE, \Nebule\Library\References::RID_OBJECT_GROUP, $socialClass, $this::PAGE_CONTEXT)) {
                $blogID = $this->_findBlogOfGroup($groupID, $this::RID_BLOG_PAGE, $socialClass);
                if ($blogID === '') {
                    continue;
                }
                $hookArray[] = array(
                    'name' => $group->getName($socialClass),
                    'icon' => $this::MODULE_LOGO,
                    'desc' => '',
                    'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                        . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[13]
                        . '&' . self::COMMAND_SELECT_BLOG . '=' . $blogID
                        . '&' . self::COMMAND_SELECT_PAGE . '=' . $groupID
                        . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                );
            }
        }
        return $hookArray;
    }

    /**
     * Recherche le blog qui contient le groupe donné comme article ou page.
     * Le lien d'appartenance est typé par le RID donné en argument.
     * Retourne l'ID du blog, ou une chaîne vide si non trouvé.
     *
     * @param string $groupNID
     * @param string $typeRID
     * @param string $socialClass
     * @return string
     */
    private function _findBlogOfGroup(string $groupNID, string $typeRID, string $socialClass): string {
        $instance = $this->_cacheInstance->newGroup($groupNID);
        $links = $instance->getLinksOnFields('', '', 'f', '', $groupNID, $typeRID, '', $socialClass);
        foreach ($links as $link) {
            $parsed = $link->getParsed();
            $blog = $this->_cacheInstance->newGroup($parsed['bl/rl/nid1']);
            if ($blog->getHaveProperty(\Nebule\Library\References::RID_OBJECT_TYPE, \Nebule\Library\References::RID_OBJECT_GROUP, $socialClass, $this::RESTRICTED_CONTEXT)) {
                return $parsed['bl/rl/nid1'];
            }
        }
        return '';
    }
    public function getHookFunction(string $hookName, string $item, array $infos = []): ?\Nebule\Library\DisplayItemIconMessageSizeable {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        switch ($hookName) {
            case 'displayBlogMembers':
                if (!\Nebule\Library\Node::checkNID($item)) {
                    return null;
                }
                $instanceIcon = $this->_cacheInstance->newNodeByType($this::MODULE_REGISTERED_ICONS[1]);
                $node = $this->_cacheInstance->newNodeByType($item);
                $instance = new \Nebule\Library\DisplayObject($this->_applicationInstance);
                $this->_socialInstance->setList($this->_currentItemWritersList, $this->_socialClass);
                $instance->setSocial($this->_socialClass);
                $instance->setNID($node);
                $instance->setLink('?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                        . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[9]
                        . '&' . self::COMMAND_SELECT_BLOG . '=' . $this->_instanceCurrentBlog->getID()
                        . '&' . self::COMMAND_SELECT_POST . '=' . $item
                        . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID());
                $instance->setEnableColor(true);
                $instance->setEnableIcon(true);
                $instance->setEnableName(true);
                $instance->setEnableFlags(false);
                $instance->setEnableContent(false);
                $instance->setEnableJS(true);
                if (sizeof($this->_listSigners[$item]) != 0) {
                    $instance->setEnableRefs(true);
                    $instance->setRefs($this->_listSigners[$item]);
                } else
                    $instance->setEnableRefs(false);
                $instance->setTypeHookName('typeBlogs');
                $instance->setIcon($instanceIcon);
                return $instance;
                break;
            case 'displayPageMembers':
                if (!\Nebule\Library\Node::checkNID($item)) {
                    return null;
                }
                $instanceIcon = $this->_cacheInstance->newNodeByType($this::MODULE_REGISTERED_ICONS[1]);
                $node = $this->_cacheInstance->newNodeByType($item);
                $instance = new \Nebule\Library\DisplayObject($this->_applicationInstance);
                $this->_socialInstance->setList($this->_currentItemWritersList, $this->_socialClass);
                $instance->setSocial($this->_socialClass);
                $instance->setNID($node);
                $instance->setLink('?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                        . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[13]
                        . '&' . self::COMMAND_SELECT_BLOG . '=' . $this->_instanceCurrentBlog->getID()
                        . '&' . self::COMMAND_SELECT_PAGE . '=' . $item
                        . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID());
                $instance->setEnableColor(true);
                $instance->setEnableIcon(true);
                $instance->setEnableName(true);
                $instance->setEnableFlags(false);
                $instance->setEnableContent(false);
                $instance->setEnableJS(true);
                if (sizeof($this->_listSigners[$item]) != 0) {
                    $instance->setEnableRefs(true);
                    $instance->setRefs($this->_listSigners[$item]);
                } else
                    $instance->setEnableRefs(false);
                $instance->setTypeHookName('typePages');
                $instance->setIcon($instanceIcon);
                return $instance;
                break;
            default:
                return null;
        }
    }


    public function displayModule(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        switch ($this->_applicationInstance->getDisplayInstance()->getCurrentDisplayView()) {
            case $this::MODULE_REGISTERED_VIEWS[1]:
                if ($this->_instanceCurrentBlog !== null && $this->_instanceCurrentBlog->getID() != '0') {
                    $this->_displayItem('Blog');
                } else {
                    $this->_displayListItems('Blog', 'Blogs');
                }
                break;
            case $this::MODULE_REGISTERED_VIEWS[2]:
                $this->_displayItemCreateForm('Blog');
                break;
            case $this::MODULE_REGISTERED_VIEWS[3]:
                $this->_displayModifyItem('Blog');
                break;
            case $this::MODULE_REGISTERED_VIEWS[4]:
                $this->_displayRemoveItem('Blog');
                break;
            case $this::MODULE_REGISTERED_VIEWS[5]:
                $this->_displayGetItem('Blog', 'Blogs', $this::COMMAND_ACTION_GET_BLOG_NID, $this::COMMAND_ACTION_GET_BLOG_URL);
                break;
            case $this::MODULE_REGISTERED_VIEWS[6]:
                $this->_displaySynchroItem('Blog', $this::COMMAND_ACTION_GET_BLOG_NID);
                break;
            case $this::MODULE_REGISTERED_VIEWS[7]:
                $this->_displayRightsItem('Blog');
                break;
            case $this::MODULE_REGISTERED_VIEWS[8]:
                $this->_displayOptions();
                break;
            case $this::MODULE_REGISTERED_VIEWS[9]:
                $this->_displayPost();
                break;
            case $this::MODULE_REGISTERED_VIEWS[10]:
                $this->_displayNewPostOrPage('Post');
                break;
            case $this::MODULE_REGISTERED_VIEWS[11]:
                $this->_displayModPost();
                break;
            case $this::MODULE_REGISTERED_VIEWS[12]:
                $this->_displayDelPost();
                break;
            case $this::MODULE_REGISTERED_VIEWS[13]:
                $this->_displayPage();
                break;
            case $this::MODULE_REGISTERED_VIEWS[14]:
                $this->_displayPages();
                break;
            case $this::MODULE_REGISTERED_VIEWS[15]:
                $this->_displayNewPostOrPage('Page');
                break;
            case $this::MODULE_REGISTERED_VIEWS[16]:
                $this->_displayModPage();
                break;
            case $this::MODULE_REGISTERED_VIEWS[17]:
                $this->_displayDelPage();
                break;
            default:
                $this->_displayListItems('Blog', 'Blogs');
                break;
        }
    }

    public function displayModuleInline(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        switch ($this->_applicationInstance->getDisplayInstance()->getCurrentDisplayView()) {
            case $this::MODULE_REGISTERED_VIEWS[0]:
                $this->_displayListOrder('invert');
                $this->_display_InlineMyItems('Blogs');
                break;
            case $this::MODULE_REGISTERED_VIEWS[1]:
                $this->_displayListOrder('invert');
                if ($this->_instanceCurrentBlog !== null && $this->_instanceCurrentBlog->getID() != '0') {
                    $this->_display_InlineBlog();
                } else {
                    $this->_display_InlineMyItems('Blogs');
                }
                break;
            case $this::MODULE_REGISTERED_VIEWS[9]:
                $this->_display_InlinePost();
                break;
            case $this::MODULE_REGISTERED_VIEWS[11]:
                $this->_display_InlineModPost();
                break;
            case $this::MODULE_REGISTERED_VIEWS[13]:
                $this->_display_InlinePage();
                break;
            case $this::MODULE_REGISTERED_VIEWS[14]:
                $this->_display_InlinePages();
                break;
            case $this::MODULE_REGISTERED_VIEWS[16]:
                $this->_display_InlineModPage();
                break;
            case $this::MODULE_REGISTERED_VIEWS[7]:
                $this->_display_InlineRightsItem('Blog');
                break;
        }
    }



    public function headerStyle(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        /*?> FIXME

        .neblogModuleObjectsDescList1 { padding:5px; background:rgba(255,255,255,0.5); background-origin:border-box; color:#000000; clear:both; }
        .neblogModuleObjectsDescList2 { padding:5px; background:rgba(230,230,230,0.5); background-origin:border-box; color:#000000; clear:both; }
        .neblogModuleObjectsDescError { padding:5px; background:rgba(0,0,0,0.3); background-origin:border-box; clear:both; }
        .neblogModuleObjectsDescError .neblogModuleObjectsDescAttrib { font-style:italic; color:#202020; }
        .neblogModuleObjectsDescIcon { float:left; margin-right:5px; }
        .neblogModuleObjectsDescContent { min-width:300px; }
        .neblogModuleObjectsDescDate, .neblogModuleObjectsDescSigner { float:right; margin-left:10px; }
        .neblogModuleObjectsDescSigner a { color:#000000; }
        .neblogModuleObjectsDescValue { font-weight:bold; }
        .neblogModuleObjectsDescEmotion { font-weight:bold; }
        .neblogModuleObjectsDescEmotion img { height:16px; width:16px; }
        <?php*/
    }



    private function _display_InlineBlog(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_displaySimpleTitle('::posts', $this::MODULE_REGISTERED_ICONS[1]);

        if ($this->_socialClass == '') {
            $this->_socialClass = 'onlist';
        }
        $this->_socialInstance->setList($this->_currentItemWritersList, $this->_socialClass);
        if (! $this->_instanceCurrentBlog->getMarkClosed()) {
            $this->_socialClass = 'all';
        }
        $memberLinks = $this->_instanceCurrentBlog->getListTypedMembersLinks($this::RID_BLOG_POST, $this->_socialClass, $this->_currentItemWritersList);
        if ($this->_listOrder === 'invert') {
            $memberLinks = array_reverse($memberLinks);
        }

        $list = array();
        $this->_listSigners = array();
        foreach ($memberLinks as $link) {
            $nid = $link->getParsed()['bl/rl/nid2'];
            $list[$nid] = $nid;
            $this->_listSigners[$nid] = $link->getSignersEID();
        }

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $instanceList->setListHookName('displayBlogMembers');
        $instanceList->setListSize(12);
        $instanceList->setListItems($list);
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
        $instanceList->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
        $instanceList->setEnableWarnIfEmpty();
        $instanceList->display();
    }

    // Called by Modules::_display_InlineMyItems()
    protected function _displayListOfItems(array $links, string $socialClass = 'all', string $hookName = ''): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $blogsNID = array();
        $blogsSigners = array();
        foreach ($links as $link) {
            $nid = $link->getParsed()['bl/rl/nid1'];
            if (!$this->_filterItemByType($nid)) {
                continue;
            }
            $signers = $link->getSignersEID(); // FIXME get all signers
            $blogsNID[$nid] = $nid;
            foreach ($signers as $signer) {
                $blogsSigners[$nid][$signer] = $signer;
            }
        }
        $instanceIcon = $this->_cacheInstance->newNode($this::MODULE_REGISTERED_ICONS[0]);
        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        foreach ($blogsNID as $nid) {
            $instanceBlog = $this->_cacheInstance->newGroup($nid);
            $instance = new \Nebule\Library\DisplayObject($this->_applicationInstance);
            $instance->setSocial($socialClass);
            $instance->setNID($instanceBlog);
            $instance->setLink('?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                    . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[1]
                    . '&' . self::COMMAND_SELECT_BLOG . '=' . $nid
                    . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID());
            $instance->setEnableColor(true);
            $instance->setEnableIcon(true);
            $instance->setEnableName(true);
            //$instance->setName($instanceBlog->getName('all'));
            $instance->setEnableFlags(false);
            $instance->setEnableFlagState(false);
            $instance->setEnableFlagEmotions(false);
            $instance->setEnableFlagUnlocked(false);
            $instance->setEnableContent(false);
            $instance->setEnableJS(false);
            $instance->setEnableRefs(true);
            if (isset($blogsSigners[$nid]) && sizeof($blogsSigners[$nid]) > 0) {
                $instance->setEnableRefs(true);
                $instance->setRefs($blogsSigners[$nid]);
            } else
                $instance->setEnableRefs(false);
            //$instance->setSelfHookName($hookName);
            $instance->setEnableStatus(true);
            $instance->setStatus(
                $this->_translateInstance->getTranslate('::pages') . ':' . $this->_getCountPageNID($instanceBlog, $socialClass)
                . ' '
                . $this->_translateInstance->getTranslate('::posts') . ':' . $this->_getCountPostNID($instanceBlog, $socialClass)
            );
            $instance->setIcon($instanceIcon);
            $instanceList->addItem($instance);
        }
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
        $instanceList->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
        $instanceList->setEnableWarnIfEmpty(true);
        $instanceList->display();
    }
    protected function _filterItemByType(string $nid): bool { return true; }

    protected function _displayOptions(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_displayNotImplemented();
    }

    private function _displayPost(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_instanceCurrentBlogPost !== null) {
            $this->_displaySimpleTitle($this->_instanceCurrentBlogPost->getName('all'), $this::MODULE_REGISTERED_ICONS[0]); // FIXME not all
        }
        $this->_displayBackOrLoginLocal('::returnToBlog', $this::MODULE_REGISTERED_VIEWS[1], true);
        $this->_applicationInstance->getDisplayInstance()->registerInlineContentID('post');
    }

    private function _display_InlinePost(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_instanceCurrentBlogPost !== null) {
            $this->_displayContent($this->_instanceCurrentBlogPost, 'selfMenuPost', 'post');
            $this->_displayContentAnswers($this->_instanceCurrentBlogPost);
        } else
            $this->_displayNotSupported();
    }

    private function _displayNewPostOrPage(string $type): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_displaySimpleTitle('::' . strtolower($type) . ':new', $this::MODULE_REGISTERED_ICONS[2]);
        if ($type === 'Post') {
            $this->_displayBackOrLoginLocal('::post:list', $this::MODULE_REGISTERED_VIEWS[1], true);
        } else {
            $this->_displayBackOrLoginLocal('::page:list', $this::MODULE_REGISTERED_VIEWS[14], true);
        }

        if ($this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink', 'permitWriteObject', 'unlocked'))
            && $this->_instanceCurrentBlog !== null) {
            $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);

            $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instance->setType(\Nebule\Library\DisplayQuery::QUERY_STRING);
            $instance->setInputValue('');
            $instance->setInputName(\Nebule\Library\ActionsGroups::CREATE_MEMBER_NAME);
            $instance->setIconText(References::REFERENCE_NEBULE_OBJET_NOM);
            $instance->setWithFormOpen(true);
            $instance->setWithFormClose(false);
            $link = '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                . '&' . self::COMMAND_SELECT_BLOG . '=' . $this->_instanceCurrentBlog->getID()
                . '&' . \Nebule\Library\ActionsGroups::CREATE_MEMBER
                . '&' . \Nebule\Library\ActionsGroups::CREATE_MEMBER_IS_GROUP
                . '&' . References::COMMAND_SELECT_GROUP . '=' . $this->_instanceCurrentBlog->getID()
                . '&' . \Nebule\Library\ActionsGroups::CREATE_MEMBER_TYPE_MIME . '=' . References::REFERENCE_OBJECT_TEXT
                . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand();
            if ($type === 'Post') {
                $link .= '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[1]
                    . '&' . \Nebule\Library\ActionsGroups::CREATE_MEMBER_GROUP_TYPED . '=' . $this::RID_BLOG_POST
                    . '&' . \Nebule\Library\ActionsGroups::CREATE_MEMBER_CONTEXT . '=' . $this::POST_CONTEXT;
            } else {
                $link .= '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[14]
                    . '&' . \Nebule\Library\ActionsGroups::CREATE_MEMBER_GROUP_TYPED . '=' . $this::RID_BLOG_PAGE
                    . '&' . \Nebule\Library\ActionsGroups::CREATE_MEMBER_CONTEXT . '=' . $this::PAGE_CONTEXT;
            }
            $instance->setLink($link);
            $instance->setWithSubmit(false);
            $instance->setIconRID(\Nebule\Library\DisplayItemIconMessage::ICON_WARN_RID);
            $instanceList->addItem($instance);

            $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instance->setType(\Nebule\Library\DisplayQuery::QUERY_TEXTAREA);
            $instance->setInputValue('');
            $instance->setInputName(\Nebule\Library\ActionsGroups::CREATE_MEMBER_CONTENT);
            //$instance->setIconText('');
            $instance->setWithFormOpen(false);
            $instance->setWithFormClose(false);
            $instance->setWithSubmit(false);
            $instance->setHiddenInput1(\Nebule\Library\ActionsGroups::CREATE_MEMBER_CONTENT_INDEX, '0010000000000000.none.64');
            $instance->setIconRID(\Nebule\Library\DisplayItemIconMessage::ICON_WARN_RID);
            $instanceList->addItem($instance);

            if ($this->_configurationInstance->getOptionAsBoolean('permitProtectedObject')) {
                $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
                $instance->setType(\Nebule\Library\DisplayQuery::QUERY_SELECT);
                $instance->setInputName(\Nebule\Library\ActionsGroups::CREATE_MEMBER_PROTECTED);
                $instance->setIconText('::createProtected' . $type);
                $instance->setSelectList(array(
                        'n' => $this->_translateInstance->getTranslate('::no'),
                        'y' => $this->_translateInstance->getTranslate('::yes'),
                ));
                $instance->setWithFormOpen(false);
                $instance->setWithFormClose(false);
                $instance->setWithSubmit(false);
                $instanceList->addItem($instance);
            }

            if ($this->_configurationInstance->getOptionAsBoolean('permitObfuscatedLink')) {
                $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
                $instance->setType(\Nebule\Library\DisplayQuery::QUERY_SELECT);
                $instance->setInputName(\Nebule\Library\ActionsGroups::CREATE_MEMBER_OBFUSCATED);
                $instance->setIconText('::createObfuscated' . $type);
                $instance->setSelectList(array(
                    'n' => $this->_translateInstance->getTranslate('::no'),
                    'y' => $this->_translateInstance->getTranslate('::yes'),
                ));
                $instance->setWithFormOpen(false);
                $instance->setWithFormClose(false);
                $instance->setWithSubmit(false);
                $instanceList->addItem($instance);
            }

            $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instance->setType(\Nebule\Library\DisplayQuery::QUERY_TEXT);
            $instance->setMessage('::createThe' . $type);
            $instance->setInputValue('');
            $instance->setInputName($this->_translateInstance->getTranslate('::createThe' . $type));
            $instance->setIconText('::confirm');
            $instance->setWithFormOpen(false);
            $instance->setWithFormClose(true);
            $instance->setWithSubmit(true);
            $instance->setIconRID(\Nebule\Library\DisplayItemIconMessage::ICON_PLAY_RID);
            $instanceList->addItem($instance);

            $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
            $instanceList->setOnePerLine();
            $instanceList->display();
        } else
            $this->_displayNotPermit();
    }

    private function _displayModPost(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_instanceCurrentBlogPost !== null) {
            $this->_displaySimpleTitle($this->_instanceCurrentBlogPost->getName('all'), $this::MODULE_REGISTERED_ICONS[3]); // FIXME not all
        }
        $this->_displayBackOrLoginLocal('::returnToBlog', $this::MODULE_REGISTERED_VIEWS[9], true);
        $this->_applicationInstance->getDisplayInstance()->registerInlineContentID('post');
    }

    private function _display_InlineModPost(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_instanceCurrentBlogPost !== null) {
            $this->_displayContent($this->_instanceCurrentBlogPost, 'selfMenuPost', 'post', true);
        } else {
            $this->_displayNotSupported();
        }
    }

    private function _displayDelPost(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_displaySimpleTitle('::post:del', $this::MODULE_REGISTERED_ICONS[4]);
        $this->_displayBackOrLoginLocal('::returnToBlog', $this::MODULE_REGISTERED_VIEWS[1], true);
        $this->_displayNotImplemented(); // TODO
    }

    private function _displayPage(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_instanceCurrentBlogPage !== null) {
            $this->_displaySimpleTitle($this->_instanceCurrentBlogPage->getName('all'), $this::MODULE_REGISTERED_ICONS[0]); // FIXME not all
        }
        $this->_displayBackOrLoginLocal('::page:list', $this::MODULE_REGISTERED_VIEWS[14], true);
        $this->_applicationInstance->getDisplayInstance()->registerInlineContentID('page');
    }

    private function _display_InlinePage(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_instanceCurrentBlogPage !== null) {
            $this->_displayContent($this->_instanceCurrentBlogPage, 'selfMenuPage', 'page');
        } else {
            $this->_displayNotSupported();
        }
    }

    private function _displayPages(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_displaySimpleTitle('::page:list', $this::MODULE_REGISTERED_ICONS[4]);

        $blogNID = '0';
        if ($this->_instanceCurrentBlog !== null) {
            $blogNID = $this->_instanceCurrentBlog->getID();
        }

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $this->_displayAddButton($instanceList, '::returnToBlog', \Nebule\Library\DisplayItemIconMessage::TYPE_BACK,
            '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[1]
            . '&' . self::COMMAND_SELECT_BLOG . '=' . $blogNID
            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID());
        if ($this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink', 'permitWriteObject', 'unlocked'))) {
            $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
            $instanceIcon = $this->_cacheInstance->newNodeByType($this::MODULE_REGISTERED_ICONS[2]);
            $instance->setIcon($instanceIcon);
            $instance->setMessage('::page:new');
            $instance->setLink('?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[15]
                . '&' . self::COMMAND_SELECT_BLOG . '=' . $blogNID
                . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID());
            $instanceList->addItem($instance);
        } elseif ($this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink', 'permitWriteObject'))) {
            $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
            $instance->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_PLAY);
            $instance->setMessage('::login');
            $instance->setLink('?' . \Nebule\Library\References::COMMAND_SWITCH_APPLICATION . '=2'
                . '&' . References::COMMAND_APPLICATION_BACK . '=' . $this->_routerInstance->getApplicationIID()
                . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID());
            $instanceList->addItem($instance);
        }
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_SMALL);
        $instanceList->setEnableWarnIfEmpty(false);
        $instanceList->display();

        $this->_applicationInstance->getDisplayInstance()->registerInlineContentID('pages');
    }

    private function _display_InlinePages(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_socialClass == '') {
            $this->_socialClass = 'onlist';
        }
        $this->_socialInstance->setList($this->_currentItemWritersList, $this->_socialClass);
        if (! $this->_instanceCurrentBlog->getMarkClosed()) {
            $this->_socialClass = 'all';
        }
        $memberLinks = $this->_instanceCurrentBlog->getListTypedMembersLinks($this::RID_BLOG_PAGE, $this->_socialClass, $this->_currentItemWritersList);

        $list = array();
        $this->_listSigners = array();
        foreach ($memberLinks as $link) {
            $nid = $link->getParsed()['bl/rl/nid2'];
            $list[$nid] = $nid;
            $this->_listSigners[$nid] = $link->getSignersEID();
        }

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $instanceList->setListHookName('displayPageMembers');
        $instanceList->setListSize(12);
        $instanceList->setListItems($list);
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
        $instanceList->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
        $instanceList->setEnableWarnIfEmpty();
        $instanceList->display();
    }

    private function _displayModPage(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_instanceCurrentBlogPage !== null) {
            $this->_displaySimpleTitle($this->_instanceCurrentBlogPage->getName('all'), $this::MODULE_REGISTERED_ICONS[3]); // FIXME not all
        }
        $this->_displayBackOrLoginLocal('::page:list', $this::MODULE_REGISTERED_VIEWS[14], true);
        $this->_applicationInstance->getDisplayInstance()->registerInlineContentID('page');
    }

    private function _display_InlineModPage(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_instanceCurrentBlogPage !== null) {
            $this->_displayContent($this->_instanceCurrentBlogPage, 'selfMenuPage', 'page', true);
        } else {
            $this->_displayNotSupported();
        }
    }

    private function _displayDelPage(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_displaySimpleTitle('::page:del', $this::MODULE_REGISTERED_ICONS[4]);
        $this->_displayBackOrLoginLocal('::page:list', $this::MODULE_REGISTERED_VIEWS[14], true);
        $this->_displayNotImplemented(); // TODO
    }



    // Common functions
    private function _getLinksF(array &$links, \Nebule\Library\Node $nid1, string $nid3, bool $withOrder = false, string $socialClass = ''): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $filter = array(
            'bl/rl/req' => 'f',
            'bl/rl/nid1' => $nid1->getID(),
            'bl/rl/nid3' => $nid3,
            'bl/rl/nid4' => '',
        );
        if ($withOrder) {
            unset($filter['bl/rl/nid4']);
            $filter['bl/rl/nid5'] = '';
        }
        if ($socialClass === 'onlist') {
            $this->_socialInstance->setList(array($this->_entitiesInstance->getGhostEntityEID()), 'onlist');
        }
        $nid1->getLinks($links, $filter, $socialClass);
        if ($socialClass === 'onlist') {
            $this->_socialInstance->unsetList('onlist');
        }
    }

    private function _getOnLinksNID2(array &$links): array {
        $list = array();
        foreach ($links as $link) {
            $oid = $link->getParsed()['bl/rl/nid2'];
            $nid = $oid;
            if (isset($link->getParsed()['bl/rl/nid4'])) {
                $nid = $link->getParsed()['bl/rl/nid4'];
            }
            $list[$nid] = $oid;
        }
        return $list;
    }

    private function _displayBackOrLoginLocal(string $backMessage, string $backView, bool $addBlog = false): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $addURL = '';

        $blogNID = '0';
        if ($this->_instanceCurrentBlog !== null) {
            $blogNID = $this->_instanceCurrentBlog->getID();
        }

        if ($addBlog) {
            $addURL = '&' . self::COMMAND_SELECT_BLOG . '=' . $blogNID;
        }

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
        $instance->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_BACK);
        $instance->setMessage($backMessage);
        $instance->setLink('?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $backView
            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
            . $addURL);
        $instanceList->addItem($instance);
        if (!$this->_unlocked) {
            $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
            $instance->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_PLAY);
            $instance->setMessage('::login');
            $instance->setLink('?' . \Nebule\Library\References::COMMAND_SWITCH_APPLICATION . '=2'
                . '&' . References::COMMAND_APPLICATION_BACK . '=' . $this->_routerInstance->getApplicationIID());
            $instanceList->addItem($instance);
        }
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_SMALL);
        $instanceList->setEnableWarnIfEmpty(false);
        $instanceList->display();
    }

    private function _displayAddButton(\Nebule\Library\DisplayList $instanceList, string $message, string $type, string $link, string $title = ''): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
        $instance->setMessage($message);
        $instance->setType($type);
        $instance->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
        $instance->setLink($link);
        if ($title !== '') {
            $instance->setIconText($title);
        }
        $instanceList->addItem($instance);
    }

    private function _displayContent(\Nebule\Library\Group $nid, string $hook, string $type = 'post', bool $displayNode = false): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($displayNode) {
            $instance = new \Nebule\Library\DisplayObject($this->_applicationInstance);
            $instance->setNID($nid);
            $instance->setEnableColor(true);
            $instance->setEnableIcon(true);
            $instance->setEnableName(true);
            $instance->setEnableRefs(false);
            $instance->setEnableNID(false);
            $instance->setEnableFlags(true);
            $instance->setEnableFlagProtection(false);
            $instance->setEnableFlagObfuscate(true);
            $instance->setEnableFlagState(false);
            $instance->setEnableFlagEmotions(false);
            $instance->setEnableStatus(true);
            $typeName = ($type === 'post') ? '::post' : '::page';
            $instance->setStatus($typeName);
            $instance->setEnableContent(false);
            $instance->setEnableJS(false);
            $instance->setEnableLink(true);
            $instance->setSelfHookName($hook);
            $instance->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
            $instance->display();
        }

        $links = $this->_getLinksContentOID($nid, 'onlist', $this->_currentItemWritersList);
        foreach ($links as $i => $link) {
            $oid = $link->getParsed()['bl/rl/nid2'];
            $instance = $this->_cacheInstance->newNodeByType($oid);
            $this->_displayContentBlock($instance, $displayNode);
        }
    }

    private function _displayContentBlock(\Nebule\Library\Node $oid, bool $displayNode = false): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($displayNode) {
            $instance = new \Nebule\Library\DisplayObject($this->_applicationInstance);
            $instance->setNID($oid);
            $instance->setEnableColor(true);
            $instance->setEnableIcon(true);
            $instance->setEnableName(true);
            $instance->setEnableRefs(false);
            $instance->setEnableNID(false);
            $instance->setEnableFlags(true);
            $instance->setEnableFlagProtection(true);
            $instance->setEnableFlagObfuscate(true);
            $instance->setEnableFlagState(true);
            $instance->setEnableFlagEmotions(false);
            $instance->setEnableStatus(true);
            $instance->setStatus('::content');
            $instance->setEnableContent(false);
            $instance->setEnableJS(false);
            $instance->setEnableLink(true);
            $instance->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
            $instance->display();
        }

        switch ($oid->getType()) {
            case References::REFERENCE_OBJECT_TEXT:
                \Nebule\Library\DisplayWikiSimple::display($oid->getContent());
                break;
            case References::REFERENCE_OBJECT_PNG:
            case References::REFERENCE_OBJECT_JPEG:
                $this->_displayContentImage($oid);
                break;
            default:
                $this->_displayNotSupported();
        }
    }

    private function _displayContentText(\Nebule\Library\Node $nid): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $content = \Nebule\Library\DisplayWikiSimple::parse($nid->getContent());
        echo '<div class="simpleWiki">' . "\n" . $content . "\n</div>\n";
    }

    private function _displayContentImage(\Nebule\Library\Node $nid): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_displayNotImplemented(); // TODO
    }

    private function _displayContentAnswers(\Nebule\Library\Group $nid): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_displaySimpleTitle('::answ:list', $this::MODULE_REGISTERED_ICONS[1]);
        if ($this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink', 'permitWriteObject', 'unlocked'))
            && isset($this->_currentItemFollowersList[$this->_entitiesInstance->getConnectedEntityEID()])
            && $this->_instanceCurrentBlog !== null) {
            $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);

            $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instance->setType(\Nebule\Library\DisplayQuery::QUERY_TEXTAREA);
            $instance->setInputValue('');
            $instance->setInputName(\Nebule\Library\ActionsGroups::CREATE_MEMBER_CONTENT);
            //$instance->setIconText(References::REFERENCE_NEBULE_OBJET_NOM);
            $instance->setWithFormOpen(true);
            $instance->setWithFormClose(false);
            $link = '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[9]
                . '&' . self::COMMAND_SELECT_BLOG . '=' . $this->_instanceCurrentBlog->getID()
                . '&' . self::COMMAND_SELECT_POST . '=' . $nid->getID()
                . '&' . \Nebule\Library\ActionsGroups::CREATE_MEMBER
                . '&' . \Nebule\Library\ActionsGroups::CREATE_MEMBER_GROUP_TYPED . '=' . $this::RID_BLOG_ANSWER
                . '&' . \Nebule\Library\ActionsGroups::CREATE_MEMBER_TYPE_MIME . '=' . References::REFERENCE_OBJECT_TEXT
                . '&' . References::COMMAND_SELECT_GROUP . '=' . $nid->getID()
                . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand();
            $instance->setLink($link);
            $instance->setTextareaRows(3);
            $instance->setWithSubmit(false);
            $instance->setIconRID(\Nebule\Library\DisplayItemIconMessage::ICON_WARN_RID);
            $instanceList->addItem($instance);

            if ($this->_configurationInstance->getOptionAsBoolean('permitProtectedObject')) {
                $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
                $instance->setType(\Nebule\Library\DisplayQuery::QUERY_SELECT);
                $instance->setInputName(\Nebule\Library\ActionsGroups::CREATE_MEMBER_PROTECTED);
                $instance->setIconText('::createProtectedComment');
                $instance->setSelectList(array(
                        'n' => $this->_translateInstance->getTranslate('::no'),
                        'y' => $this->_translateInstance->getTranslate('::yes'),
                ));
                $instance->setWithFormOpen(false);
                $instance->setWithFormClose(false);
                $instance->setWithSubmit(false);
                $instanceList->addItem($instance);
            }

            if ($this->_configurationInstance->getOptionAsBoolean('permitObfuscatedLink')) {
                $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
                $instance->setType(\Nebule\Library\DisplayQuery::QUERY_SELECT);
                $instance->setInputName(\Nebule\Library\ActionsGroups::CREATE_MEMBER_OBFUSCATED);
                $instance->setIconText('::createObfuscatedComment');
                $instance->setSelectList(array(
                        'n' => $this->_translateInstance->getTranslate('::no'),
                        'y' => $this->_translateInstance->getTranslate('::yes'),
                ));
                $instance->setWithFormOpen(false);
                $instance->setWithFormClose(false);
                $instance->setWithSubmit(false);
                $instanceList->addItem($instance);
            }

            $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instance->setType(\Nebule\Library\DisplayQuery::QUERY_TEXT);
            $instance->setMessage('::createTheComment');
            $instance->setInputValue('');
            $instance->setInputName($this->_translateInstance->getTranslate('::createTheComment'));
            $instance->setIconText('::confirm');
            $instance->setWithFormOpen(false);
            $instance->setWithFormClose(true);
            $instance->setWithSubmit(true);
            $instance->setIconRID(\Nebule\Library\DisplayItemIconMessage::ICON_PLAY_RID);
            $instanceList->addItem($instance);

            $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
            $instanceList->setOnePerLine();
            $instanceList->display();
        }

        // List of answers
        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $instanceList->setRatio(\Nebule\Library\DisplayItem::RATIO_LONG);
        $list = $this->_getLinksAnswerOID($nid, 'all'); //FIXME not all
        foreach ($list as $link) {
            $parsedLink = $link->getParsed();
            $blogAnswerNID = $parsedLink['bl/rl/nid2'];
            $blogAnswerSID = $parsedLink['bs/rs1/eid'];
            $blogInstance = $this->_cacheInstance->newNodeByType($blogAnswerNID);
            $instance = new \Nebule\Library\DisplayObject($this->_applicationInstance);
            $instance->setNID($blogInstance);
            $instance->setEnableLink(false);
            $instance->setEnableColor(true);
            $instance->setEnableIcon(false);
            $instance->setEnableName(true);
            $instance->setEnableFlags(true);
            $instance->setEnableFlagState(false);
            $instance->setEnableFlagProtection(true);
            $instance->setEnableFlagObfuscate(true);
            $instance->setEnableFlagEmotions(true);
            $instance->setEnableStatus(false);
            $instance->setEnableContent(true);
            $instance->setEnableJS(false);
            $instance->setEnableRefs(true);
            $instance->setRefs(array($blogAnswerSID));
            $instanceList->addItem($instance);
        }
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
        $instanceList->setEnableWarnIfEmpty();
        $instanceList->setOnePerLine(true);
        $instanceList->display();
    }



    private function _getLinksPostNID(\Nebule\Library\Group $blog, string $socialClass = 'self'): array {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $blog->getListTypedMembersLinks($this::RID_BLOG_POST, $socialClass, $this->_currentItemWritersList);
    }
    private function _getCountPostNID(\Nebule\Library\Group $blog, string $socialClass = 'self'): int {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return sizeof($this->_getLinksPostNID($blog, $socialClass));
    }
    private function _getLinksContentOID(\Nebule\Library\Group $post, string $socialClass = 'self', array $socialListID = array()): array {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $post->getListMembersLinks($socialClass, $socialListID);
    }



    private function _getLinksAnswerOID(\Nebule\Library\Group $post, string $socialClass = 'self'): array {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $post->getListTypedMembersLinks($this::RID_BLOG_ANSWER, $socialClass, $this->_currentItemFollowersList);
        /*$links = array();
        $this->_getLinksF($links, $post, self::RID_BLOG_ANSWER, false, $socialClass);
        return $links;*/
    }



    private function _getLinksPageNID(\Nebule\Library\Group $blog, string $socialClass = 'self'): array {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $blog->getListTypedMembersLinks($this::RID_BLOG_PAGE, $socialClass, $this->_currentItemWritersList);
    }
    private function _getCountPageNID(\Nebule\Library\Group $blog, string $socialClass = 'self'): int {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return sizeof($this->_getLinksPageNID($blog, $socialClass));
    }



    public CONST array TRANSLATE_TABLE = [
        'en-en' => [
            '::ModuleName' => 'Blogs module',
            '::MenuName' => 'Blogs',
            '::ModuleDescription' => 'Blogs management module',
            '::ModuleHelp' => 'This module permit to see and manage blogs, their posts and pages.',
            '::AppTitle1' => 'Blogs',
            '::AppDesc1' => 'Manage blogs',
            '::posts' => 'Posts',
            '::post' => 'Post',
            '::content' => 'Content',
            '::pages' => 'Pages',
            '::page' => 'Page',
            '::answers' => 'Answers',
            '::blog:disp' => 'Display the blog',
            '::blog:list' => 'List of blogs',
            '::blog:listall' => 'List of all blogs',
            '::blog:new' => 'New blog',
            '::CreateBlog' => 'Create the blog',
            '::blog:getExisting' => 'Get an existing blog',
            '::blog:mod' => 'Modify the blog',
            '::blog:del' => 'Delete the blog',
            '::blog:sync' => 'Synchronize the blog',
            '::blog:default' => 'Default blog',
            '::blog:rights' => 'Authorizations on blog',
            '::post:list' => 'List of posts',
            '::post:disp' => 'Display post',
            '::post:new' => 'New post',
            '::post:mod' => 'Modify the post',
            '::post:del' => 'Delete the post',
            '::post:sync' => 'Synchronize the post',
            '::post:rights' => 'Authorizations on post',
            '::page:list' => 'List of pages',
            '::page:disp' => 'Display page',
            '::page:new' => 'New page',
            '::page:mod' => 'Modify the page',
            '::page:del' => 'Delete the page',
            '::page:sync' => 'Synchronize the page',
            '::page:rights' => 'Authorizations on page',
            '::answ:list' => 'List of answers',
            '::about:title' => 'About',
        ],
    ];
}
