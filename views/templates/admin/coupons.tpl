<div class="panel">
  <div class="panel-heading"><i class="icon-ticket"></i> {l s='Cupones generados' mod='josrafechas'}</div>
  <div class="row jfs-stats">
    <div class="col-sm-3"><strong>{$jf_stats.tries_today|intval}</strong><br>{l s='jugadas hoy' mod='josrafechas'}</div>
    <div class="col-sm-3"><strong>{$jf_stats.wins_today|intval} / {$jf_stats.cap_day|intval}</strong><br>{l s='premios del juego hoy' mod='josrafechas'}</div>
    <div class="col-sm-3"><strong>{$jf_stats.wins_total|intval} / {$jf_stats.cap_total|intval}</strong><br>{l s='premios del juego en la campaña' mod='josrafechas'}</div>
    <div class="col-sm-3"><strong>{$jf_stats.advent_total|intval}</strong><br>{l s='casillas de adviento abiertas' mod='josrafechas'}</div>
  </div>
  {if $jf_coupons}
    <table class="table">
      <thead><tr>
        <th>{l s='Fecha' mod='josrafechas'}</th><th>{l s='Cliente' mod='josrafechas'}</th><th>{l s='Origen' mod='josrafechas'}</th>
        <th>{l s='Código' mod='josrafechas'}</th><th>{l s='Válido hasta' mod='josrafechas'}</th><th>{l s='Estado' mod='josrafechas'}</th>
      </tr></thead>
      <tbody>
      {foreach from=$jf_coupons item=c}
        <tr>
          <td>{$c.date|escape:'html':'UTF-8'}</td><td>{$c.customer|escape:'html':'UTF-8'}</td><td>{$c.source|escape:'html':'UTF-8'}</td>
          <td><code>{$c.code|escape:'html':'UTF-8'}</code></td><td>{$c.until|escape:'html':'UTF-8'}</td><td>{$c.state|escape:'html':'UTF-8'}</td>
        </tr>
      {/foreach}
      </tbody>
    </table>
    <p class="help-block">{l s='Los 50 últimos. Son reglas de carrito normales: también las ves en Catálogo > Descuentos.' mod='josrafechas'}</p>
  {else}
    <p>{l s='Todavía no se ha generado ningún cupón.' mod='josrafechas'}</p>
  {/if}
</div>
