<div class="jfs-file">
  <p><img src="{$jf_src|escape:'html':'UTF-8'}" alt="" class="jfs-file-preview{if $jf_small} jfs-file-small{/if}"></p>
  <input type="file" name="{$jf_name|escape:'html':'UTF-8'}" accept=".png,.jpg,.jpeg,.gif,.webp,.ico">
  {if $jf_own}
    <p class="checkbox"><label><input type="checkbox" name="{$jf_name|escape:'html':'UTF-8'}_default" value="1"> {l s='Quitar la mía y volver a la imagen de serie' mod='josrafechas'}</label></p>
  {/if}
</div>
