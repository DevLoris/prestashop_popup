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

require_once _PS_MODULE_DIR_ . 'flaveo_popup/classes/FlaveoPopupItem.php';

class AdminFlaveoPopupController extends ModuleAdminController
{
    const DOMAIN = 'Modules.Flaveopopup.Admin';

    const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    public function __construct()
    {
        $this->bootstrap = true;
        $this->table = FlaveoPopupItem::TABLE;
        $this->identifier = 'id_flaveo_popup';
        $this->className = 'FlaveoPopupItem';
        $this->lang = true;
        $this->position_identifier = 'id_flaveo_popup';
        $this->_defaultOrderBy = 'position';
        $this->_defaultOrderWay = 'ASC';
        $this->allow_export = false;
        $this->multiple_fieldsets = true;

        parent::__construct();

        $this->addRowAction('edit');
        $this->addRowAction('duplicate');
        $this->addRowAction('delete');

        $this->bulk_actions = [
            'delete' => [
                'text' => $this->trans('Delete selected', [], 'Admin.Actions'),
                'icon' => 'icon-trash',
                'confirm' => $this->trans('Delete selected items?', [], 'Admin.Notifications.Warning'),
            ],
        ];

        $this->fields_list = [
            'id_flaveo_popup' => [
                'title' => 'ID',
                'align' => 'center',
                'class' => 'fixed-width-xs',
            ],
            'thumb' => [
                'title' => $this->t('Image'),
                'callback' => 'renderThumb',
                'search' => false,
                'orderby' => false,
                'align' => 'center',
            ],
            'title' => [
                'title' => $this->t('Titre'),
                'filter_key' => 'b!title',
            ],
            'pages' => [
                'title' => $this->t('Pages'),
                'callback' => 'renderPages',
                'search' => false,
                'orderby' => false,
            ],
            'layout' => [
                'title' => $this->t('Disposition'),
                'callback' => 'renderLayout',
                'search' => false,
                'align' => 'center',
            ],
            'trigger_type' => [
                'title' => $this->t('Déclencheur'),
                'callback' => 'renderTrigger',
                'search' => false,
            ],
            'date_start' => [
                'title' => $this->t('Début'),
                'type' => 'datetime',
                'callback' => 'renderDate',
            ],
            'date_end' => [
                'title' => $this->t('Fin'),
                'type' => 'datetime',
                'callback' => 'renderDate',
            ],
            'status' => [
                'title' => $this->t('État'),
                'callback' => 'renderStatus',
                'search' => false,
                'orderby' => false,
                'align' => 'center',
            ],
            'position' => [
                'title' => $this->t('Position'),
                'position' => 'position',
                'align' => 'center',
                'class' => 'fixed-width-md',
                'filter_key' => 'a!position',
            ],
            'active' => [
                'title' => $this->t('Activé'),
                'active' => 'status',
                'type' => 'bool',
                'align' => 'center',
                'class' => 'fixed-width-sm',
            ],
        ];

        // Aliases used by the callback-only columns
        $this->_select = 'a.`image` AS `thumb`, a.`page_mode` AS `pages`, a.`date_start` AS `status`';
    }

    /**
     * Shortcut for the module translation domain.
     */
    protected function t($string)
    {
        return $this->trans($string, [], self::DOMAIN);
    }

    public function setMedia($isNewTheme = false)
    {
        parent::setMedia($isNewTheme);
        $this->addJS(_MODULE_DIR_ . 'flaveo_popup/views/js/admin.js');
    }

    public function initPageHeaderToolbar()
    {
        if (empty($this->display)) {
            $this->page_header_toolbar_btn['new_popup'] = [
                'href' => self::$currentIndex . '&add' . $this->table . '&token=' . $this->token,
                'desc' => $this->t('Ajouter une popup'),
                'icon' => 'process-icon-new',
            ];
        }
        parent::initPageHeaderToolbar();
    }

