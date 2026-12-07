<div class="jf-products" data-search-url="{$jf_search_url|escape:'html':'UTF-8'}">
  <input type="hidden" name="{$jf_name|escape:'html':'UTF-8'}" value="{$jf_ids|escape:'html':'UTF-8'}" class="jf-products-ids">
  <div class="jf-chips">
    {foreach from=$jf_products item=p}
      <span class="jf-chip" data-id="{$p.id|intval}">#{$p.id|intval} {$p.name|escape:'html':'UTF-8'} <a href="#" class="jf-chip-x" title="{l s='Quitar' mod='josrafechas'}">&times;</a></span>
    {/foreach}
  </div>
  <div class="jf-search-wrap">
    <input type="text" class="jf-search" autocomplete="off" placeholder="{l s='Buscar producto por nombre, referencia o ID' mod='josrafechas'}">
    <ul class="jf-results"></ul>
  </div>
</div>
