<div class="jfs-products" data-search-url="{$jf_search_url|escape:'html':'UTF-8'}">
  <input type="hidden" name="{$jf_name|escape:'html':'UTF-8'}" value="{$jf_ids|escape:'html':'UTF-8'}" class="jfs-products-ids">
  <div class="jfs-chips">
    {foreach from=$jf_products item=p}
      <span class="jfs-chip" data-id="{$p.id|intval}">#{$p.id|intval} {$p.name|escape:'html':'UTF-8'} <a href="#" class="jfs-chip-x" title="{l s='Quitar' mod='josrafechas'}">&times;</a></span>
    {/foreach}
  </div>
  <div class="jfs-search-wrap">
    <input type="text" class="jfs-search" autocomplete="off" placeholder="{l s='Buscar producto por nombre, referencia o ID' mod='josrafechas'}">
    <ul class="jfs-results"></ul>
  </div>
</div>
