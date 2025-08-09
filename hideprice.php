<?php
/**
 * Hide Price Module - Archivo Principal
 * Ubicación: /modules/hideprice/hideprice.php
 *
 * @author Tu Nombre
 * @version 1.0.0
 * @license MIT
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class HidePrice extends Module
{
    protected $config_form = false;

    public function __construct()
    {
        $this->name = 'hideprice';
        $this->tab = 'front_office_features';
        $this->version = '1.0.0';
        $this->author = 'Tu Nombre';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = array('min' => '1.7', 'max' => _PS_VERSION_);
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('Hide Price');
        $this->description = $this->l('Oculta precios de productos seleccionados y muestra texto personalizado con enlace de contacto');
        $this->confirmUninstall = $this->l('¿Estás seguro de que quieres desinstalar este módulo?');
    }

    public function install()
    {
        Configuration::updateValue('HIDEPRICE_LIVE_MODE', false);
        Configuration::updateValue('HIDEPRICE_DEFAULT_TEXT', 'Producto bajo medida, consulte precio');
        Configuration::updateValue('HIDEPRICE_HOOK_SELECTED', 'displayReassurance');

        return parent::install() &&
            $this->registerHook('header') &&
            $this->registerHook('displayBackOfficeHeader') &&
            $this->registerHook('displayReassurance') &&
            $this->registerHook('displayProductAdditionalInfo') &&
            $this->registerHook('displayProductPriceBlock') &&
            $this->registerHook('displayAfterProductThumbs') &&
            $this->registerHook('displayProductButtons') &&
            $this->registerHook('displayRightColumnProduct') &&
            $this->registerHook('displayLeftColumnProduct') &&
            $this->registerHook('displayFooterProduct') &&
            $this->installDB();
    }

    public function uninstall()
    {
        Configuration::deleteByName('HIDEPRICE_LIVE_MODE');
        Configuration::deleteByName('HIDEPRICE_DEFAULT_TEXT');
        Configuration::deleteByName('HIDEPRICE_HOOK_SELECTED');

        return parent::uninstall() && $this->uninstallDB();
    }

    protected function installDB()
    {
        $sql = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'hideprice_products` (
            `id_hideprice_product` int(11) NOT NULL AUTO_INCREMENT,
            `id_product` int(11) NOT NULL,
            `active` tinyint(1) NOT NULL DEFAULT 1,
            `custom_text` text DEFAULT NULL,
            `date_add` datetime NOT NULL,
            `date_upd` datetime NOT NULL,
            PRIMARY KEY (`id_hideprice_product`),
            UNIQUE KEY `product_unique` (`id_product`)
        ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8;';

        return Db::getInstance()->execute($sql);
    }

    protected function uninstallDB()
    {
        $sql = 'DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'hideprice_products`';
        return Db::getInstance()->execute($sql);
    }

    public function getContent()
    {
        $output = null;

        if (Tools::isSubmit('submitHidePriceModule')) {
            $this->postProcess();
            $output .= $this->displayConfirmation($this->l('Configuración actualizada'));
        }

        return $output.$this->displayForm();
    }

    protected function displayForm()
    {
        $default_lang = (int)Configuration::get('PS_LANG_DEFAULT');

        $fields_form = array();
        
        // Configuración general
        $fields_form[0]['form'] = array(
            'legend' => array(
                'title' => $this->l('Configuración General'),
            ),
            'input' => array(
                array(
                    'type' => 'switch',
                    'label' => $this->l('Modo activo'),
                    'name' => 'HIDEPRICE_LIVE_MODE',
                    'is_bool' => true,
                    'desc' => $this->l('Activa o desactiva el módulo globalmente'),
                    'values' => array(
                        array(
                            'id' => 'active_on',
                            'value' => true,
                            'label' => $this->l('Activado')
                        ),
                        array(
                            'id' => 'active_off',
                            'value' => false,
                            'label' => $this->l('Desactivado')
                        )
                    ),
                ),
                array(
                    'type' => 'textarea',
                    'label' => $this->l('Texto por defecto'),
                    'name' => 'HIDEPRICE_DEFAULT_TEXT',
                    'desc' => $this->l('Texto que se mostrará cuando no se especifique uno personalizado'),
                    'rows' => 3,
                    'cols' => 60,
                ),
                array(
                    'type' => 'select',
                    'label' => $this->l('Hook a utilizar'),
                    'name' => 'HIDEPRICE_HOOK_SELECTED',
                    'desc' => $this->l('Selecciona dónde mostrar el texto personalizado'),
                    'options' => array(
                        'query' => array(
                            array('id' => 'displayReassurance', 'name' => 'displayReassurance (por defecto)'),
                            array('id' => 'displayProductAdditionalInfo', 'name' => 'displayProductAdditionalInfo'),
                            array('id' => 'displayProductPriceBlock', 'name' => 'displayProductPriceBlock'),
                            array('id' => 'displayAfterProductThumbs', 'name' => 'displayAfterProductThumbs'),
                            array('id' => 'displayProductButtons', 'name' => 'displayProductButtons'),
                            array('id' => 'displayRightColumnProduct', 'name' => 'displayRightColumnProduct'),
                            array('id' => 'displayLeftColumnProduct', 'name' => 'displayLeftColumnProduct'),
                            array('id' => 'displayFooterProduct', 'name' => 'displayFooterProduct'),
                        ),
                        'id' => 'id',
                        'name' => 'name'
                    )
                ),
            ),
            'submit' => array(
                'title' => $this->l('Guardar'),
            ),
        );

        $helper = new HelperForm();
        $helper->module = $this;
        $helper->name_controller = $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex.'&configure='.$this->name;

        $helper->default_form_language = $default_lang;
        $helper->allow_employee_form_lang = $default_lang;

        $helper->title = $this->displayName;
        $helper->show_toolbar = true;
        $helper->toolbar_scroll = true;
        $helper->submit_action = 'submitHidePriceModule';
        $helper->toolbar_btn = array(
            'save' => array(
                'desc' => $this->l('Guardar'),
                'href' => AdminController::$currentIndex.'&configure='.$this->name.'&save'.$this->name.
                '&token='.Tools::getAdminTokenLite('AdminModules'),
            ),
            'back' => array(
                'href' => AdminController::$currentIndex.'&token='.Tools::getAdminTokenLite('AdminModules'),
                'desc' => $this->l('Volver a la lista')
            ),
        );

        $helper->fields_value['HIDEPRICE_LIVE_MODE'] = Configuration::get('HIDEPRICE_LIVE_MODE');
        $helper->fields_value['HIDEPRICE_DEFAULT_TEXT'] = Configuration::get('HIDEPRICE_DEFAULT_TEXT');
        $helper->fields_value['HIDEPRICE_HOOK_SELECTED'] = Configuration::get('HIDEPRICE_HOOK_SELECTED');

        $output = $helper->generateForm($fields_form);
        
        // Añadir sección de gestión de productos
        $output .= $this->renderProductManagement();

        return $output;
    }

    protected function renderProductManagement()
    {
        $output = '<div class="panel">';
        $output .= '<div class="panel-heading"><i class="icon-cogs"></i> '.$this->l('Gestión de Productos').'</div>';
        $output .= '<div class="panel-body">';
        
        // Pestañas
        $output .= '<div class="tabbable">';
        $output .= '<ul class="nav nav-tabs">';
        $output .= '<li class="active"><a href="#tab-individual" data-toggle="tab"><i class="icon-search"></i> '.$this->l('Búsqueda Individual').'</a></li>';
        $output .= '<li><a href="#tab-category" data-toggle="tab"><i class="icon-sitemap"></i> '.$this->l('Por Categorías').'</a></li>';
        $output .= '</ul>';
        
        $output .= '<div class="tab-content" style="padding: 20px; border: 1px solid #ddd; border-top: none; min-height: 400px;">';
        
        // Tab de búsqueda individual
        $output .= '<div class="tab-pane active" id="tab-individual">';
        $output .= '<div class="form-group">';
        $output .= '<label style="font-size: 14px; font-weight: bold;">'.$this->l('Buscar producto por nombre o referencia:').'</label>';
        $output .= '<input type="text" id="product-search" class="form-control" placeholder="'.$this->l('Escribe al menos 2 caracteres para buscar...').'" style="font-size: 16px; padding: 12px; margin-top: 10px;">';
        $output .= '</div>';
        $output .= '<div id="product-search-results" style="margin-top: 20px; min-height: 200px; border: 1px solid #eee; padding: 15px; border-radius: 4px; background-color: #fafafa;">';
        $output .= '<p class="text-muted" style="margin: 50px 0; text-align: center;"><i class="icon-search"></i> Los resultados de búsqueda aparecerán aquí</p>';
        $output .= '</div>';
        $output .= '</div>';
        
        // Tab de categorías
        $output .= '<div class="tab-pane" id="tab-category">';
        $output .= '<div class="row">';
        $output .= '<div class="col-md-12">';
        $output .= '<div class="form-group">';
        $output .= '<label style="font-size: 14px; font-weight: bold;">'.$this->l('Texto personalizado para todos los productos (opcional):').'</label>';
        $output .= '<textarea id="category-custom-text" class="form-control" rows="3" placeholder="'.$this->l('Si no especifica texto, se usará el texto por defecto configurado').'"></textarea>';
        $output .= '</div>';
        $output .= '<div style="margin-bottom: 15px;">';
        $output .= '<button type="button" class="btn btn-success btn-lg" id="btn-apply-categories" style="padding: 10px 20px;"><i class="icon-plus"></i> '.$this->l('Añadir Productos de Categorías Seleccionadas').'</button>';
        $output .= '</div>';
        $output .= '</div>';
        $output .= '</div>';
        
        // Árbol de categorías
        $output .= '<div class="row">';
        $output .= '<div class="col-md-12">';
        $output .= '<div style="background: white; border: 1px solid #ddd; border-radius: 4px; padding: 15px;">';
        $output .= '<h5 style="margin-top: 0;"><i class="icon-sitemap"></i> Seleccionar Categorías:</h5>';
        $output .= $this->generateCategoryTree();
        $output .= '</div>';
        $output .= '</div>';
        $output .= '</div>';
        $output .= '</div>';
        
        $output .= '</div>'; // fin tab-content
        $output .= '</div>'; // fin tabbable
        
        // Lista de productos seleccionados
        $output .= '<hr style="margin: 30px 0;">';
        $output .= '<h4><i class="icon-list"></i> '.$this->l('Productos Configurados').'</h4>';
        $output .= $this->renderSelectedProducts();
        
        $output .= '</div>';
        $output .= '</div>';
        
        return $output;
    }

    protected function generateCategoryTree()
    {
        $output = '<div class="form-group" style="margin-bottom: 15px;">';
        $output .= '<input type="text" id="category-search" class="form-control" placeholder="'.$this->l('Buscar categoría...').'" style="margin-bottom: 10px;">';
        $output .= '</div>';
        
        $output .= '<div class="category-tree-list" style="max-height: 300px; overflow-y: auto; border: 1px solid #ddd; padding: 10px; background: #f9f9f9;">';
        
        try {
            // Obtener categorías de manera simple
            $sql = 'SELECT c.id_category, cl.name, c.id_parent, c.level_depth
                    FROM `'._DB_PREFIX_.'category` c
                    LEFT JOIN `'._DB_PREFIX_.'category_lang` cl ON (c.id_category = cl.id_category AND cl.id_lang = '.(int)$this->context->language->id.')
                    WHERE c.active = 1 AND c.id_category > 1
                    ORDER BY c.id_parent, c.position';
            
            $categories = Db::getInstance()->executeS($sql);
            
            if ($categories) {
                $output .= $this->buildCategoryList($categories);
            } else {
                $output .= '<p class="text-muted">No se encontraron categorías activas</p>';
            }
            
        } catch (Exception $e) {
            $output .= '<p class="text-danger">Error al cargar categorías: '.$e->getMessage().'</p>';
        }
        
        $output .= '</div>';
        
        return $output;
    }

    protected function buildCategoryList($categories)
    {
        $output = '';
        
        foreach ($categories as $category) {
            $level = isset($category['level_depth']) ? (int)$category['level_depth'] : 0;
            $indent = str_repeat('&nbsp;&nbsp;&nbsp;', $level);
            
            $output .= '<div class="category-item" data-level="'.$level.'" data-name="'.strtolower($category['name']).'" style="margin-bottom: 5px; padding: 5px; background: white; border-radius: 3px;">';
            $output .= $indent;
            $output .= '<label style="font-weight: normal; cursor: pointer; margin: 0; display: inline-block; width: 100%;">';
            $output .= '<input type="checkbox" class="category-checkbox" data-category="'.$category['id_category'].'" style="margin-right: 8px; transform: scale(1.2);">';
            $output .= '<span class="category-name">'.htmlspecialchars($category['name']).'</span>';
            $output .= ' <small class="text-muted">(ID: '.$category['id_category'].')</small>';
            $output .= '</label>';
            $output .= '</div>';
        }
        
        return $output;
    }

    protected function renderSelectedProducts()
    {
        $sql = 'SELECT hp.*, pl.name as product_name, p.reference
                FROM `'._DB_PREFIX_.'hideprice_products` hp
                LEFT JOIN `'._DB_PREFIX_.'product_lang` pl ON (hp.id_product = pl.id_product AND pl.id_lang = '.(int)$this->context->language->id.')
                LEFT JOIN `'._DB_PREFIX_.'product` p ON hp.id_product = p.id_product
                ORDER BY pl.name';
        
        $products = Db::getInstance()->executeS($sql);
        
        if (empty($products)) {
            return '<p class="alert alert-info">'.$this->l('No hay productos configurados').'</p>';
        }

        $output = '<div class="table-responsive">';
        $output .= '<table class="table table-striped">';
        $output .= '<thead>';
        $output .= '<tr>';
        $output .= '<th>'.$this->l('ID').'</th>';
        $output .= '<th>'.$this->l('Producto').'</th>';
        $output .= '<th>'.$this->l('Referencia').'</th>';
        $output .= '<th>'.$this->l('Estado').'</th>';
        $output .= '<th>'.$this->l('Texto Personalizado').'</th>';
        $output .= '<th>'.$this->l('Acciones').'</th>';
        $output .= '</tr>';
        $output .= '</thead>';
        $output .= '<tbody>';

        foreach ($products as $product) {
            $output .= '<tr data-product-id="'.$product['id_product'].'">';
            $output .= '<td>'.$product['id_product'].'</td>';
            $output .= '<td>'.$product['product_name'].'</td>';
            $output .= '<td>'.$product['reference'].'</td>';
            $output .= '<td>';
            $output .= '<span class="label label-'.($product['active'] ? 'success' : 'danger').'">';
            $output .= $product['active'] ? $this->l('Activo') : $this->l('Inactivo');
            $output .= '</span>';
            $output .= '</td>';
            $output .= '<td>';
            $output .= '<input type="text" class="form-control product-custom-text" value="'.htmlspecialchars($product['custom_text']).'" placeholder="'.$this->l('Usar texto por defecto').'">';
            $output .= '</td>';
            $output .= '<td>';
            $output .= '<button type="button" class="btn btn-primary btn-xs update-product" data-id="'.$product['id_product'].'">'.$this->l('Actualizar').'</button>';
            $output .= ' <button type="button" class="btn btn-'.($product['active'] ? 'warning' : 'success').' btn-xs toggle-product" data-id="'.$product['id_product'].'" data-active="'.$product['active'].'">'.($product['active'] ? $this->l('Desactivar') : $this->l('Activar')).'</button>';
            $output .= ' <button type="button" class="btn btn-danger btn-xs remove-product" data-id="'.$product['id_product'].'">'.$this->l('Eliminar').'</button>';
            $output .= '</td>';
            $output .= '</tr>';
        }

        $output .= '</tbody>';
        $output .= '</table>';
        $output .= '</div>';

        return $output;
    }

    protected function postProcess()
    {
        $form_values = $this->getConfigFormValues();

        foreach (array_keys($form_values) as $key) {
            Configuration::updateValue($key, Tools::getValue($key));
        }
    }

    protected function getConfigFormValues()
    {
        return array(
            'HIDEPRICE_LIVE_MODE' => Configuration::get('HIDEPRICE_LIVE_MODE'),
            'HIDEPRICE_DEFAULT_TEXT' => Configuration::get('HIDEPRICE_DEFAULT_TEXT'),
            'HIDEPRICE_HOOK_SELECTED' => Configuration::get('HIDEPRICE_HOOK_SELECTED'),
        );
    }

    public function hookDisplayBackOfficeHeader()
    {
        if (Tools::getValue('configure') == $this->name) {
            $this->context->controller->addJS($this->_path.'views/js/back.js');
            $this->context->controller->addCSS($this->_path.'views/css/back.css');
        }
    }

    public function hookHeader()
    {
        if (!Configuration::get('HIDEPRICE_LIVE_MODE')) {
            return;
        }

        $this->context->controller->addCSS($this->_path.'/views/css/front.css');
        $this->context->controller->addJS($this->_path.'/views/js/front.js');
        
        // Inyectar CSS para ocultar precios
        $this->injectHidePriceCSS();
    }

    protected function injectHidePriceCSS()
    {
        if ($this->shouldHidePrice()) {
            $css = '<style>
                .product-price,
                .price,
                .current-price,
                .regular-price,
                .current-price-value,
                .product-price-and-shipping,
                .product-actions .btn-primary,
                .add-to-cart,
                .product-add-to-cart,
                .product-quantities,
                .product-minimal-quantity {
                    display: none !important;
                }
            </style>';
            
            return $css;
        }
    }

    public function hookDisplayReassurance($params)
    {
        if (Configuration::get('HIDEPRICE_HOOK_SELECTED') == 'displayReassurance') {
            return $this->displayCustomText();
        }
    }

    public function hookDisplayProductAdditionalInfo($params)
    {
        if (Configuration::get('HIDEPRICE_HOOK_SELECTED') == 'displayProductAdditionalInfo') {
            return $this->displayCustomText();
        }
    }

    public function hookDisplayProductPriceBlock($params)
    {
        if (Configuration::get('HIDEPRICE_HOOK_SELECTED') == 'displayProductPriceBlock') {
            return $this->displayCustomText();
        }
    }

    public function hookDisplayAfterProductThumbs($params)
    {
        if (Configuration::get('HIDEPRICE_HOOK_SELECTED') == 'displayAfterProductThumbs') {
            return $this->displayCustomText();
        }
    }

    public function hookDisplayProductButtons($params)
    {
        if (Configuration::get('HIDEPRICE_HOOK_SELECTED') == 'displayProductButtons') {
            return $this->displayCustomText();
        }
    }

    public function hookDisplayRightColumnProduct($params)
    {
        if (Configuration::get('HIDEPRICE_HOOK_SELECTED') == 'displayRightColumnProduct') {
            return $this->displayCustomText();
        }
    }

    public function hookDisplayLeftColumnProduct($params)
    {
        if (Configuration::get('HIDEPRICE_HOOK_SELECTED') == 'displayLeftColumnProduct') {
            return $this->displayCustomText();
        }
    }

    public function hookDisplayFooterProduct($params)
    {
        if (Configuration::get('HIDEPRICE_HOOK_SELECTED') == 'displayFooterProduct') {
            return $this->displayCustomText();
        }
    }

    protected function displayCustomText()
    {
        if (!Configuration::get('HIDEPRICE_LIVE_MODE') || !$this->shouldHidePrice()) {
            return '';
        }

        $id_product = (int)Tools::getValue('id_product');
        if (!$id_product) {
            return '';
        }

        $customText = $this->getCustomText($id_product);
        $product = new Product($id_product, false, $this->context->language->id);
        
        $contactUrl = $this->context->link->getPageLink('contact', true);
        $productUrl = $this->context->link->getProductLink($product);
        
        $this->context->smarty->assign(array(
            'custom_text' => $customText,
            'contact_url' => $contactUrl,
            'product_name' => $product->name,
            'product_reference' => $product->reference,
            'product_url' => $productUrl,
        ));

        return $this->display(__FILE__, 'custom_text.tpl');
    }

    protected function shouldHidePrice()
    {
        $id_product = (int)Tools::getValue('id_product');
        if (!$id_product) {
            return false;
        }

        $sql = 'SELECT active FROM `'._DB_PREFIX_.'hideprice_products` 
                WHERE id_product = '.(int)$id_product.' AND active = 1';
        
        return (bool)Db::getInstance()->getValue($sql);
    }

    protected function getCustomText($id_product)
    {
        $sql = 'SELECT custom_text FROM `'._DB_PREFIX_.'hideprice_products` 
                WHERE id_product = '.(int)$id_product.' AND active = 1';
        
        $customText = Db::getInstance()->getValue($sql);
        
        return !empty($customText) ? $customText : Configuration::get('HIDEPRICE_DEFAULT_TEXT');
    }
}