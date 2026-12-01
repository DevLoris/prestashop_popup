<?php
/**
 * Flaveo Popup
 *
 * @author    Loris Pinna <https://lorispinna.com>
 * @copyright Loris Pinna
 * @license   Proprietary
 */

use PrestaShop\PrestaShop\Core\Module\WidgetInterface;

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/classes/FlaveoPopupItem.php';

class Flaveo_Popup extends Module implements WidgetInterface
{
    const ADMIN_CONTROLLER = 'AdminFlaveoPopup';

    /** @var bool Avoid rendering the popups twice (hook + widget) on the same page */
    protected static $rendered = false;

    public function __construct()
    {
        $this->name = 'flaveo_popup';
        $this->tab = 'front_office_features';
        $this->version = '1.0.0';
        $this->author = 'Loris Pinna';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = ['min' => '1.7.6.0', 'max' => _PS_VERSION_];

        parent::__construct();

        $this->displayName = $this->l('Flaveo - Popups');
        $this->description = $this->l('Affiche des popups programmables (image + texte + bouton), ciblées par page, avec plusieurs dispositions et déclencheurs.');
        $this->confirmUninstall = $this->l('Toutes les popups et leurs images seront supprimées. Continuer ?');
    }

    /* ------------------------------------------------------------------ */
    /* Install / uninstall                                                */
    /* ------------------------------------------------------------------ */

    public function install()
    {
        return parent::install()
            && $this->installDb()
            && $this->installImageDir()
            && $this->installTab()
            && $this->registerHook('displayBeforeBodyClosingTag')
            && $this->registerHook('actionFrontControllerSetMedia');
    }

    public function uninstall()
    {
        return $this->uninstallTab()
            && $this->uninstallDb()
            && $this->uninstallImageDir()
            && parent::uninstall();
    }

