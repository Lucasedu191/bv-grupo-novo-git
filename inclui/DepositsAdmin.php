<?php
if (!defined('ABSPATH')) exit;

class BVGN_DepositsAdmin {
  const SLUG = 'bvgn-caucoes';
  const ACTION = 'bvgn_salvar_caucao';
  const CAPABILITY = 'manage_options';
  const DAILY_CATEGORY = 'aluguel-de-carros-diaria';

  public static function init() {
    add_action('admin_menu', [__CLASS__, 'menu']);
    add_action('admin_post_' . self::ACTION, [__CLASS__, 'save']);
  }

  public static function menu() {
    add_submenu_page('edit.php?post_type=bvgn_cotacao', 'Cauções', 'Cauções', self::CAPABILITY, self::SLUG, [__CLASS__, 'render']);
  }

  private static function amount($value) {
    if (!is_string($value)) return null;

    $value = trim(wp_unslash($value));
    if (preg_match('/^\d{1,3}(?:\.\d{3})+(?:,\d{1,2})?$/D', $value)) {
      $value = str_replace('.', '', $value);
    }
    $value = str_replace(',', '.', $value);
    if (!preg_match('/^\d{1,9}(?:\.\d{1,2})?$/D', $value)) return null;

    return number_format((float) $value, 2, '.', '');
  }

  public static function save() {
    if (!current_user_can(self::CAPABILITY)) {
      wp_die('Você não tem permissão para editar cauções.', '', ['response' => 403]);
    }

    $product_id = filter_var($_POST['produto_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    check_admin_referer(self::ACTION . '_' . $product_id);
    if (!$product_id || get_post_type($product_id) !== 'product'
        || !has_term(self::DAILY_CATEGORY, 'product_cat', $product_id)
        || BVGN_RenderPT::tipo_por_categoria($product_id) !== 'diario') {
      wp_die('Selecione um produto de locação diária.', '', ['response' => 400]);
    }

    $amounts = [
      'com_protecao' => self::amount($_POST['com_protecao'] ?? null),
      'sem_protecao' => self::amount($_POST['sem_protecao'] ?? null),
    ];
    $status = 'invalid';
    if (!in_array(null, $amounts, true)) {
      update_post_meta($product_id, BVGN_Deposits::META_KEY, $amounts);
      $status = get_post_meta($product_id, BVGN_Deposits::META_KEY, true) === $amounts ? 'saved' : 'error';
    }

    wp_safe_redirect(add_query_arg([
      'post_type' => 'bvgn_cotacao',
      'page' => self::SLUG,
      'status' => $status,
    ], admin_url('edit.php')) . '#bvgn-caucao-' . $product_id);
    exit;
  }

  public static function render() {
    if (!current_user_can(self::CAPABILITY)) return;

    $products = function_exists('wc_get_products') ? wc_get_products([
      'status' => ['publish', 'private', 'draft'],
      'category' => [self::DAILY_CATEGORY],
      'orderby' => 'title',
      'order' => 'ASC',
      'limit' => -1,
    ]) : [];
    $products = array_filter($products, function ($product) {
      return BVGN_RenderPT::tipo_por_categoria($product->get_id()) === 'diario';
    });
    $messages = [
      'saved' => 'Caução atualizada.',
      'invalid' => 'Informe dois valores em reais, com até duas casas decimais.',
      'error' => 'Não foi possível salvar a caução.',
    ];
    $status = is_string($_GET['status'] ?? null) ? sanitize_key($_GET['status']) : '';
    ?>
    <div class="wrap">
      <h1>Cauções</h1>
      <p>Defina a caução de cada produto de locação diária. O valor com proteção vale para as opções Básica e Premium.</p>
      <?php if (isset($messages[$status])): ?>
        <div class="notice <?php echo $status === 'saved' ? 'notice-success' : 'notice-error'; ?>"><p><?php echo esc_html($messages[$status]); ?></p></div>
      <?php endif; ?>
      <?php if (!$products): ?>
        <p>Nenhum produto de locação diária encontrado.</p>
      <?php else: ?>
        <table class="widefat striped">
          <thead><tr>
            <th scope="col">Produto</th>
            <th scope="col">Com proteção (R$)</th>
            <th scope="col">Sem proteção (R$)</th>
            <th scope="col">Ações</th>
          </tr></thead>
          <tbody>
          <?php foreach ($products as $product):
            $id = $product->get_id();
            $name = $product->get_name();
            $group = BVGN_RenderPT::grupo_produto($id, $name);
            $amounts = BVGN_Deposits::daily($id, $name, $group);
            $form = 'bvgn-caucao-' . $id;
          ?>
            <tr>
              <th scope="row"><?php echo esc_html($name); ?></th>
              <?php foreach (['com_protecao' => 'Com proteção', 'sem_protecao' => 'Sem proteção'] as $field => $label): ?>
                <td>
                  <input type="text" size="14" inputmode="decimal" required
                    form="<?php echo esc_attr($form); ?>" name="<?php echo esc_attr($field); ?>"
                    aria-label="<?php echo esc_attr($label . ' (R$) — ' . $name); ?>"
                    value="<?php echo esc_attr(number_format($amounts[$field], 2, ',', '')); ?>">
                  <?php if ($field === 'sem_protecao' && !$amounts['sem_protecao_disponivel']): ?>
                    <p class="description">Valor informado para atendimento.</p>
                  <?php endif; ?>
                </td>
              <?php endforeach; ?>
              <td>
                <form id="<?php echo esc_attr($form); ?>" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                  <input type="hidden" name="action" value="<?php echo esc_attr(self::ACTION); ?>">
                  <input type="hidden" name="produto_id" value="<?php echo esc_attr($id); ?>">
                  <?php wp_nonce_field(self::ACTION . '_' . $id, '_wpnonce', false); ?>
                  <button type="submit" class="button">Salvar</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
    <?php
  }
}

BVGN_DepositsAdmin::init();
