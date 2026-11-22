<?php
/**
 * Seasonal sale promo for the premium version.
 *
 * @package Simple_Floating_Menu
 */

defined('ABSPATH') or die;

if (!function_exists('sfm_get_active_sale')) {

    /* The sale running today, or false. Month-day windows, so they repeat yearly. */

    function sfm_get_active_sale() {
        $sales = apply_filters('sfm_sale_campaigns', array(
            array(
                'id' => 'blackfriday',
                'start' => '11-20',
                'end' => '12-02',
                'icon' => 'dashicons-tag',
                'label' => __('Black Friday Sale', 'simple-floating-menu'),
                'title' => __('Black Friday on Super Floating & Flying Menu', 'simple-floating-menu'),
                'button' => __('Get the Black Friday deal', 'simple-floating-menu'),
                'discount' => 40,
            ),
            array(
                'id' => 'newyear',
                'start' => '12-15',
                'end' => '01-05',
                'icon' => 'dashicons-buddicons-community',
                'label' => __('Holiday Sale', 'simple-floating-menu'),
                'title' => __('Holiday deal on Super Floating & Flying Menu', 'simple-floating-menu'),
                'button' => __('Get the holiday deal', 'simple-floating-menu'),
                'discount' => 40,
            ),
        ));

        $today = current_time('m-d');

        foreach ($sales as $sale) {
            if (empty($sale['start']) || empty($sale['end'])) {
                continue;
            }

            // An end before the start means the window crosses New Year.
            if ($sale['end'] < $sale['start']) {
                $running = ($today >= $sale['start'] || $today <= $sale['end']);
            } else {
                $running = ($today >= $sale['start'] && $today <= $sale['end']);
            }

            if ($running) {
                $year = (int) current_time('Y');
                if ($sale['end'] < $sale['start'] && $today <= $sale['end']) {
                    $year--;
                }
                $sale['key'] = sanitize_key('sale-' . $sale['id'] . '-' . $year);
                /* translators: %d: discount percentage */
                $sale['discount'] = $sale['discount'] ? sprintf(__('%d%% OFF', 'simple-floating-menu'), absint($sale['discount'])) : '';

                return $sale;
            }
        }

        return false;
    }

}

