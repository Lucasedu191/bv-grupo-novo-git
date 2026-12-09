<?php
/**
 * Bloco de Proteção com valores variáveis por grupo.
 * Só deve ser chamado em produtos do tipo "diario".
 * Usa: $a['produto_id']
 */
if (!defined('ABSPATH')) exit;

$produto_id = $a['produto_id'] ?? 0;
$p = $produto_id ? wc_get_product($produto_id) : null;
if (!$p) return;

$grupo = BVGN_RenderPT::grupo_produto($p->get_id(), $p->get_name());
$deposit = BVGN_Deposits::daily($p->get_id(), $p->get_name(), $grupo);
$caucao = $deposit['sem_protecao'];
$caucaoProtecao = $deposit['com_protecao'];

// Mapeamento cor x grupo
$grupo_cor = [
  'A' => 'verde', 'B' => 'verde', 'C' => 'verde',
  'D' => 'azul',  'E' => 'azul',  'F' => 'azul', 'G' => 'azul',
  'H' => 'laranja',
  'I' => 'azul'
];

// Tabela de proteção por cor
$protecao = [
  'verde'   => ['basica' => 36.90, 'premium' => 66.90],
  'azul'    => ['basica' => 47.90, 'premium' => 86.90],
  'laranja' => ['basica' => 68.90, 'premium' => 128.90],
];

$cor    = $grupo_cor[$grupo] ?? 'verde';
$precoB = $protecao[$cor]['basica'];
$precoP = $protecao[$cor]['premium'];
?>

<div class="bvgn-taxas bvgn-cards-3"
  
     data-bvgn-protecao-grupo="<?php echo esc_attr($grupo); ?>">
  <div class="bvgn-totais-titulo">Proteção</div>

  <?php if ($deposit['sem_protecao_disponivel']): ?>
    <label class="bvgn-taxa">
      <input type="radio"
             name="bvgn_protecao"
             value="sem"
             data-preco-dia="0"
             data-caucao="<?php echo esc_attr($caucao); ?>">
      <span class="lbl">
        <img class="bvgn-icon" src="<?php echo BVGN_URL . 'assets/svg/passos01.svg'; ?>" alt="">
        <span class="texto">Sem proteção<br>caução de</span>
        <span class="preco"><?php echo wc_price($caucao); ?></span>
        <span class="botao-fake">Selecionar</span>
      </span>
    </label>
  <?php else: ?>
    <div class="bvgn-caucao-informativo">
      <span class="bvgn-caucao-informativo__icone">
        <img class="bvgn-icon" src="<?php echo BVGN_URL . 'assets/svg/passos01.svg'; ?>" alt="">
      </span>
      <span class="bvgn-caucao-informativo__texto">
        Caução sem proteção de R$ <?php echo number_format($caucao, 2, ',', '.'); ?> – tratada diretamente com a equipe no atendimento.
      </span>
    </div>
  <?php endif; ?>

  <label class="bvgn-taxa">
    <input type="radio" name="bvgn_protecao" value="basica"
           data-rotulo="Proteção Básica"
           data-preco-dia="<?php echo esc_attr($precoB); ?>"
           data-caucao="<?php echo esc_attr($caucaoProtecao); ?>"
           checked>
    <span class="lbl">
      <img class="bvgn-icon" src="<?php echo BVGN_URL . 'assets/svg/passos02.svg'; ?>" alt="">
      <span class="texto">Proteção Básica<br><small>Caução de <?php echo wc_price($caucaoProtecao); ?></small></span>
      <span class="preco">
        <?php echo wc_price($precoB); ?>
      </span>

      <span class="botao-fake">Selecionar</span>
    </span>
  </label>

  <label class="bvgn-taxa">
    <input type="radio" name="bvgn_protecao" value="premium"
           data-rotulo="Proteção Premium"
           data-preco-dia="<?php echo esc_attr($precoP); ?>"
           data-caucao="<?php echo esc_attr($caucaoProtecao); ?>">
    <span class="lbl">
      <img class="bvgn-icon" src="<?php echo BVGN_URL . 'assets/svg/passos03.svg'; ?>" alt="">
      <span class="texto">Proteção Premium<br><small>Caução de <?php echo wc_price($caucaoProtecao); ?></small></span>
      <span class="preco">
        <?php echo wc_price($precoP); ?>
      </span>

      <span class="botao-fake">Selecionar</span>
    </span>
  </label>
</div>