    /* ------------------------------------------------------------------ */
    /* Labels                                                             */
    /* ------------------------------------------------------------------ */

    protected function pageTypeLabels()
    {
        return [
            'index' => $this->t('Accueil'),
            'category' => $this->t('Catégories'),
            'product' => $this->t('Produits'),
            'cms' => $this->t('Pages CMS'),
            'cart' => $this->t('Panier'),
            'search' => $this->t('Recherche'),
        ];
    }

    protected function layoutLabels()
    {
        return [
            'left' => $this->t('Image à gauche'),
            'right' => $this->t('Image à droite'),
            'top' => $this->t('Image en haut'),
            'bottom' => $this->t('Image en bas'),
        ];
    }

    /* ------------------------------------------------------------------ */
    /* List callbacks                                                     */
    /* ------------------------------------------------------------------ */

    public function renderThumb($value, $row)
    {
        $url = FlaveoPopupItem::getImageUrl($value);
        if ($url === '') {
            return '<span class="text-muted">—</span>';
        }

        return '<img src="' . Tools::safeOutput($url) . '" alt="" style="max-width:70px;max-height:50px;object-fit:cover;border-radius:3px;">';
    }

    public function renderPages($value, $row)
    {
        if ($row['page_mode'] !== 'selected') {
            return '<span class="label label-default">' . $this->t('Tout le site') . '</span>';
        }

        $labels = $this->pageTypeLabels();
        $lists = ['product' => 'product_ids', 'category' => 'category_ids', 'cms' => 'cms_ids'];
        $out = [];
        foreach (FlaveoPopupItem::splitList($row['page_types']) as $type) {
            if (!isset($labels[$type])) {
                continue;
            }
            $label = $labels[$type];
            if (isset($lists[$type])) {
                $ids = FlaveoPopupItem::splitIds($row[$lists[$type]]);
                if ($ids) {
                    $label .= ' (' . count($ids) . ')';
                }
            }
            $out[] = '<span class="label label-info">' . Tools::safeOutput($label) . '</span>';
        }

        return $out ? implode(' ', $out) : '<span class="label label-danger">' . $this->t('Aucune') . '</span>';
    }

    public function renderLayout($value, $row)
    {
        $icons = ['left' => '◧', 'right' => '◨', 'top' => '⬒', 'bottom' => '⬓'];
        $labels = $this->layoutLabels();

        return isset($labels[$value])
            ? '<span title="' . Tools::safeOutput($labels[$value]) . '" style="font-size:18px">' . $icons[$value] . '</span>'
            : '';
    }

    public function renderTrigger($value, $row)
    {
        $v = (int) $row['trigger_value'];
        switch ($value) {
            case 'scroll':
                return sprintf($this->t('Défilement %d %%'), $v);
            case 'exit':
                return $this->t('Intention de sortie');
            default:
                return $v ? sprintf($this->t('Après %d s'), $v) : $this->t('Immédiat');
        }
    }

    public function renderDate($value, $row)
    {
        if (empty($value) || strpos($value, '0000') === 0) {
            return '<span class="text-muted">—</span>';
        }

        return Tools::displayDate($value, null, true);
    }

    public function renderStatus($value, $row)
    {
        $status = FlaveoPopupItem::computeStatus($row['active'], $row['date_start'], $row['date_end']);
        $map = [
            'running' => ['label-success', $this->t('En cours')],
            'scheduled' => ['label-info', $this->t('Programmée')],
            'expired' => ['label-default', $this->t('Expirée')],
            'disabled' => ['label-warning', $this->t('Désactivée')],
        ];

        return '<span class="label ' . $map[$status][0] . '">' . $map[$status][1] . '</span>';
    }

