<?php
if (!defined('ABSPATH')) exit;
class BVGN_TariffHistoryAdmin {
  const SLUG='bvgn-historico-tarifas';
  public static function init(){ add_action('admin_menu',[__CLASS__,'menu']); }
  public static function menu(){ add_submenu_page('edit.php?post_type=bvgn_cotacao','Histórico de Tarifas','Histórico de Tarifas','manage_options',self::SLUG,[__CLASS__,'render']); }
  private static function input($key){ return isset($_GET[$key])&&is_string($_GET[$key])?sanitize_text_field(wp_unslash($_GET[$key])):''; }
  public static function date($v){ if(!preg_match('/^\\d{4}-\\d{2}-\\d{2}$/',$v))return null; $d=DateTimeImmutable::createFromFormat('!Y-m-d',$v,wp_timezone());return $d&&$d->format('Y-m-d')===$v?$d:null; }
  private static function label($id){$title=get_the_title($id);return ($title!==''?$title:'Grupo removido').' (#'.absint($id).')';}
  private static function pagination($result, $base, $group, $start, $end) {
    $size=BVGN_TariffHistoryRepository::PAGE_SIZE;
    $pages=(int)ceil($result['total']/$size);
    if($pages<=1)return '';
    $url=add_query_arg(['grupo_id'=>$group,'data_inicial'=>$start,'data_final'=>$end],$base);
    $links=paginate_links([
      'base'=>add_query_arg('pagina','%#%',$url),'format'=>'','current'=>$result['page'],'total'=>$pages,
      'show_all'=>false,'end_size'=>1,'mid_size'=>2,'prev_text'=>'« Anterior','next_text'=>'Próxima »',
    ]);
    return '<div class="tablenav"><div class="tablenav-pages">'.wp_kses_post($links).'</div></div>';
  }
  public static function render(){
    if(!current_user_can('manage_options'))wp_die('Sem permissão.'); BVGN_TariffHistoryRepository::install();
    if (isset($_POST['bvgn_generate_daily_history'])) {
      check_admin_referer('bvgn_generate_daily_history');
      BVGN_TariffHistory::record_date(current_time('Y-m-d'));
      echo '<div class="notice notice-success is-dismissible"><p>Histórico de hoje gerado/atualizado para todos os grupos ativos.</p></div>';
    }
    $group=absint(self::input('grupo_id')); $startText=self::input('data_inicial'); $endText=self::input('data_final'); $start=self::date($startText);$end=self::date($endText);
    $invalid=($startText!==''&&!$start)||($endText!==''&&!$end)||($start&&$end&&$start>$end);
    $result=$invalid?['rows'=>[],'total'=>0,'page'=>1]:BVGN_TariffHistoryRepository::search($group,$start?$start->format('Y-m-d'):'',$end?$end->format('Y-m-d'):'',max(1,absint(self::input('pagina'))));
    $base=admin_url('edit.php?post_type=bvgn_cotacao&page='.self::SLUG);$groups=BVGN_TariffHistoryRepository::groups(); if($group&&!in_array((string)$group,array_map('strval',$groups),true))$groups[]=$group;
    $pagination=self::pagination($result,$base,$group,$startText,$endText);
    $first=$result['total']?($result['page']-1)*BVGN_TariffHistoryRepository::PAGE_SIZE+1:0;
    $last=min($result['total'],$result['page']*BVGN_TariffHistoryRepository::PAGE_SIZE);
    // Os snapshots antigos reutilizam campos; a apresentação separa as modalidades.
    $columns=[
      ['1 diária','valor_diaria','diaria'],
      ['3 dias','valor_3_dias','diaria'],
      ['7 dias','valor_7_dias','diaria'],
      ['15 dias','valor_15_dias','diaria'],
      ['Mensal / 1.000 km','valor_3_dias','mensal'],
      ['Mensal / 3.000 km','valor_7_dias','mensal'],
      ['Mensal / 5.000 km','valor_15_dias','mensal'],
      ['Proteção Básica / diária','protecao_basica','todas'],
      ['Proteção Premium / diária','protecao_premium','todas'],
      ['Limpeza / única','taxa_lavagem','todas'],
    ];
    ?>
    <style>
      .bvgn-history-table-scroll { max-width: 100%; overflow-x: auto; }
      .bvgn-history-table { table-layout: auto; }
      .bvgn-history-table th, .bvgn-history-table td { padding: 12px; vertical-align: middle; }
      .bvgn-history-table th:first-child, .bvgn-history-table td:first-child { white-space: nowrap; }
      .bvgn-history-table th:nth-child(2), .bvgn-history-table td:nth-child(2) { min-width: 220px; }
      .bvgn-history-table th:nth-child(3), .bvgn-history-table td:nth-child(3) { white-space: nowrap; text-align: left; }
      .bvgn-history-table th:nth-child(n+4) { min-width: 85px; text-align: right; }
      .bvgn-history-table td:nth-child(n+4) { white-space: nowrap; text-align: right; font-variant-numeric: tabular-nums; }
      .bvgn-history-table-scroll:focus-visible { outline: 2px solid #2271b1; outline-offset: 2px; }
    </style>
    <div class="wrap"><h1>Histórico de Tarifas</h1><p>Valores vigentes por grupo e data, no fuso horário configurado no WordPress.</p>
    <form method="post" style="margin:12px 0;"><?php wp_nonce_field('bvgn_generate_daily_history'); ?><input type="hidden" name="bvgn_generate_daily_history" value="1"><button type="submit" class="button">Gerar histórico de hoje agora</button></form>
    <form method="get" action="<?php echo esc_url(admin_url('edit.php')); ?>"><input type="hidden" name="post_type" value="bvgn_cotacao"><input type="hidden" name="page" value="<?php echo esc_attr(self::SLUG); ?>">
    <label>Grupo <select name="grupo_id"><option value="0">Todos os grupos</option><?php foreach($groups as $id): ?><option value="<?php echo esc_attr($id); ?>" <?php selected($group,$id); ?>><?php echo esc_html(self::label($id)); ?></option><?php endforeach; ?></select></label>
    <label>Data inicial <input type="date" name="data_inicial" value="<?php echo esc_attr($startText); ?>"></label><label>Data final <input type="date" name="data_final" value="<?php echo esc_attr($endText); ?>"></label><button class="button button-primary">Filtrar</button> <a class="button" href="<?php echo esc_url($base); ?>">Limpar filtros</a></form>
    <?php if($invalid): ?><div class="notice notice-error inline"><p>Informe datas válidas, com a inicial anterior ou igual à final.</p></div><?php endif; ?>
    <p><?php echo esc_html(sprintf('Exibindo %d a %d de %d registros (%d por página).',$first,$last,$result['total'],BVGN_TariffHistoryRepository::PAGE_SIZE)); ?></p>
    <?php echo $pagination; ?><div class="bvgn-history-table-scroll" role="region" aria-label="Tabela de tarifas" tabindex="0"><table class="widefat striped bvgn-history-table">
    <thead><tr><th>Data</th><th>Grupo</th><th>Categoria</th><?php foreach($columns as $column): ?><th><?php echo esc_html($column[0]); ?></th><?php endforeach; ?></tr></thead>
    <tbody><?php if(!$result['rows']): ?><tr><td colspan="<?php echo esc_attr(3+count($columns)); ?>">Nenhum histórico encontrado para os filtros informados.</td></tr><?php endif; ?>
    <?php foreach($result['rows'] as $row): $type=$row['valor_diaria'] === null ? 'mensal' : 'diaria'; ?>
      <tr><td><?php echo esc_html(DateTimeImmutable::createFromFormat('!Y-m-d',$row['data_referencia'])->format('d/m/Y')); ?></td><td><?php echo esc_html(self::label($row['grupo_id'])); ?></td><td><?php echo esc_html($type === 'mensal' ? 'Mensal' : 'Diária'); ?></td>
      <?php foreach($columns as $column):
        $value=$row[$column[1]] ?? null;
        $applicable=$column[2] === 'todas' || $column[2] === $type;
      ?><td><?php echo esc_html(!$applicable?'—':(!is_numeric($value)?'Indisponível':'R$ '.number_format((float)$value,2,',','.'))); ?></td><?php endforeach; ?></tr>
    <?php endforeach; ?></tbody></table></div>
    <?php echo $pagination; ?></div><?php
  }
}
BVGN_TariffHistoryAdmin::init();
