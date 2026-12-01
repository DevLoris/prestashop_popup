<?php
/**
 * Flaveo Popup
 *
 * @author    Loris Pinna <https://lorispinna.com>
 * @copyright Loris Pinna
 * @license   Proprietary
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class FlaveoPopupItem extends ObjectModel
{
    const TABLE = 'flaveo_popup';

    /** Folder (inside /img) holding the uploaded pictures */
    const IMG_FOLDER = 'flaveo_popup';

    /** Page types that can be targeted (= FrontController::$php_self) */
    const PAGE_TYPES = ['index', 'category', 'product', 'cms', 'cart', 'search'];

    /** Never shown there, whatever the settings: do not disturb the checkout */
    const EXCLUDED_PAGES = ['order', 'order-confirmation'];

    const LAYOUTS = ['left', 'right', 'top', 'bottom'];
    const TRIGGERS = ['delay', 'scroll', 'exit'];
    const DEVICES = ['all', 'desktop', 'mobile'];

    /** @var bool */
    public $active = true;
    /** @var string|null */
    public $date_start;
    /** @var string|null */
    public $date_end;

    /** @var string all|selected */
    public $page_mode = 'all';
    /** @var string Comma separated list of PAGE_TYPES */
    public $page_types = '';
    /** @var string Comma separated ids, empty = every product */
    public $product_ids = '';
    /** @var string Comma separated ids, empty = every category */
    public $category_ids = '';
    /** @var string Comma separated ids, empty = every CMS page */
    public $cms_ids = '';

    /** @var string left|right|top|bottom (image position) */
    public $layout = 'left';
    /** @var string File name inside /img/flaveo_popup/ */
    public $image = '';
    /** @var string */
    public $bg_color = '#ffffff';
    /** @var string */
    public $text_color = '#222222';
    /** @var string */
    public $button_bg = '#222222';
    /** @var string */
    public $button_color = '#ffffff';
    /** @var int Max width in px */
    public $max_width = 720;

    /** @var string delay|scroll|exit */
    public $trigger_type = 'delay';
    /** @var int Seconds (delay) or percentage (scroll) */
    public $trigger_value = 3;
    /** @var string all|desktop|mobile */
    public $devices = 'all';
    /** @var int Days before a closed popup is shown again (0 = browser session) */
    public $cookie_days = 7;
    /** @var string Regenerated on each save so an edited popup is shown again */
    public $cookie_key = '';
    /** @var int */
    public $position = 0;
    /** @var string */
    public $date_add;
    /** @var string */
    public $date_upd;

    /** @var string|array */
    public $title;
    /** @var string|array */
    public $content;
    /** @var string|array */
    public $button_label;
    /** @var string|array */
    public $link;

    public static $definition = [
        'table' => self::TABLE,
        'primary' => 'id_flaveo_popup',
        'multilang' => true,
        'fields' => [
            'active' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'date_start' => ['type' => self::TYPE_DATE, 'allow_null' => true],
            'date_end' => ['type' => self::TYPE_DATE, 'allow_null' => true],
            'page_mode' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 16],
            'page_types' => ['type' => self::TYPE_STRING, 'size' => 255],
            'product_ids' => ['type' => self::TYPE_STRING],
            'category_ids' => ['type' => self::TYPE_STRING],
            'cms_ids' => ['type' => self::TYPE_STRING],
            'layout' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 16],
            'image' => ['type' => self::TYPE_STRING, 'validate' => 'isFileName', 'size' => 255],
            'bg_color' => ['type' => self::TYPE_STRING, 'validate' => 'isColor', 'size' => 32, 'required' => true],
            'text_color' => ['type' => self::TYPE_STRING, 'validate' => 'isColor', 'size' => 32, 'required' => true],
            'button_bg' => ['type' => self::TYPE_STRING, 'validate' => 'isColor', 'size' => 32, 'required' => true],
            'button_color' => ['type' => self::TYPE_STRING, 'validate' => 'isColor', 'size' => 32, 'required' => true],
            'max_width' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'trigger_type' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 16],
            'trigger_value' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'devices' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 16],
            'cookie_days' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'cookie_key' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 32],
            'position' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'date_add' => ['type' => self::TYPE_DATE, 'validate' => 'isDate'],
            'date_upd' => ['type' => self::TYPE_DATE, 'validate' => 'isDate'],

            // Lang fields
            'title' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isGenericName', 'size' => 255],
            'content' => ['type' => self::TYPE_HTML, 'lang' => true, 'validate' => 'isCleanHtml'],
            'button_label' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isGenericName', 'size' => 128],
            'link' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isUrl', 'size' => 512],
        ],
    ];

    /**
     * $nullValues stays false: with true, PrestaShop turns every empty string
     * into NULL (NOT NULL columns like page_types or image would fail).
     * Empty dates are already stored as NULL thanks to their "allow_null".
     */
    public function add($autoDate = true, $nullValues = false)
    {
        $this->normalize();
        if (!$this->position) {
            $this->position = self::getNextPosition();
        }

        return parent::add($autoDate, $nullValues);
    }

    public function update($nullValues = false)
    {
        $this->normalize();

        return parent::update($nullValues);
    }

    public function delete()
    {
        $res = parent::delete();
        if ($res) {
            $this->deleteImage(true);
            self::cleanPositions();
        }

        return $res;
    }

    /**
     * Sanitizes the enum / list fields and regenerates the cookie key
     * so visitors see the edited popup again.
     */
    protected function normalize()
    {
        $this->date_start = empty($this->date_start) || strpos($this->date_start, '0000') === 0 ? null : $this->date_start;
        $this->date_end = empty($this->date_end) || strpos($this->date_end, '0000') === 0 ? null : $this->date_end;

        $this->page_mode = $this->page_mode === 'selected' ? 'selected' : 'all';
        $this->page_types = implode(',', array_values(array_intersect(self::PAGE_TYPES, self::splitList($this->page_types))));
        $this->product_ids = implode(',', self::splitIds($this->product_ids));
        $this->category_ids = implode(',', self::splitIds($this->category_ids));
        $this->cms_ids = implode(',', self::splitIds($this->cms_ids));

        $this->layout = in_array($this->layout, self::LAYOUTS, true) ? $this->layout : 'left';
        $this->trigger_type = in_array($this->trigger_type, self::TRIGGERS, true) ? $this->trigger_type : 'delay';
        $this->devices = in_array($this->devices, self::DEVICES, true) ? $this->devices : 'all';
        $this->max_width = min(1600, max(280, (int) $this->max_width ?: 720));
        $this->trigger_value = (int) $this->trigger_value;
        if ($this->trigger_type === 'scroll') {
            $this->trigger_value = min(100, $this->trigger_value);
        }

        $this->cookie_key = substr(md5(uniqid('', true)), 0, 12);
    }

    /* ------------------------------------------------------------------ */
    /* Image                                                              */
    /* ------------------------------------------------------------------ */

    public static function getImageDir()
    {
        return _PS_IMG_DIR_ . self::IMG_FOLDER . '/';
    }

    public static function getImageUrl($file)
    {
        if (empty($file) || !is_file(self::getImageDir() . $file)) {
            return '';
        }

        return Context::getContext()->link->getMediaLink(_PS_IMG_ . self::IMG_FOLDER . '/' . $file);
    }

    public function deleteImage($forceDelete = false)
    {
        if (!empty($this->image)) {
            $path = self::getImageDir() . basename($this->image);
            if (is_file($path)) {
                @unlink($path);
            }
        }
        $this->image = '';

        // Direct query: no cookie key regeneration, no full update
        if ($this->id && !$forceDelete) {
            return Db::getInstance()->update(self::TABLE, ['image' => ''], 'id_flaveo_popup = ' . (int) $this->id);
        }

        return true;
    }

    /* ------------------------------------------------------------------ */
    /* Front selection                                                    */
    /* ------------------------------------------------------------------ */

    /**
     * Popups active right now, ordered by position.
     *
     * @param int $idLang
     *
     * @return array
     */
    public static function getCurrentPopups($idLang)
    {
        $now = pSQL(date('Y-m-d H:i:s'));
        $sql = new DbQuery();
        $sql->select('p.*, pl.title, pl.content, pl.button_label, pl.link')
            ->from(self::TABLE, 'p')
            ->innerJoin(self::TABLE . '_lang', 'pl', 'pl.id_flaveo_popup = p.id_flaveo_popup AND pl.id_lang = ' . (int) $idLang)
            ->where('p.active = 1')
            ->where('(p.date_start IS NULL OR p.date_start <= \'' . $now . '\')')
            ->where('(p.date_end IS NULL OR p.date_end >= \'' . $now . '\')')
            ->orderBy('p.position ASC');

        $rows = Db::getInstance(_PS_USE_SQL_SLAVE_)->executeS($sql);

        return is_array($rows) ? $rows : [];
    }

    /**
     * Does the popup target the given page?
     *
     * @param array $row Popup row
     * @param string $page FrontController::$php_self
     * @param int $idObject id_product / id_category / id_cms of the page (0 if none)
     *
     * @return bool
     */
    public static function matchesPage(array $row, $page, $idObject)
    {
        if (in_array($page, self::EXCLUDED_PAGES, true)) {
            return false;
        }
        if ($row['page_mode'] !== 'selected') {
            return true;
        }
        if (!in_array($page, self::splitList($row['page_types']), true)) {
            return false;
        }

        $listField = [
            'product' => 'product_ids',
            'category' => 'category_ids',
            'cms' => 'cms_ids',
        ];
        if (!isset($listField[$page])) {
            return true;
        }

        $ids = self::splitIds($row[$listField[$page]]);

        return empty($ids) || in_array((int) $idObject, $ids, true);
    }

    /**
     * @return string[]
     */
    public static function splitList($value)
    {
        if (is_array($value)) {
            return array_values(array_filter(array_map('trim', $value)));
        }

        return array_values(array_filter(array_map('trim', explode(',', (string) $value))));
    }

    /**
     * "12, 15 ;18" -> [12, 15, 18]
     *
     * @return int[]
     */
    public static function splitIds($value)
    {
        $ids = array_map('intval', preg_split('/[^0-9]+/', (string) $value, -1, PREG_SPLIT_NO_EMPTY));

        return array_values(array_unique(array_filter($ids)));
    }

    /* ------------------------------------------------------------------ */
    /* Admin helpers                                                      */
    /* ------------------------------------------------------------------ */

    /**
     * Status label key for the admin list.
     *
     * @return string running|scheduled|expired|disabled
     */
    public static function computeStatus($active, $dateStart, $dateEnd)
    {
        if (!$active) {
            return 'disabled';
        }
        $now = time();
        if (!empty($dateStart) && strpos($dateStart, '0000') !== 0 && strtotime($dateStart) > $now) {
            return 'scheduled';
        }
        if (!empty($dateEnd) && strpos($dateEnd, '0000') !== 0 && strtotime($dateEnd) < $now) {
            return 'expired';
        }

        return 'running';
    }

    public static function getNextPosition()
    {
        $max = Db::getInstance()->getValue('SELECT MAX(`position`) FROM `' . _DB_PREFIX_ . self::TABLE . '`');

        return $max === null || $max === false ? 0 : (int) $max + 1;
    }

    /**
     * Drag & drop handler used by the admin list.
     */
    public function updatePosition($way, $position)
    {
        $current = Db::getInstance()->getValue(
            'SELECT `position` FROM `' . _DB_PREFIX_ . self::TABLE . '` WHERE `id_flaveo_popup` = ' . (int) $this->id
        );
        if ($current === false || $current === null) {
            return false;
        }

        $table = '`' . _DB_PREFIX_ . self::TABLE . '`';
        $position = (int) $position;
        $current = (int) $current;

        return Db::getInstance()->execute(
            'UPDATE ' . $table . ' SET `position` = `position` ' . ($way ? '- 1' : '+ 1') .
            ' WHERE `position` ' . ($way
                ? '> ' . $current . ' AND `position` <= ' . $position
                : '< ' . $current . ' AND `position` >= ' . $position)
        ) && Db::getInstance()->execute(
            'UPDATE ' . $table . ' SET `position` = ' . $position .
            ' WHERE `id_flaveo_popup` = ' . (int) $this->id
        );
    }

    public static function cleanPositions()
    {
        $ids = Db::getInstance()->executeS(
            'SELECT `id_flaveo_popup` FROM `' . _DB_PREFIX_ . self::TABLE . '` ORDER BY `position` ASC'
        );
        if (!$ids) {
            return true;
        }
        foreach ($ids as $i => $row) {
            Db::getInstance()->update(
                self::TABLE,
                ['position' => (int) $i],
                '`id_flaveo_popup` = ' . (int) $row['id_flaveo_popup']
            );
        }

        return true;
    }
}
