<?php
/**
 * AJAX Controller for Hide Price Module
 * Ubicación: /modules/hideprice/controllers/front/ajax.php
 */

// Incluir configuración de PrestaShop
$depth = 0;
$dir = dirname(__FILE__);
while (($dir != '/') && ($depth < 10)) {
    if (file_exists($dir.'/config/config.inc.php')) {
        require_once($dir.'/config/config.inc.php');
        break;
    } elseif (file_exists($dir.'/../../config/config.inc.php')) {
        require_once($dir.'/../../config/config.inc.php');
        break;
    }
    $dir = dirname($dir);
    $depth++;
}

// Si no se pudo incluir config, intentar ruta relativa
if (!defined('_PS_VERSION_')) {
    require_once(dirname(__FILE__).'/../../../../config/config.inc.php');
}

// Verificar que estamos en PrestaShop
if (!defined('_PS_VERSION_')) {
    die('PrestaShop configuration not found');
}

// Respuesta AJAX simple
function ajaxResponse($data) {
    header('Content-Type: application/json');
    header('Cache-Control: no-cache, must-revalidate');
    echo json_encode($data);
    exit;
}

// Obtener acción
$action = Tools::getValue('action');

try {
    switch ($action) {
        case 'searchProducts':
            $query = Tools::getValue('q');
            
            if (empty($query) || strlen($query) < 2) {
                ajaxResponse(array('products' => array()));
            }

            $sql = 'SELECT p.id_product, pl.name, p.reference
                    FROM `'._DB_PREFIX_.'product` p
                    LEFT JOIN `'._DB_PREFIX_.'product_lang` pl ON (p.id_product = pl.id_product AND pl.id_lang = '.(int)Context::getContext()->language->id.')
                    WHERE p.active = 1 
                    AND (pl.name LIKE "%'.pSQL($query).'%" OR p.reference LIKE "%'.pSQL($query).'%")
                    ORDER BY pl.name
                    LIMIT 20';

            $products = Db::getInstance()->executeS($sql);
            
            if (!$products) {
                $products = array();
            }

            ajaxResponse(array('products' => $products));
            break;

        case 'addProduct':
            $id_product = (int)Tools::getValue('id_product');
            $custom_text = Tools::getValue('custom_text', '');

            if (!$id_product) {
                ajaxResponse(array('error' => 'ID de producto inválido'));
            }

            // Verificar si el producto ya existe
            $exists = Db::getInstance()->getValue('SELECT id_product FROM `'._DB_PREFIX_.'hideprice_products` WHERE id_product = '.(int)$id_product);
            
            if ($exists) {
                ajaxResponse(array('error' => 'El producto ya está configurado'));
            }

            $sql = 'INSERT INTO `'._DB_PREFIX_.'hideprice_products` 
                    (id_product, active, custom_text, date_add, date_upd) 
                    VALUES ('.(int)$id_product.', 1, "'.pSQL($custom_text).'", NOW(), NOW())';
            
            $result = Db::getInstance()->execute($sql);
            
            if ($result) {
                ajaxResponse(array('success' => 'Producto añadido correctamente'));
            } else {
                ajaxResponse(array('error' => 'Error al añadir el producto'));
            }
            break;

        case 'updateProduct':
            $id_product = (int)Tools::getValue('id_product');
            $custom_text = Tools::getValue('custom_text', '');

            if (!$id_product) {
                ajaxResponse(array('error' => 'ID de producto inválido'));
            }

            $sql = 'UPDATE `'._DB_PREFIX_.'hideprice_products` 
                    SET custom_text = "'.pSQL($custom_text).'", date_upd = NOW() 
                    WHERE id_product = '.(int)$id_product;
            
            $result = Db::getInstance()->execute($sql);
            
            if ($result) {
                ajaxResponse(array('success' => 'Producto actualizado correctamente'));
            } else {
                ajaxResponse(array('error' => 'Error al actualizar el producto'));
            }
            break;

        case 'toggleProduct':
            $id_product = (int)Tools::getValue('id_product');

            if (!$id_product) {
                ajaxResponse(array('error' => 'ID de producto inválido'));
            }

            $sql = 'UPDATE `'._DB_PREFIX_.'hideprice_products` 
                    SET active = !active, date_upd = NOW() 
                    WHERE id_product = '.(int)$id_product;
            
            $result = Db::getInstance()->execute($sql);
            
            if ($result) {
                ajaxResponse(array('success' => 'Estado cambiado correctamente'));
            } else {
                ajaxResponse(array('error' => 'Error al cambiar el estado'));
            }
            break;

        case 'removeProduct':
            $id_product = (int)Tools::getValue('id_product');

            if (!$id_product) {
                ajaxResponse(array('error' => 'ID de producto inválido'));
            }

            $sql = 'DELETE FROM `'._DB_PREFIX_.'hideprice_products` 
                    WHERE id_product = '.(int)$id_product;
            
            $result = Db::getInstance()->execute($sql);
            
            if ($result) {
                ajaxResponse(array('success' => 'Producto eliminado correctamente'));
            } else {
                ajaxResponse(array('error' => 'Error al eliminar el producto'));
            }
            break;

        case 'addCategoryProducts':
            $id_category = (int)Tools::getValue('id_category');
            $custom_text = Tools::getValue('custom_text', '');
            
            if (!$id_category) {
                ajaxResponse(array('error' => 'ID de categoría inválido'));
            }

            // Obtener productos de la categoría que no estén ya configurados
            $sql = 'SELECT p.id_product
                    FROM `'._DB_PREFIX_.'product` p
                    LEFT JOIN `'._DB_PREFIX_.'category_product` cp ON p.id_product = cp.id_product
                    LEFT JOIN `'._DB_PREFIX_.'hideprice_products` hp ON p.id_product = hp.id_product
                    WHERE p.active = 1 
                    AND cp.id_category = '.(int)$id_category.'
                    AND hp.id_product IS NULL';

            $products = Db::getInstance()->executeS($sql);
            
            $added = 0;
            $errors = 0;

            if ($products) {
                foreach ($products as $product) {
                    $insert_sql = 'INSERT INTO `'._DB_PREFIX_.'hideprice_products` 
                                   (id_product, active, custom_text, date_add, date_upd) 
                                   VALUES ('.(int)$product['id_product'].', 1, "'.pSQL($custom_text).'", NOW(), NOW())';
                    
                    if (Db::getInstance()->execute($insert_sql)) {
                        $added++;
                    } else {
                        $errors++;
                    }
                }
            }

            ajaxResponse(array(
                'success' => "Productos añadidos: $added",
                'added' => $added,
                'errors' => $errors
            ));
            break;

        default:
            ajaxResponse(array('error' => 'Acción no válida'));
    }

} catch (Exception $e) {
    ajaxResponse(array('error' => 'Error del servidor: ' . $e->getMessage()));
}