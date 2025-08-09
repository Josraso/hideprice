/**
 * Hide Price Module - Front Office JavaScript COMPLETO
 * Ubicación: /modules/hideprice/views/js/front.js
 */

$(document).ready(function() {
    
    // Mejorar el enlace de contacto con información del producto
    $('.hideprice-contact-btn').on('click', function(e) {
        var url = $(this).attr('href');
        
        // Si el enlace ya contiene parámetros, no hacer nada más
        if (url.indexOf('product_name=') !== -1) {
            return true;
        }
        
        e.preventDefault();
        
        // Obtener información del producto de la página actual
        var productName = $('h1[itemprop="name"]').text() || $('.h1').first().text() || document.title;
        var productRef = $('[data-product-reference]').attr('data-product-reference') || '';
        var currentUrl = window.location.href;
        
        // Construir URL con parámetros
        var separator = url.indexOf('?') !== -1 ? '&' : '?';
        var newUrl = url + separator + 
            'product_name=' + encodeURIComponent(productName.trim()) +
            '&product_reference=' + encodeURIComponent(productRef) +
            '&product_url=' + encodeURIComponent(currentUrl);
        
        // Redireccionar
        window.location.href = newUrl;
    });

    // Función para ocultar elementos de precio dinámicamente
    function hidePriceElements() {
        var priceSelectors = [
            '.product-price',
            '.price',
            '.current-price',
            '.regular-price', 
            '.current-price-value',
            '.product-price-and-shipping',
            '.product-actions .btn-primary:contains("Añadir")',
            '.product-actions .btn-primary:contains("Add")',
            '.add-to-cart',
            '.product-add-to-cart',
            '.product-quantities',
            '.product-minimal-quantity',
            '.product-out-of-stock',
            '.product-availability',
            '.discount-percentage',
            '.discount-amount',
            '.unit-price-ratio',
            '.product-ecotax'
        ];
        
        // Ocultar elementos si existe el contenedor hideprice
        if ($('.hideprice-container').length > 0) {
            priceSelectors.forEach(function(selector) {
                $(selector).hide();
            });
        }
    }

    // Ejecutar ocultación inicial
    hidePriceElements();
    
    // Observador para cambios dinámicos (útil para AJAX)
    if (window.MutationObserver) {
        var observer = new MutationObserver(function(mutations) {
            var shouldHide = false;
            mutations.forEach(function(mutation) {
                if (mutation.type === 'childList' && mutation.addedNodes.length > 0) {
                    for (var i = 0; i < mutation.addedNodes.length; i++) {
                        var node = mutation.addedNodes[i];
                        if (node.nodeType === 1) { // Element node
                            if ($(node).hasClass('hideprice-container') || 
                                $(node).find('.hideprice-container').length > 0) {
                                shouldHide = true;
                                break;
                            }
                        }
                    }
                }
            });
            
            if (shouldHide) {
                setTimeout(hidePriceElements, 100);
            }
        });
        
        // Observar cambios en el body
        observer.observe(document.body, {
            childList: true,
            subtree: true
        });
    }

    // Función para pre-rellenar formulario de contacto (si existe)
    function prefillContactForm() {
        var urlParams = new URLSearchParams(window.location.search);
        var productName = urlParams.get('product_name');
        var productRef = urlParams.get('product_reference');
        var productUrl = urlParams.get('product_url');
        
        if (productName) {
            // PrestaShop 1.7/8 contact form selectors
            var messageField = $('#contactform-message, [name="message"], #message');
            var subjectSelect = $('#contactform-id_contact, [name="id_contact"], #id_contact');
            
            if (messageField.length > 0) {
                var message = 'Consulta sobre el producto: ' + productName;
                if (productRef) {
                    message += ' (Ref: ' + productRef + ')';
                }
                if (productUrl) {
                    message += '\nURL del producto: ' + productUrl;
                }
                message += '\n\nMensaje:\n';
                
                messageField.val(message);
                messageField.focus();
                
                // Posicionar cursor al final
                var messageElement = messageField[0];
                if (messageElement.setSelectionRange) {
                    messageElement.setSelectionRange(message.length, message.length);
                }
            }
            
            // Intentar seleccionar "Información del producto" o similar en el select de asunto
            if (subjectSelect.length > 0) {
                var options = subjectSelect.find('option');
                options.each(function() {
                    var optionText = $(this).text().toLowerCase();
                    if (optionText.includes('producto') || 
                        optionText.includes('information') || 
                        optionText.includes('consulta')) {
                        $(this).prop('selected', true);
                        return false;
                    }
                });
            }
        }
    }
    
    // Ejecutar pre-relleno si estamos en página de contacto
    if (window.location.pathname.includes('/contact') || 
        window.location.pathname.includes('/contacto')) {
        prefillContactForm();
    }

    // Función para mejorar la accesibilidad
    function improveAccessibility() {
        $('.hideprice-container').attr('role', 'alert');
        $('.hideprice-contact-btn').attr('aria-label', 'Contactar para consultar precio del producto');
    }
    
    improveAccessibility();

    // Función para tracking/analytics (opcional)
    function trackHidePriceInteraction(action, productId) {
        // Google Analytics 4
        if (typeof gtag !== 'undefined') {
            gtag('event', 'hideprice_interaction', {
                'action': action,
                'product_id': productId
            });
        }
        
        // Google Analytics Universal
        if (typeof ga !== 'undefined') {
            ga('send', 'event', 'HidePrice', action, productId);
        }
        
        // Otras plataformas de analytics se pueden añadir aquí
    }
    
    // Tracking de clicks en botón de contacto
    $('.hideprice-contact-btn').on('click', function() {
        var productId = $('[data-product-id]').attr('data-product-id') || 
                       $('input[name="id_product"]').val() ||
                       new URLSearchParams(window.location.search).get('id_product');
        
        trackHidePriceInteraction('contact_click', productId);
    });

    // Utilidad para debug (solo en modo desarrollo)
    if (window.location.hostname === 'localhost' || 
        window.location.search.includes('debug=1')) {
        
        window.hidepriceDebug = {
            showHiddenElements: function() {
                console.log('Elementos ocultos por HidePrice:');
                $('[style*="display: none"], [style*="display:none"]').each(function() {
                    if ($(this).css('display') === 'none') {
                        console.log(this);
                    }
                });
            },
            
            testContactLink: function() {
                var link = $('.hideprice-contact-btn').attr('href');
                console.log('URL de contacto:', link);
                return link;
            },
            
            getProductInfo: function() {
                return {
                    name: $('h1[itemprop="name"]').text() || $('.h1').first().text(),
                    reference: $('[data-product-reference]').attr('data-product-reference'),
                    id: $('[data-product-id]').attr('data-product-id'),
                    url: window.location.href
                };
            }
        };
        
        console.log('HidePrice Debug Utils disponibles en window.hidepriceDebug');
    }
});