    /**
     * Simple duplicate link (the core one asks about copying images).
     */
    public function displayDuplicateLink($token, $id, $name = null)
    {
        $href = self::$currentIndex . '&' . $this->identifier . '=' . (int) $id
            . '&duplicate' . $this->table . '&token=' . ($token ?: $this->token);

        return '<a href="' . Tools::safeOutput($href) . '" title="' . $this->t('Dupliquer') . '">'
            . '<i class="icon-copy"></i> ' . $this->t('Dupliquer') . '</a>';
    }

    /* ------------------------------------------------------------------ */
    /* Form                                                               */
    /* ------------------------------------------------------------------ */

    public function renderForm()
    {
        /** @var FlaveoPopupItem $obj */
        $obj = $this->loadObject(true);
        if (!$obj) {
            return '';
        }

        $submit = ['title' => $this->trans('Save', [], 'Admin.Actions')];
        $saveAndStay = [
            'save-and-stay' => [
                'title' => $this->trans('Save and stay', [], 'Admin.Actions'),
                'name' => 'submitAdd' . $this->table . 'AndStay',
                'type' => 'submit',
                'class' => 'btn btn-default pull-right',
                'icon' => 'process-icon-save',
            ],
        ];

        // Current image preview
        $imageInput = [
            'type' => 'file',
            'label' => $this->t('Image'),
            'name' => 'image',
            'desc' => sprintf(
                $this->t('JPG, PNG, GIF ou WebP, %s max. Optionnelle : sans image, la popup n\'affiche que le texte.'),
                Tools::formatBytes(Tools::getMaxUploadSize())
            ),
        ];
        $imageUrl = $obj->id ? FlaveoPopupItem::getImageUrl($obj->image) : '';
        if ($imageUrl !== '') {
            $imageInput['image'] = '<img src="' . Tools::safeOutput($imageUrl) . '" alt="" class="img-thumbnail" style="max-width:240px">';
            $imageInput['size'] = round(filesize(FlaveoPopupItem::getImageDir() . $obj->image) / 1024, 1);
            $imageInput['delete_url'] = self::$currentIndex . '&' . $this->identifier . '=' . (int) $obj->id
                . '&update' . $this->table . '&deleteImage=1&token=' . $this->token;
        }

        $layoutValues = [];
        foreach ($this->layoutLabels() as $value => $label) {
            $layoutValues[] = ['id' => 'layout_' . $value, 'value' => $value, 'label' => $label];
        }

        $pageTypes = [];
        foreach ($this->pageTypeLabels() as $id => $name) {
            $pageTypes[] = ['id' => $id, 'name' => $name];
        }

        $this->fields_form = [
            // 1. Content
            [
                'form' => [
                    'legend' => ['title' => $this->t('Contenu'), 'icon' => 'icon-file-text'],
                    'input' => [
                        [
                            'type' => 'switch',
                            'label' => $this->t('Activée'),
                            'name' => 'active',
                            'is_bool' => true,
                            'values' => $this->switchValues('active'),
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->t('Titre'),
                            'name' => 'title',
                            'lang' => true,
                        ],
                        [
                            'type' => 'textarea',
                            'label' => $this->t('Texte'),
                            'name' => 'content',
                            'lang' => true,
                            'autoload_rte' => true,
                        ],
                        $imageInput,
                        [
                            'type' => 'text',
                            'label' => $this->t('Texte du bouton'),
                            'name' => 'button_label',
                            'lang' => true,
                            'class' => 'fixed-width-xxl',
                            'desc' => $this->t('Laisser vide pour ne pas afficher de bouton.'),
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->t('Lien'),
                            'name' => 'link',
                            'lang' => true,
                            'desc' => $this->t('Lien du bouton et de l\'image. Cliquer dessus masque aussi la popup comme une fermeture.'),
                        ],
                    ],
                    'submit' => $submit,
                    'buttons' => $saveAndStay,
                ],
            ],
            // 2. Layout & appearance
            [
                'form' => [
                    'legend' => ['title' => $this->t('Disposition et apparence'), 'icon' => 'icon-picture'],
                    'input' => [
                        [
                            'type' => 'radio',
                            'label' => $this->t('Disposition'),
                            'name' => 'layout',
                            'values' => $layoutValues,
                            'desc' => $this->t('Sur mobile, « gauche » et « droite » passent automatiquement l\'image en haut.'),
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->t('Largeur maximale'),
                            'name' => 'max_width',
                            'suffix' => 'px',
                            'class' => 'fixed-width-sm',
                            'desc' => $this->t('Entre 280 et 1600. Par défaut : 720.'),
                        ],
                        [
                            'type' => 'color',
                            'label' => $this->t('Couleur de fond'),
                            'name' => 'bg_color',
                            'required' => true,
                        ],
                        [
                            'type' => 'color',
                            'label' => $this->t('Couleur du texte'),
                            'name' => 'text_color',
                            'required' => true,
                        ],
                        [
                            'type' => 'color',
                            'label' => $this->t('Fond du bouton'),
                            'name' => 'button_bg',
                            'required' => true,
                        ],
                        [
                            'type' => 'color',
                            'label' => $this->t('Texte du bouton'),
                            'name' => 'button_color',
                            'required' => true,
                        ],
                    ],
                    'submit' => $submit,
                    'buttons' => $saveAndStay,
                ],
            ],
            // 3. Targeting
            [
                'form' => [
                    'legend' => ['title' => $this->t('Ciblage'), 'icon' => 'icon-crosshairs'],
                    'input' => [
                        [
                            'type' => 'radio',
                            'label' => $this->t('Afficher sur'),
                            'name' => 'page_mode',
                            'values' => [
                                ['id' => 'page_mode_all', 'value' => 'all', 'label' => $this->t('Tout le site')],
                                ['id' => 'page_mode_selected', 'value' => 'selected', 'label' => $this->t('Certaines pages seulement')],
                            ],
                            'desc' => $this->t('Jamais affichée pendant la commande (tunnel et confirmation).'),
                        ],
                        [
                            'type' => 'checkbox',
                            'label' => $this->t('Types de pages'),
                            'name' => 'page_types',
                            'values' => ['query' => $pageTypes, 'id' => 'id', 'name' => 'name'],
                            'form_group_class' => 'fpp-targeting',
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->t('Produits (ID)'),
                            'name' => 'product_ids',
                            'form_group_class' => 'fpp-targeting fpp-target-product',
                            'desc' => $this->t('Optionnel, IDs séparés par des virgules (ex. 12, 45, 78). Vide = tous les produits.'),
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->t('Catégories (ID)'),
                            'name' => 'category_ids',
                            'form_group_class' => 'fpp-targeting fpp-target-category',
                            'desc' => $this->t('Optionnel, IDs séparés par des virgules. Vide = toutes les catégories.'),
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->t('Pages CMS (ID)'),
                            'name' => 'cms_ids',
                            'form_group_class' => 'fpp-targeting fpp-target-cms',
                            'desc' => $this->t('Optionnel, IDs séparés par des virgules. Vide = toutes les pages CMS.'),
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->t('Appareils'),
                            'name' => 'devices',
                            'options' => [
                                'query' => [
                                    ['id' => 'all', 'name' => $this->t('Tous')],
                                    ['id' => 'desktop', 'name' => $this->t('Ordinateur uniquement')],
                                    ['id' => 'mobile', 'name' => $this->t('Mobile uniquement')],
                                ],
                                'id' => 'id',
                                'name' => 'name',
                            ],
                            'desc' => $this->t('Mobile = écran de 767 px de large ou moins.'),
                        ],
                    ],
                    'submit' => $submit,
                    'buttons' => $saveAndStay,
                ],
            ],
            // 4. Trigger & frequency
            [
                'form' => [
                    'legend' => ['title' => $this->t('Déclenchement et fréquence'), 'icon' => 'icon-time'],
                    'input' => [
                        [
                            'type' => 'datetime',
                            'label' => $this->t('Afficher à partir du'),
                            'name' => 'date_start',
                            'desc' => $this->t('Laisser vide pour afficher immédiatement.'),
                        ],
                        [
                            'type' => 'datetime',
                            'label' => $this->t('Afficher jusqu\'au'),
                            'name' => 'date_end',
                            'desc' => $this->t('Laisser vide pour ne pas définir de fin.'),
                        ],
                        [
                            'type' => 'select',
                            'label' => $this->t('Déclencheur'),
                            'name' => 'trigger_type',
                            'options' => [
                                'query' => [
                                    ['id' => 'delay', 'name' => $this->t('Après un délai')],
                                    ['id' => 'scroll', 'name' => $this->t('Après un défilement de la page')],
                                    ['id' => 'exit', 'name' => $this->t('Intention de sortie (souris vers le haut de la fenêtre)')],
                                ],
                                'id' => 'id',
                                'name' => 'name',
                            ],
                            'desc' => $this->t('L\'intention de sortie n\'existe pas sur mobile : la popup s\'y affiche après 15 s.'),
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->t('Valeur'),
                            'name' => 'trigger_value',
                            'class' => 'fixed-width-sm',
                            'form_group_class' => 'fpp-trigger-value',
                            'desc' => $this->t('Délai : en secondes (0 = immédiat). Défilement : en % de la page.'),
                        ],
                        [
                            'type' => 'text',
                            'label' => $this->t('Ne plus afficher après fermeture pendant'),
                            'name' => 'cookie_days',
                            'suffix' => $this->t('jours'),
                            'class' => 'fixed-width-sm',
                            'desc' => $this->t('0 = jusqu\'à la fermeture du navigateur. Modifier la popup la réaffiche à tout le monde.'),
                        ],
                    ],
                    'submit' => $submit,
                    'buttons' => $saveAndStay,
                ],
            ],
        ];

        // Clean "0000-00-00" / NULL dates for the datepicker
        foreach (['date_start', 'date_end'] as $field) {
            $value = $this->getFieldValue($obj, $field);
            $this->fields_value[$field] = empty($value) || strpos($value, '0000') === 0 ? '' : $value;
        }

        // Checkboxes: one "page_types_<type>" value each
        $selected = Tools::isSubmit('submitAdd' . $this->table) || Tools::isSubmit('submitAdd' . $this->table . 'AndStay')
            ? $this->getPostedPageTypes()
            : FlaveoPopupItem::splitList($obj->page_types);
        foreach (FlaveoPopupItem::PAGE_TYPES as $type) {
            $this->fields_value['page_types_' . $type] = in_array($type, $selected, true);
        }

        return parent::renderForm();
    }