    protected function installDb()
    {
        $engine = _MYSQL_ENGINE_;
        $prefix = _DB_PREFIX_ . FlaveoPopupItem::TABLE;

        $queries = [
            "CREATE TABLE IF NOT EXISTS `{$prefix}` (
                `id_flaveo_popup` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
                `active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `date_start` DATETIME NULL DEFAULT NULL,
                `date_end` DATETIME NULL DEFAULT NULL,
                `page_mode` VARCHAR(16) NOT NULL DEFAULT 'all',
                `page_types` VARCHAR(255) NOT NULL DEFAULT '',
                `product_ids` TEXT NULL,
                `category_ids` TEXT NULL,
                `cms_ids` TEXT NULL,
                `layout` VARCHAR(16) NOT NULL DEFAULT 'left',
                `image` VARCHAR(255) NOT NULL DEFAULT '',
                `bg_color` VARCHAR(32) NOT NULL DEFAULT '#ffffff',
                `text_color` VARCHAR(32) NOT NULL DEFAULT '#222222',
                `button_bg` VARCHAR(32) NOT NULL DEFAULT '#222222',
                `button_color` VARCHAR(32) NOT NULL DEFAULT '#ffffff',
                `max_width` INT(10) UNSIGNED NOT NULL DEFAULT 720,
                `trigger_type` VARCHAR(16) NOT NULL DEFAULT 'delay',
                `trigger_value` INT(10) UNSIGNED NOT NULL DEFAULT 3,
                `devices` VARCHAR(16) NOT NULL DEFAULT 'all',
                `cookie_days` INT(10) UNSIGNED NOT NULL DEFAULT 7,
                `cookie_key` VARCHAR(32) NOT NULL DEFAULT '',
                `position` INT(10) UNSIGNED NOT NULL DEFAULT 0,
                `date_add` DATETIME NOT NULL,
                `date_upd` DATETIME NOT NULL,
                PRIMARY KEY (`id_flaveo_popup`),
                KEY `active_dates` (`active`, `date_start`, `date_end`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `{$prefix}_lang` (
                `id_flaveo_popup` INT(10) UNSIGNED NOT NULL,
                `id_lang` INT(10) UNSIGNED NOT NULL,
                `title` VARCHAR(255) NULL DEFAULT NULL,
                `content` TEXT NULL,
                `button_label` VARCHAR(128) NULL DEFAULT NULL,
                `link` VARCHAR(512) NULL DEFAULT NULL,
                PRIMARY KEY (`id_flaveo_popup`, `id_lang`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4",
        ];

        foreach ($queries as $sql) {
            if (!Db::getInstance()->execute($sql)) {
                return false;
            }
        }

        return true;
    }

    protected function uninstallDb()
    {
        $prefix = _DB_PREFIX_ . FlaveoPopupItem::TABLE;

        return Db::getInstance()->execute("DROP TABLE IF EXISTS `{$prefix}_lang`")
            && Db::getInstance()->execute("DROP TABLE IF EXISTS `{$prefix}`");
    }

    protected function installImageDir()
    {
        $dir = FlaveoPopupItem::getImageDir();
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
            $this->_errors[] = sprintf($this->l('Impossible de créer le dossier %s.'), $dir);

            return false;
        }
        // Protects the folder listing, like the core image folders
        if (!is_file($dir . 'index.php')) {
            @copy(__DIR__ . '/index.php', $dir . 'index.php');
        }

        return true;
    }

    protected function uninstallImageDir()
    {
        $dir = FlaveoPopupItem::getImageDir();
        if (!is_dir($dir)) {
            return true;
        }
        foreach (scandir($dir) as $file) {
            if ($file !== '.' && $file !== '..' && is_file($dir . $file)) {
                @unlink($dir . $file);
            }
        }
        @rmdir($dir);

        return true;
    }

    protected function installTab()
    {
        if (Tab::getIdFromClassName(self::ADMIN_CONTROLLER)) {
            return true;
        }

        $tab = new Tab();
        $tab->class_name = self::ADMIN_CONTROLLER;
        $tab->module = $this->name;
        $tab->active = 1;
        // "Apparence / Design" menu
        $tab->id_parent = (int) Tab::getIdFromClassName('AdminParentThemes');
        $tab->name = [];
        foreach (Language::getLanguages(false) as $lang) {
            $tab->name[$lang['id_lang']] = 'Popups';
        }

        return (bool) $tab->add();
    }

    protected function uninstallTab()
    {
        $idTab = (int) Tab::getIdFromClassName(self::ADMIN_CONTROLLER);
        if (!$idTab) {
            return true;
        }

        $tab = new Tab($idTab);

        return (bool) $tab->delete();
    }

    /**
     * "Configure" button -> popups list.
     */
    public function getContent()
    {
        Tools::redirectAdmin($this->context->link->getAdminLink(self::ADMIN_CONTROLLER));
    }

    /* ------------------------------------------------------------------ */
    /* Front                                                              */
    /* ------------------------------------------------------------------ */

    public function hookActionFrontControllerSetMedia($params)
    {
        $this->context->controller->registerStylesheet(
            'module-' . $this->name . '-style',
            'modules/' . $this->name . '/views/css/front.css',
            ['media' => 'all', 'priority' => 200]
        );

        $this->context->controller->registerJavascript(
            'module-' . $this->name . '-js',
            'modules/' . $this->name . '/views/js/front.js',
            ['position' => 'bottom', 'priority' => 200]
        );
    }

    public function hookDisplayBeforeBodyClosingTag($params)
    {
        return $this->renderWidget('displayBeforeBodyClosingTag', $params);
    }

    public function renderWidget($hookName = null, array $configuration = [])
    {
        if (!$this->active || self::$rendered) {
            return '';
        }

        $vars = $this->getWidgetVariables($hookName, $configuration);
        if (empty($vars['flaveo_popups'])) {
            return '';
        }

        self::$rendered = true;
        $this->smarty->assign($vars);

        return $this->fetch('module:' . $this->name . '/views/templates/hook/popup.tpl');
    }

    public function getWidgetVariables($hookName = null, array $configuration = [])
    {
        $idLang = (int) $this->context->language->id;
        list($page, $idObject) = $this->getCurrentPage();
        $popups = [];

        foreach (FlaveoPopupItem::getCurrentPopups($idLang) as $row) {
            $cookie = 'flaveo_pp_' . (int) $row['id_flaveo_popup'] . '_' . $row['cookie_key'];

            if (isset($_COOKIE[$cookie]) || !FlaveoPopupItem::matchesPage($row, $page, $idObject)) {
                continue;
            }

            $image = FlaveoPopupItem::getImageUrl($row['image']);
            $hasText = trim((string) $row['title']) !== '' || trim(strip_tags((string) $row['content'])) !== '';
            if ($image === '' && !$hasText) {
                continue;
            }

            $popups[] = [
                'id' => (int) $row['id_flaveo_popup'],
                'title' => (string) $row['title'],
                'content' => (string) $row['content'],
                'button_label' => (string) $row['button_label'],
                'link' => (string) $row['link'],
                'image' => $image,
                'layout' => $row['layout'],
                'bg_color' => $row['bg_color'],
                'text_color' => $row['text_color'],
                'button_bg' => $row['button_bg'],
                'button_color' => $row['button_color'],
                'max_width' => (int) $row['max_width'],
                'trigger' => $row['trigger_type'],
                'trigger_value' => (int) $row['trigger_value'],
                'devices' => $row['devices'],
                'cookie' => $cookie,
                'cookie_days' => (int) $row['cookie_days'],
            ];
        }

        return ['flaveo_popups' => $popups];
    }

    /**
     * @return array [php_self, id of the displayed product / category / CMS page]
     */
    protected function getCurrentPage()
    {
        $controller = $this->context->controller;
        $page = isset($controller->php_self) ? (string) $controller->php_self : '';

        $idKey = [
            'product' => 'id_product',
            'category' => 'id_category',
            'cms' => 'id_cms',
        ];
        $idObject = isset($idKey[$page]) ? (int) Tools::getValue($idKey[$page]) : 0;

        return [$page, $idObject];
    }
}
