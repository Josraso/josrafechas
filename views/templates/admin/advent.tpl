<table class="table jfs-advent">
  <thead>
    <tr>
      <th>{l s='Casilla' mod='josrafechas'}</th>
      <th>{l s='Día' mod='josrafechas'}</th>
      <th>{l s='Con premio' mod='josrafechas'}</th>
      <th>{l s='Tipo' mod='josrafechas'}</th>
      <th>{l s='Valor' mod='josrafechas'}</th>
      <th>{l s='Pedido mínimo (€)' mod='josrafechas'}</th>
    </tr>
  </thead>
  <tbody>
  {foreach from=$jf_days item=d}
    <tr>
      <td><strong>{$d.n|intval}</strong></td>
      <td>{$d.date|escape:'html':'UTF-8'}</td>
      <td><input type="checkbox" name="advent_on_day[{$d.n|intval}]" value="1"{if $d.on} checked{/if}></td>
      <td>
        <select name="advent_type[{$d.n|intval}]" class="fixed-width-lg">
          {foreach from=$jf_types key=k item=label}
            <option value="{$k|escape:'html':'UTF-8'}"{if $d.type == $k} selected{/if}>{$label|escape:'html':'UTF-8'}</option>
          {/foreach}
        </select>
      </td>
      <td><input type="text" name="advent_value[{$d.n|intval}]" value="{$d.value|escape:'html':'UTF-8'}" class="fixed-width-sm"></td>
      <td><input type="text" name="advent_min[{$d.n|intval}]" value="{$d.min|escape:'html':'UTF-8'}" class="fixed-width-sm"></td>
    </tr>
  {/foreach}
  </tbody>
</table>
<p class="help-block">{l s='Si cambias las fechas del calendario, guarda una vez para ver las casillas nuevas.' mod='josrafechas'}</p>