    protected function switchValues($name)
    {
        return [
            ['id' => $name . '_on', 'value' => 1, 'label' => $this->trans('Yes', [], 'Admin.Global')],
            ['id' => $name . '_off', 'value' => 0, 'label' => $this->trans('No', [], 'Admin.Global')],
        ];
    }

    /**
     * @return string[]
     */
    protected function getPostedPageTypes()
    {
        $types = [];
        foreach (FlaveoPopupItem::PAGE_TYPES as $type) {
            if (Tools::getValue('page_types_' . $type)) {
                $types[] = $type;
            }
        }

        return $types;
    }

    /* ------------------------------------------------------------------ */
    /* Processing                                                         */
    /* ------------------------------------------------------------------ */

    public function processSave()
    {
        $start = trim((string) Tools::getValue('date_start'));
        $end = trim((string) Tools::getValue('date_end'));

        foreach (['date_start' => $start, 'date_end' => $end] as $field => $value) {
            if ($value !== '' && !Validate::isDate($value)) {
                $this->errors[] = sprintf($this->t('Date invalide pour le champ « %s ».'), $field);
            }
        }
        if ($start !== '' && $end !== '' && strtotime($end) <= strtotime($start)) {
            $this->errors[] = $this->t('La date de fin doit être postérieure à la date de début.');
        }
        foreach (['max_width', 'trigger_value', 'cookie_days'] as $field) {
            $value = Tools::getValue($field);
            if ($value !== '' && $value !== false && !Validate::isUnsignedInt($value)) {
                $this->errors[] = sprintf($this->t('Le champ « %s » doit être un entier positif.'), $field);
            }
        }
        if (Tools::getValue('page_mode') === 'selected' && !$this->getPostedPageTypes()) {
            $this->errors[] = $this->t('Choisissez au moins un type de page, ou « Tout le site ».');
        }

        // Something to show in the default language: title, text or image
        $idLang = (int) Configuration::get('PS_LANG_DEFAULT');
        $hasText = trim((string) Tools::getValue('title_' . $idLang)) !== ''
            || trim(strip_tags((string) Tools::getValue('content_' . $idLang))) !== '';
        $hasImage = $this->hasUploadedImage();
        if (!$hasImage && ($id = (int) Tools::getValue($this->identifier))) {
            $current = new FlaveoPopupItem($id);
            $hasImage = FlaveoPopupItem::getImageUrl($current->image) !== '';
        }
        if (!$hasText && !$hasImage) {
            $this->errors[] = $this->t('Renseignez au moins un titre, un texte ou une image (langue par défaut).');
        }

        if ($hasImage && $this->hasUploadedImage() && ($error = $this->validateUploadedImage())) {
            $this->errors[] = $error;
        }

        if (!empty($this->errors)) {
            $this->display = 'edit';
            $this->action = '';

            return false;
        }

        return parent::processSave();
    }