if (!class_exists('SFM_Sale')) {

    class SFM_Sale {

        const PRO_URL = 'https://1.envato.market/LPXYao';

        private $sale = false;

        public function __construct() {
            // admin_menu runs before admin_init, so both hooks check the sale themselves.
            add_action('admin_menu', array($this, 'menu_badge'), 999);
            add_action('admin_init', array($this, 'init'), 20);
        }

        private function sale() {
            if (false === $this->sale) {
                $this->sale = current_user_can('manage_options') ? sfm_get_active_sale() : null;
            }

            return $this->sale;
        }

        public function init() {
            if (!$this->sale()) {
                return;
            }

            add_filter('plugin_action_links_' . SFM_PLUGIN_BASENAME, array($this, 'action_link'));

            if (!Simple_Floating_Menu::is_dismissed($this->sale['key'])) {
                add_action('admin_enqueue_scripts', array($this, 'enqueue'));
                add_action('admin_footer', array($this, 'launcher'));
            }
        }

        /* Plugin settings, Free vs Pro and the Floating Menus screens. */
        private function is_plugin_screen() {
            $screen = function_exists('get_current_screen') ? get_current_screen() : null;
            if (!$screen) {
                return false;
            }

            if (false !== strpos($screen->id, 'simple-floating-menu') || false !== strpos($screen->id, 'sfm-')) {
                return true;
            }

            return class_exists('SFM_Standalone') && $screen->post_type === SFM_Standalone::POST_TYPE;
        }

        public function menu_badge() {
            global $submenu;

            if (!$this->sale() || empty($submenu['simple-floating-menu'])) {
                return;
            }

            foreach ($submenu['simple-floating-menu'] as $i => $item) {
                if ('sfm-free-vs-pro' === $item[2]) {
                    $submenu['simple-floating-menu'][$i][0] .= ' <span class="sfm-sale-badge">' . esc_html__('Sale', 'simple-floating-menu') . '</span>';
                }
            }
        }

        public function action_link($links) {
            $links['sfm-sale-deal'] = sprintf('<a class="sfm-sale-link" href="%s" target="_blank" rel="noopener">%s</a>', esc_url(self::PRO_URL), esc_html($this->sale['discount'] ? $this->sale['label'] . ' – ' . $this->sale['discount'] : $this->sale['label']));

            return $links;
        }

        public function enqueue() {
            if (!$this->is_plugin_screen()) {
                return;
            }

            wp_enqueue_style('dashicons');
            wp_enqueue_style('sfm-sale', SFM_URL . 'assets/css/sale.css', array(), SFM_VERSION);
            wp_enqueue_script('sfm-sale', SFM_URL . 'assets/js/sale.js', array(), SFM_VERSION, true);
        }

        public function launcher() {
            if (!$this->is_plugin_screen()) {
                return;
            }

            $sale = $this->sale;
            $perks = array(
                array('dashicons-layout', __('100+ ready-made designs, imported in one click', 'simple-floating-menu')),
                array('dashicons-image-filter', __('Circular fans, side panels, full screen and one page menus', 'simple-floating-menu')),
                array('dashicons-calendar-alt', __('Show menus by schedule, user role and device', 'simple-floating-menu')),
                array('dashicons-admin-appearance', __('37 panel animations and 16 animated trigger icons', 'simple-floating-menu')),
            );
            $hide_url = wp_nonce_url(add_query_arg('sfm-hide-notice', $sale['key']), $sale['key'], 'sfm_notice_nonce');
            ?>
            <div class="sfm-sale sfm-sale-<?php echo esc_attr($sale['id']); ?>" data-sale="<?php echo esc_attr($sale['key']); ?>">
                <div class="sfm-sale-card" id="sfm-sale-card" role="dialog" aria-labelledby="sfm-sale-title" hidden>
                    <button type="button" class="sfm-sale-close" aria-label="<?php esc_attr_e('Close', 'simple-floating-menu'); ?>"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>

                    <div class="sfm-sale-head">
                        <span class="sfm-sale-eyebrow"><?php echo esc_html($sale['label']); ?></span>
                        <?php if ($sale['discount']) { ?>
                            <span class="sfm-sale-off"><?php echo esc_html($sale['discount']); ?></span>
                        <?php } ?>
                        <h3 id="sfm-sale-title"><?php echo esc_html($sale['title']); ?></h3>
                        <p><?php esc_html_e('Everything in Simple Floating Menu, plus far more menus and motion. Special price for a limited time.', 'simple-floating-menu'); ?></p>
                    </div>

                    <ul class="sfm-sale-perks">
                        <?php foreach ($perks as $i => $perk) { ?>
                            <li style="--sfm-i:<?php echo (int) $i; ?>"><span class="dashicons <?php echo esc_attr($perk[0]); ?>" aria-hidden="true"></span><?php echo esc_html($perk[1]); ?></li>
                        <?php } ?>
                    </ul>

                    <a class="sfm-sale-cta" href="<?php echo esc_url(self::PRO_URL); ?>" target="_blank" rel="noopener"><?php echo esc_html($sale['button']); ?><span class="dashicons dashicons-arrow-right-alt" aria-hidden="true"></span></a>

                    <a class="sfm-sale-hide" href="<?php echo esc_url($hide_url); ?>"><?php esc_html_e('Hide until the next sale', 'simple-floating-menu'); ?></a>
                </div>

                <button type="button" class="sfm-sale-toggle" aria-expanded="false" aria-controls="sfm-sale-card">
                    <span class="sfm-sale-icon"><span class="dashicons <?php echo esc_attr($sale['icon']); ?>" aria-hidden="true"></span></span>
                    <span class="sfm-sale-label"><?php echo esc_html($sale['label']); ?></span>
                    <?php if ($sale['discount']) { ?>
                        <span class="sfm-sale-pill-off"><?php echo esc_html($sale['discount']); ?></span>
                    <?php } ?>
                </button>
            </div>
            <?php
        }

    }

    new SFM_Sale();
}
