{if $status == 'ok'}
    <p>
      {l s='Tu pedido en %s está pagado con aCuotaz.' sprintf=[$shop_name] d='Modules.Psapurata.Shop'}<br/>
      {l s='Referencia del pedido: %s.' sprintf=[$reference] d='Modules.Psapurata.Shop'}
      {l s='Total: %s.' sprintf=[$total] d='Modules.Psapurata.Shop'}
    </p>
{elseif $status == 'pending'}
    <p>
      {l s='Tu pedido en %s está esperando la validación de aCuotaz.' sprintf=[$shop_name] d='Modules.Psapurata.Shop'}<br/>
      {l s='Referencia del pedido: %s.' sprintf=[$reference] d='Modules.Psapurata.Shop'}
      {l s='Total: %s.' sprintf=[$total] d='Modules.Psapurata.Shop'}
    </p>
{else}
    <p class="warning">
      {l s='Hubo un problema con tu pedido. Si crees que es un error, contáctanos.' d='Modules.Psapurata.Shop'}
      <a href="{$contact_url|escape:'html':'UTF-8'}">{l s='Contacto' d='Modules.Psapurata.Shop'}</a>
    </p>
{/if}