    protected function copyFromPost(&$object, $table)
    {
        parent::copyFromPost($object, $table);

        $object->date_start = trim((string) $object->date_start) === '' ? null : $object->date_start;
        $object->date_end = trim((string) $object->date_end) === '' ? null : $object->date_end;
        $object->page_types = implode(',', $this->getPostedPageTypes());
        $object->max_width = (int) $object->max_width ?: 720;
        $object->trigger_value = (int) $object->trigger_value;
        $object->cookie_days = (int) $object->cookie_days;
    }

    /* ------------------------------------------------------------------ */
    /* Image                                                              */
    /* ------------------------------------------------------------------ */

    protected function hasUploadedImage()
    {
        return isset($_FILES['image']['tmp_name'], $_FILES['image']['error'])
            && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
            && $_FILES['image']['tmp_name'] !== '';
    }

    /**
     * @return string|false Error message, false if the upload is valid
     */
    protected function validateUploadedImage()
    {
        $file = $_FILES['image'];
        if ((int) $file['error'] !== UPLOAD_ERR_OK) {
            return $this->t('L\'envoi de l\'image a échoué (fichier trop lourd ?).');
        }

        $ext = Tools::strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, self::IMAGE_EXTENSIONS, true)) {
            return $this->t('Format d\'image non accepté (JPG, PNG, GIF ou WebP).');
        }

        $info = @getimagesize($file['tmp_name']);
        if (!$info || strpos((string) $info['mime'], 'image/') !== 0) {
            return $this->t('Le fichier envoyé n\'est pas une image valide.');
        }

        if ($file['size'] > Tools::getMaxUploadSize()) {
            return $this->t('L\'image est trop lourde.');
        }

        return false;
    }

    /**
     * Called by the core right after the object is added / updated.
     */
    protected function postImage($id)
    {
        if (!$this->hasUploadedImage()) {
            return true;
        }
        if ($error = $this->validateUploadedImage()) {
            $this->errors[] = $error;

            return false;
        }

        $dir = FlaveoPopupItem::getImageDir();
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
            $this->errors[] = sprintf($this->t('Le dossier %s n\'est pas accessible en écriture.'), $dir);

            return false;
        }

        $ext = Tools::strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $ext = $ext === 'jpeg' ? 'jpg' : $ext;
        // Unique name: new image = new URL, no browser / CDN cache issue
        $fileName = 'popup-' . (int) $id . '-' . Tools::passwdGen(8, 'ALPHANUMERIC') . '.' . $ext;

        if (!move_uploaded_file($_FILES['image']['tmp_name'], $dir . $fileName)) {
            $this->errors[] = $this->t('Impossible d\'enregistrer l\'image.');

            return false;
        }

        $popup = new FlaveoPopupItem((int) $id);
        $popup->deleteImage(true);

        return (bool) Db::getInstance()->update(
            FlaveoPopupItem::TABLE,
            ['image' => pSQL($fileName)],
            'id_flaveo_popup = ' . (int) $id
        );
    }

    public function processDeleteImage()
    {
        $popup = $this->loadObject();
        if (Validate::isLoadedObject($popup) && $popup->deleteImage()) {
            $this->redirect_after = self::$currentIndex . '&update' . $this->table . '&' . $this->identifier . '='
                . (int) $popup->id . '&conf=7&token=' . $this->token;

            return $popup;
        }

        $this->errors[] = $this->t('Impossible de supprimer l\'image.');

        return false;
    }

    /* ------------------------------------------------------------------ */
    /* Duplicate / positions                                              */
    /* ------------------------------------------------------------------ */

    public function processDuplicate()
    {
        $source = $this->loadObject();
        if (!Validate::isLoadedObject($source)) {
            $this->errors[] = $this->t('Impossible de charger la popup.');

            return false;
        }

        $copy = clone $source;
        $copy->id = null;
        $copy->active = false;
        $copy->position = 0;
        $copy->image = '';

        if (!$copy->add()) {
            $this->errors[] = $this->t('Impossible de dupliquer la popup.');

            return false;
        }

        // The copy gets its own image file, so deleting one popup keeps the other's image
        $dir = FlaveoPopupItem::getImageDir();
        if ($source->image && is_file($dir . $source->image)) {
            $fileName = 'popup-' . (int) $copy->id . '-' . Tools::passwdGen(8, 'ALPHANUMERIC') . '.'
                . pathinfo($source->image, PATHINFO_EXTENSION);
            if (@copy($dir . $source->image, $dir . $fileName)) {
                Db::getInstance()->update(
                    FlaveoPopupItem::TABLE,
                    ['image' => pSQL($fileName)],
                    'id_flaveo_popup = ' . (int) $copy->id
                );
            }
        }

        $this->redirect_after = self::$currentIndex . '&conf=19&token=' . $this->token;

        return true;
    }

    public function initProcess()
    {
        if (Tools::getIsset('duplicate' . $this->table)) {
            $this->action = 'duplicate';
            $this->display = 'list';
            if (!$this->access('add')) {
                $this->errors[] = $this->trans('You do not have permission to add this.', [], 'Admin.Notifications.Error');
                $this->action = '';
            }

            return;
        }

        parent::initProcess();
    }

    public function ajaxProcessUpdatePositions()
    {
        $way = (int) Tools::getValue('way');
        $id = (int) Tools::getValue('id');
        $positions = Tools::getValue($this->table);

        if (!is_array($positions)) {
            die('{"hasError" : true, "errors" : "No positions"}');
        }

        foreach ($positions as $position => $value) {
            $pos = explode('_', $value);
            if (isset($pos[2]) && (int) $pos[2] === $id) {
                $popup = new FlaveoPopupItem($id);
                if (Validate::isLoadedObject($popup) && $popup->updatePosition($way, (int) $position)) {
                    die('ok position ' . (int) $position . ' for popup ' . $id);
                }
                die('{"hasError" : true, "errors" : "Can not update popup ' . $id . ' to position ' . (int) $position . '"}');
            }
        }

        die('{"hasError" : true, "errors" : "Popup not found"}');
    }
}
