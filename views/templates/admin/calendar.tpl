<div class="panel jfs-calendar-panel">
  <div class="panel-heading"><i class="icon-calendar"></i> {l s='Calendario: qué se ve cada día' mod='josrafechas'}</div>
  {if !$jf_enabled}
    <div class="alert alert-warning">{l s='El módulo está apagado: no se ve nada ningún día.' mod='josrafechas'}</div>
  {/if}
  <div class="jfs-legend">
    {foreach from=$jf_legend item=l}
      <span class="jfs-legend-item{if !$l.on} jfs-off{/if}"><i style="background:{$l.color|escape:'html':'UTF-8'}"></i>{$l.label|escape:'html':'UTF-8'} <small>{$l.dates|escape:'html':'UTF-8'}{if !$l.on} · {l s='apagado' mod='josrafechas'}{/if}</small></span>
    {/foreach}
  </div>
  <div class="row">
  {foreach from=$jf_months item=m}
    <div class="col-lg-4">
      <h4 class="jfs-month">{$m.name|escape:'html':'UTF-8'}</h4>
      <table class="jfs-cal">
        <thead><tr><th>L</th><th>M</th><th>X</th><th>J</th><th>V</th><th>S</th><th>D</th></tr></thead>
        <tbody><tr>
        {foreach from=$m.cells item=c name=cells}
          {if $c === null}
            <td class="jfs-empty"></td>
          {else}
            {capture name=tip}{foreach from=$c.effects item=e name=ef}{$e.label}{if !$smarty.foreach.ef.last}, {/if}{/foreach}{/capture}
            <td class="{if $c.today}jfs-today{/if}{if $c.campaign} jfs-campaign{/if}" title="{$smarty.capture.tip|escape:'html':'UTF-8'}">
              <span class="jfs-num">{$c.day|intval}</span>
              <span class="jfs-dots">{foreach from=$c.effects item=e}<i style="background:{$e.color|escape:'html':'UTF-8'}"></i>{/foreach}</span>
            </td>
          {/if}
          {if $smarty.foreach.cells.iteration % 7 == 0 && !$smarty.foreach.cells.last}</tr><tr>{/if}
        {/foreach}
        </tr></tbody>
      </table>
    </div>
  {/foreach}
  </div>
  <p class="help-block">{l s='Pasa el ratón por un día para ver sus efectos. Fondo verde claro: días de la campaña (los cupones caducan como muy tarde al acabar).' mod='josrafechas'}</p>
</div>
