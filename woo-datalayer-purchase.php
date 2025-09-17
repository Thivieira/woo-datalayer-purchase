<?php
/**
 * Plugin Name: Woo DataLayer Purchase Event
 * Description: Envia evento purchase para o DataLayer (GA4 + Meta Ads).
 * Version: 1.1.0
 * Author: Kobkob LLC
 */

if (!defined('ABSPATH')) exit;

add_action('woocommerce_thankyou', 'woo_datalayer_purchase_event', 10, 1);

function woo_datalayer_purchase_event($order_id) {
    if (!$order_id) return;

    $order = wc_get_order($order_id);
    if (!$order) return;

    // Só dispara em status "processing" ou "completed"
    if (!in_array($order->get_status(), ['processing','completed'])) return;

    $items_ga4 = [];
    $items_meta = [];

    foreach ($order->get_items() as $item) {
        $product = $item->get_product();
        $product_id = $product ? $product->get_id() : '';
        $price = wc_get_price_excluding_tax($product, ['qty' => 1]);

        // Formato GA4
        $items_ga4[] = [
            'item_id'   => $product_id,
            'item_name' => $item->get_name(),
            'price'     => $price,
            'quantity'  => $item->get_quantity()
        ];

        // Formato Meta Ads
        $items_meta[] = [
            'id'         => $product_id,
            'quantity'   => $item->get_quantity(),
            'item_price' => $price
        ];
    }

    ?>
    <script>
    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push({
        event: "purchase",
        transaction_id: "<?php echo $order->get_order_number(); ?>",
        value: <?php echo $order->get_total(); ?>,
        currency: "<?php echo $order->get_currency(); ?>",
        items: <?php echo wp_json_encode($items_ga4); ?>,     // GA4
        contents: <?php echo wp_json_encode($items_meta); ?>  // Meta Ads
    });
    </script>
    <?php
}
