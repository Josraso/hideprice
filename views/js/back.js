/**
 * Hide Price Module - Back Office JavaScript COMPLETO
 * Ubicación: /modules/hideprice/views/js/back.js
 */

$(document).ready(function() {
    // URL AJAX - construir correctamente la URL
    var currentUrl = window.location.href;
    var baseUrl = currentUrl.substring(0, currentUrl.indexOf('/admin') || currentUrl.indexOf('/adminps'));
    var ajaxUrl = baseUrl + '/modules/hideprice/controllers/front/ajax.php';
    
    console.log('Base URL:', baseUrl);
    console.log('AJAX URL:', ajaxUrl);

    // Búsqueda de productos en tiempo real
    var searchTimeout;
    $('#product-search').on('keyup', function() {
        var query = $(this).val().trim();
        
        clearTimeout(searchTimeout);
        
        if (query.length < 2) {
            $('#product-search-results').html('<p class="text-muted">Escribe al menos 2 caracteres para buscar</p>');
            return;
        }

        searchTimeout = setTimeout(function() {
            searchProducts(query);
        }, 500);
    });

    // Función para buscar productos
    function searchProducts(query) {
        console.log('Buscando:', query);
        
        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: {
                action: 'searchProducts',
                q: query
            },
            dataType: 'json',
            beforeSend: function() {
                $('#product-search-results').html('<div class="alert alert-info"><i class="icon-spinner icon-spin"></i> Buscando productos...</div>');
            },
            success: function(response) {
                console.log('Respuesta búsqueda:', response);
                displayProductSearchResults(response.products || []);
            },
            error: function(xhr, status, error) {
                console.error('Error AJAX:', {xhr: xhr, status: status, error: error});
                $('#product-search-results').html('<div class="alert alert-danger"><i class="icon-exclamation-triangle"></i> Error al buscar productos. Código: ' + xhr.status + '</div>');
            }
        });
    }

    // Mostrar resultados de búsqueda
    function displayProductSearchResults(products) {
        var resultsContainer = $('#product-search-results');
        
        if (products.length === 0) {
            resultsContainer.html('<div class="alert alert-warning">No se encontraron productos con ese criterio</div>');
            return;
        }

        var html = '<div class="products-results">';
        products.forEach(function(product) {
            html += '<div class="product-result-item" style="border: 1px solid #ddd; padding: 10px; margin: 5px 0; border-radius: 4px; cursor: pointer;" data-product-id="' + product.id_product + '" data-product-name="' + escapeHtml(product.name) + '">';
            html += '<div class="row">';
            html += '<div class="col-md-8">';
            html += '<strong>' + escapeHtml(product.name) + '</strong>';
            if (product.reference) {
                html += '<br><small class="text-muted">Ref: ' + escapeHtml(product.reference) + '</small>';
            }
            html += '</div>';
            html += '<div class="col-md-4 text-right">';
            html += '<small class="text-muted">ID: ' + product.id_product + '</small>';
            html += '<br><span class="btn btn-primary btn-xs">Añadir Producto</span>';
            html += '</div>';
            html += '</div>';
            html += '</div>';
        });
        html += '</div>';
        
        resultsContainer.html(html);
    }

    // Añadir producto al hacer clic
    $(document).on('click', '.product-result-item', function() {
        var productId = $(this).data('product-id');
        var productName = $(this).data('product-name');
        
        var customText = prompt('Texto personalizado para "' + productName + '":\n(Dejar vacío para usar el texto por defecto)', '');
        
        if (customText === null) {
            return; // Usuario canceló
        }

        addProduct(productId, customText, productName);
    });

    // Función para añadir producto
    function addProduct(productId, customText, productName) {
        console.log('Añadiendo producto:', productId, customText);
        
        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: {
                action: 'addProduct',
                id_product: productId,
                custom_text: customText || ''
            },
            dataType: 'json',
            beforeSend: function() {
                showAlert('Añadiendo producto...', 'info');
            },
            success: function(response) {
                console.log('Respuesta añadir:', response);
                if (response.success) {
                    showAlert('Producto "' + productName + '" añadido correctamente', 'success');
                    setTimeout(function() {
                        location.reload();
                    }, 1500);
                } else {
                    showAlert(response.error || 'Error al añadir el producto', 'danger');
                }
            },
            error: function(xhr, status, error) {
                console.error('Error añadir producto:', {xhr: xhr, status: status, error: error});
                showAlert('Error de conexión al añadir el producto', 'danger');
            }
        });
    }

    // Búsqueda de categorías
    $('#category-search').on('keyup', function() {
        var query = $(this).val().toLowerCase();
        
        $('.category-item').each(function() {
            var categoryName = $(this).data('name') || '';
            if (categoryName.indexOf(query) !== -1 || query === '') {
                $(this).show();
            } else {
                $(this).hide();
            }
        });
    });

    // Aplicar productos de categorías seleccionadas
    $('#btn-apply-categories').on('click', function() {
        var selectedCategories = [];
        var customText = $('#category-custom-text').val().trim();
        
        $('.category-checkbox:checked').each(function() {
            selectedCategories.push($(this).data('category'));
        });

        if (selectedCategories.length === 0) {
            showAlert('Debe seleccionar al menos una categoría', 'warning');
            return;
        }

        if (!confirm('¿Está seguro de que quiere añadir todos los productos de las ' + selectedCategories.length + ' categorías seleccionadas?')) {
            return;
        }

        var processedCategories = 0;
        var totalProducts = 0;
        var errors = 0;

        showAlert('Procesando ' + selectedCategories.length + ' categorías...', 'info');

        selectedCategories.forEach(function(categoryId) {
            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: {
                    action: 'addCategoryProducts',
                    id_category: categoryId,
                    custom_text: customText
                },
                dataType: 'json',
                success: function(response) {
                    console.log('Respuesta categoría:', response);
                    processedCategories++;
                    totalProducts += (response.added || 0);
                    errors += (response.errors || 0);
                    
                    if (processedCategories === selectedCategories.length) {
                        showAlert('Proceso completado: ' + totalProducts + ' productos añadidos', 'success');
                        setTimeout(function() {
                            location.reload();
                        }, 2000);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Error categoría:', {xhr: xhr, status: status, error: error});
                    processedCategories++;
                    errors++;
                    
                    if (processedCategories === selectedCategories.length) {
                        showAlert('Proceso completado con algunos errores', 'warning');
                        setTimeout(function() {
                            location.reload();
                        }, 2000);
                    }
                }
            });
        });
    });

    // Actualizar producto
    $(document).on('click', '.update-product', function() {
        var productId = $(this).data('id');
        var customText = $(this).closest('tr').find('.product-custom-text').val();
        var button = $(this);
        
        button.prop('disabled', true).html('<i class="icon-spinner icon-spin"></i>');
        
        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: {
                action: 'updateProduct',
                id_product: productId,
                custom_text: customText
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    showAlert(response.success, 'success');
                    button.closest('tr').addClass('success-bg');
                    setTimeout(function() {
                        button.closest('tr').removeClass('success-bg');
                    }, 3000);
                } else {
                    showAlert(response.error || 'Error al actualizar', 'danger');
                }
            },
            error: function(xhr, status, error) {
                console.error('Error actualizar:', {xhr: xhr, status: status, error: error});
                showAlert('Error de conexión al actualizar el producto', 'danger');
            },
            complete: function() {
                button.prop('disabled', false).html('Actualizar');
            }
        });
    });

    // Toggle estado producto
    $(document).on('click', '.toggle-product', function() {
        var productId = $(this).data('id');
        var button = $(this);
        
        button.prop('disabled', true);
        
        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: {
                action: 'toggleProduct',
                id_product: productId
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    showAlert(response.success, 'success');
                    setTimeout(function() {
                        location.reload();
                    }, 1000);
                } else {
                    showAlert(response.error || 'Error al cambiar estado', 'danger');
                }
            },
            error: function(xhr, status, error) {
                console.error('Error toggle:', {xhr: xhr, status: status, error: error});
                showAlert('Error de conexión al cambiar el estado', 'danger');
            },
            complete: function() {
                button.prop('disabled', false);
            }
        });
    });

    // Eliminar producto
    $(document).on('click', '.remove-product', function() {
        var productId = $(this).data('id');
        var productName = $(this).closest('tr').find('td:eq(1)').text();
        
        if (!confirm('¿Está seguro de que quiere eliminar "' + productName.trim() + '" de la configuración?')) {
            return;
        }
        
        var row = $(this).closest('tr');
        var button = $(this);
        
        button.prop('disabled', true).html('<i class="icon-spinner icon-spin"></i>');
        
        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: {
                action: 'removeProduct',
                id_product: productId
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    showAlert(response.success, 'success');
                    row.fadeOut(500, function() {
                        $(this).remove();
                        checkEmptyTable();
                    });
                } else {
                    showAlert(response.error || 'Error al eliminar', 'danger');
                    button.prop('disabled', false).html('Eliminar');
                }
            },
            error: function(xhr, status, error) {
                console.error('Error eliminar:', {xhr: xhr, status: status, error: error});
                showAlert('Error de conexión al eliminar el producto', 'danger');
                button.prop('disabled', false).html('Eliminar');
            }
        });
    });

    // Verificar si la tabla está vacía
    function checkEmptyTable() {
        if ($('tbody tr').length === 0) {
            $('.table-responsive').after('<p class="alert alert-info">No hay productos configurados</p>');
            $('.table-responsive').hide();
        }
    }

    // Función auxiliar para mostrar alertas
    function showAlert(message, type) {
        var alertClass = 'alert-' + type;
        var iconClass = type === 'success' ? 'icon-check' : (type === 'danger' ? 'icon-exclamation-triangle' : 'icon-info');
        
        var alert = $('<div class="alert ' + alertClass + ' alert-dismissible hideprice-alert" style="margin: 10px 0;">' +
            '<button type="button" class="close" onclick="$(this).parent().remove()">&times;</button>' +
            '<i class="' + iconClass + '"></i> ' + message +
            '</div>');
        
        // Remover alertas anteriores del mismo tipo
        $('.hideprice-alert').remove();
        
        // Insertar la nueva alerta
        $('.panel-body').prepend(alert);
        
        // Auto-ocultar después de 5 segundos para success e info
        if (type === 'success' || type === 'info') {
            setTimeout(function() {
                alert.fadeOut(500, function() {
                    $(this).remove();
                });
            }, 5000);
        }
    }

    // Función auxiliar para escapar HTML
    function escapeHtml(text) {
        var map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return (text || '').toString().replace(/[&<>"']/g, function(m) {
            return map[m];
        });
    }

    // Añadir estilos CSS en línea para feedback visual
    $('<style>')
        .prop('type', 'text/css')
        .html('.success-bg { background-color: #d4edda !important; transition: background-color 0.3s ease; }' +
              '.product-result-item:hover { background-color: #f8f9fa !important; border-color: #007bff !important; }' +
              '.icon-spin { animation: spin 1s linear infinite; }' +
              '@keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }')
        .appendTo('head');

    console.log('HidePrice Admin JS cargado correctamente');
});