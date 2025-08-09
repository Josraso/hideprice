{*
* Hide Price Module Template
* Ubicación: /modules/hideprice/views/templates/hook/custom_text.tpl
*}

<div class="hideprice-container alert alert-info">
    <div class="hideprice-content">
        <p class="hideprice-text">
            <strong>{$custom_text|escape:'html':'UTF-8'}</strong>
        </p>
        <div class="hideprice-contact">
            <a href="{$contact_url|escape:'html':'UTF-8'}?product_name={$product_name|escape:'url':'UTF-8'}&product_reference={$product_reference|escape:'url':'UTF-8'}&product_url={$product_url|escape:'url':'UTF-8'}" 
               class="btn btn-primary hideprice-contact-btn">
                <i class="material-icons">&#xE0BE;</i> {l s='Contactar' mod='hideprice'}
            </a>
        </div>
    </div>
</div>