{extends file='page.tpl'}

{block name='page_content'}
  <section>
    <p>{$total|escape:'html':'UTF-8'}</p>
    <a class="btn btn-primary" href="{$confirm_url|escape:'html':'UTF-8'}">
      {l s='aCuotaz - Cuotas sin tarjeta, sólo con DNI' d='Modules.Wirepayment.Shop'}
    </a>
  </section>
{/block}
