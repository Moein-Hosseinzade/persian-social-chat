<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class WPSCB_Admin {
    private $core;

    public function __construct( $core ) {
        $this->core = $core;
        add_action( 'admin_menu', array( $this, 'wpscb_register_admin_menu' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'wpscb_enqueue_admin_assets' ) );
    }

    public function wpscb_register_admin_menu() {
        $cap = 'manage_options';
        add_menu_page(
            'دکمه‌های تماس و چت',
            'دکمه‌های تماس و چت',
            $cap,
            'wpscb_panel',
            array( $this, 'wpscb_render_panel_page' ),
            'dashicons-format-chat',
            56
        );
        add_submenu_page( 'wpscb_panel', 'راه‌های ارتباطی', 'راه‌های ارتباطی', $cap, 'wpscb_panel', array( $this, 'wpscb_render_panel_page' ) );
        add_submenu_page( 'wpscb_panel', 'تنظیمات ویجت و ظاهر', 'تنظیمات ویجت و ظاهر', $cap, 'wpscb_settings', array( $this, 'wpscb_render_settings_page' ) );
        add_submenu_page( 'wpscb_panel', 'آمار و گزارش کلیک‌ها', 'آمار کلیک‌ها', $cap, 'wpscb_stats', array( $this, 'wpscb_render_stats_page' ) );
    }

    public function wpscb_enqueue_admin_assets( $hook ) {
        if ( strpos( $hook, 'wpscb' ) === false ) {
            return;
        }

        wp_enqueue_media();

        $admin_css_file = WPSCB_PLUGIN_DIR . 'assets/css/admin.css';
        $admin_js_file  = WPSCB_PLUGIN_DIR . 'assets/js/admin.js';
        $admin_css_version = WPSCB_VERSION . ( file_exists( $admin_css_file ) ? '.' . filemtime( $admin_css_file ) : '' );
        $admin_js_version  = WPSCB_VERSION . ( file_exists( $admin_js_file ) ? '.' . filemtime( $admin_js_file ) : '' );
        wp_enqueue_style( 'wpscb-admin', WPSCB_PLUGIN_URL . 'assets/css/admin.css', array(), $admin_css_version );
        wp_enqueue_script( 'wpscb-admin', WPSCB_PLUGIN_URL . 'assets/js/admin.js', array( 'jquery' ), $admin_js_version, true );

        $contacts = $this->core->wpscb_get_contacts();
        foreach ( $contacts as &$c ) {
            if ( ! empty( $c['photo'] ) ) {
                $src = wp_get_attachment_image_src( absint( $c['photo'] ), 'thumbnail' );
                if ( $src ) { $c['photo_url'] = $src[0]; }
            }
        }
        unset( $c );

        wp_localize_script( 'wpscb-admin', 'WPSCB', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'wpscb_nonce' ),
            'pluginUrl' => WPSCB_PLUGIN_URL,
            'timezone' => array(
                'offset' => get_option( 'gmt_offset', 3.5 ),
                'string' => wp_timezone_string(),
            ),
            'i18n'    => array(
                'addContact'          => 'افزودن راه ارتباطی',
                'editContact'         => 'ویرایش راه ارتباطی',
                'contactModalHelp'    => 'یک پیام‌رسان یا روش تماس را انتخاب کرده و اطلاعات آن را تکمیل نمایید.',
                'requiredFieldsHelp'  => 'فیلدهای ستاره‌دار (*) الزامی می‌باشند.',
                'required'            => 'الزامی',
                'close'               => 'بستن',
                'network'             => 'نوع پیام‌رسان / راه ارتباطی',
                'username'            => 'نام کاربری / شناسه (ID)',
                'phone'               => 'شماره تماس یا موبایل',
                'save'                => 'ذخیره',
                'update'              => 'بروزرسانی',
                'cancel'              => 'انصراف',
                'delete'              => 'حذف',
                'name'                => 'نام یا عنوان پشتیبان',
                'photo'               => 'تصویر آواتار (اختیاری)',
                'chooseUpload'        => 'انتخاب / بارگذاری تصویر',
                'remove'              => 'حذف تصویر',
                'noImageSelected'     => 'تصویری انتخاب نشده است',
                'noImage'             => 'بدون تصویر',
                'selectNetwork'       => 'انتخاب پیام‌رسان...',
                'searchPlaceholder'   => 'جستجو در پیام‌رسان‌ها...',
                'searchNetworks'      => 'جستجوی پیام‌رسان‌ها',
                'noResults'           => 'موردی یافت نشد',
                'confirmDelete'       => 'آیا از حذف این راه ارتباطی مطمئن هستید؟',
                'invalidValueFormat'  => 'لطفاً %s معتبر وارد نمایید.',
                'formHasErrors'       => 'لطفاً خطاهای مشخص‌شده در فرم را اصلاح کنید.',
                'saving'              => 'در حال ذخیره‌سازی...',
                'errorSaving'         => 'خطا در ذخیره‌سازی اطلاعات',
                'errorDeleting'       => 'خطا در حذف راه ارتباطی',
                'settingsSaved'       => 'تنظیمات با موفقیت ذخیره گردید.',
                'errorSavingSettings' => 'خطا در ذخیره‌سازی تنظیمات',
                'emptyMessage'        => 'هنوز هیچ راه ارتباطی ثبت نشده است. روی دکمه "افزودن راه ارتباطی" کلیک کنید.',
                'contactsHeading'     => 'راه‌های ارتباطی فعال',
                'labelEmail'          => 'آدرس ایمیل',
                'labelID'             => 'شناسه عددی (ID)',
                'labelCode'           => 'کد یا لینک دعوت',
                'labelURL'            => 'آدرس اینترنتی (URL)',
                'labelValue'          => 'شماره / نام کاربری / آدرس',
                'selectNetworkValueHint' => 'ابتدا پیام‌رسان مورد نظر را انتخاب کنید.',
                'phoneHint'           => 'شماره تماس را وارد کنید (مثال: 09121234567 یا 02188888888 یا با پیشوند کشور +98).',
                'whatsAppHint'        => 'شماره واتساپ را وارد کنید (مثال: 09121234567 یا +989121234567).',
                'usernameHint'        => 'شناسه، نام کاربری یا لینک را وارد کنید (مثال: winner_admin).',
                'emailHint'           => 'یک نشانی ایمیل معتبر وارد کنید.',
                'idHint'              => 'شناسه عددی را وارد نمایید.',
                'codeHint'            => 'کد یا لینک مستقیم را وارد نمایید.',
                'urlHint'             => 'آدرس کامل همراه با http:// یا https:// وارد کنید.',
                'mediaUnavailable'    => 'کتابخانه پرونده‌های چندرسانه‌ای در دسترس نیست.',
                'message'             => 'پیام پیش‌فرض هنگام کلیک کاربر (اختیاری)',
                'defaultMessage'      => 'سلام، وقت بخیر! راهنمایی می‌خواستم.',
                'savedContact'        => 'راه ارتباطی جدید با موفقیت اضافه شد.',
                'updatedContact'      => 'اطلاعات با موفقیت بروزرسانی شد.',
                'fieldRequired'       => 'تکمیل این فیلد الزامی است.',
                'nameRequired'        => 'لطفاً نام یا عنوان پشتیبان را بنویسید.',
                'selectNetworkFirst'  => 'لطفاً ابتدا یک پیام‌رسان را انتخاب نمایید.',
                'valueRequired'       => 'لطفاً شماره تماس یا آیدی را وارد کنید.',
                'deleteContactTitle'  => 'حذف راه ارتباطی',
                'deleteContactMessage'=> 'آیا از حذف این راه ارتباطی مطمئن هستید؟ این عملیات غیرقابل بازگشت است.',
                'deleteBtn'           => 'حذف قطعی',
                'deletedContact'      => 'راه ارتباطی با موفقیت حذف گردید.',
                'availability'        => 'ساعات کاری و زمان‌بندی پاسخگویی',
                'availabilityHelp'    => 'اختیاری است. به‌صورت پیش‌فرض پشتیبان در تمام طول شبانه‌روز در دسترس نمایش داده می‌شود.',
                'invalidTimeRange'    => 'ساعت شروع و پایان نمی‌تواند یکسان باشد.',
                'overlappingTimeRanges'=> 'بازه زمانی ساعات نباید با یکدیگر تداخل داشته باشند.',
                'availableDays'       => 'روزهای فعال',
                'availableHours'      => 'ساعات پاسخگویی',
                'addTimeRange'        => 'افزودن بازه زمانی',
                'from'                => 'از ساعت',
                'to'                  => 'تا ساعت',
                'clearDay'            => 'پاکسازی این روز',
                'removeTimeRange'     => 'حذف بازه',
                'copyToAll'           => 'اعمال به تمام روزهای هفته',
                'day_sat'             => 'شنبه',
                'day_sun'             => 'یک‌شنبه',
                'day_mon'             => 'دوشنبه',
                'day_tue'             => 'سه‌شنبه',
                'day_wed'             => 'چهارشنبه',
                'day_thu'             => 'پنج‌شنبه',
                'day_fri'             => 'جمعه',
                'chooseIcon'          => 'انتخاب آیکون دکمه شناور',
                'customSvgHelp'       => 'کد SVG اختصاصی خود را در این بخش قرار دهید:',
                'useThisIcon'         => 'استفاده از این آیکون',
                'resetDefault'        => 'بازگشت به آیکون پیش‌فرض',
                'hideCopyrightTitle'  => '',
                'hideCopyrightMessage'=> '',
                'hideCopyrightRate'   => '',
                'hideCopyrightContinue'=> '',
                'hideCopyrightReviewUrl'=> '',
                'poweredBy'           => '',
            ),
            'networks' => $this->core->wpscb_get_supported_networks(),
            'contacts' => $contacts,
            'settings' => $this->core->wpscb_get_settings(),
            'advanced' => $this->wpscb_enrich_advanced_settings(),
        ) );
    }

    private function wpscb_enrich_advanced_settings() {
        $advanced = $this->core->wpscb_get_advanced_settings();
        if ( ! empty( $advanced['button_image'] ) ) {
            $img_src = wp_get_attachment_image_src( absint( $advanced['button_image'] ), 'thumbnail' );
            if ( $img_src ) {
                $advanced['button_image_url'] = $img_src[0];
            }
        }
        return $advanced;
    }

    public function wpscb_render_panel_page() {
        if ( ! current_user_can( 'manage_options' ) ) { return; }
        echo '<div class="wrap wpscb-wrap rtl"><h1>مدیریت راه‌های ارتباطی و پشتیبانی</h1>';
        echo '<p>در این بخش می‌توانید راه‌های ارتباطی دلخواه خود (تماس، پیامک، واتساپ، ایتا، بله، تلگرام و...) را اضافه و مدیریت کنید.</p>';
        echo '<div id="wpscb-app" class="wpscb-panel"></div>';
        echo '</div>';
    }

    private function wpscb_get_display_scope_choices( $adv ) {
        return array(
            'all' => array(
                'label' => 'تمام صفحات سایت (پیش‌فرض)',
            ),
            'pages' => array(
                'label'        => 'برگه‌های خاص',
                'picker_label' => 'انتخاب برگه‌ها',
                'field'        => 'display_page_ids',
                'selected'     => array_map( 'absint', $adv['display_page_ids'] ),
                'items'        => $this->wpscb_pages_as_picker_items(),
                'search'       => 'جستجوی برگه...',
                'empty'        => 'هیچ برگه‌ای یافت نشد.',
                'hint'         => 'حداقل یک برگه را علامت بزنید تا دکمه فقط در آن برگه‌ها ظاهر شود.',
            ),
            'categories' => array(
                'label'        => 'دسته‌بندی‌های خاص',
                'picker_label' => 'انتخاب دسته‌بندی‌ها',
                'field'        => 'display_category_ids',
                'selected'     => array_map( 'absint', $adv['display_category_ids'] ),
                'items'        => $this->wpscb_categories_as_picker_items(),
                'search'       => 'جستجوی دسته‌بندی...',
                'empty'        => 'هیچ دسته‌بندی‌ای یافت نشد.',
                'hint'         => 'حداقل یک دسته‌بندی را انتخاب کنید.',
            ),
        );
    }

    private function wpscb_pages_as_picker_items() {
        $items = array();
        foreach ( get_pages( array( 'sort_column' => 'post_title', 'sort_order' => 'ASC' ) ) as $page ) {
            $items[] = array(
                'id'    => (int) $page->ID,
                'label' => $page->post_title ? $page->post_title : '(بدون عنوان)',
                'count' => null,
            );
        }
        return $items;
    }

    private function wpscb_categories_as_picker_items() {
        $items = array();
        // دسته‌های نوشته‌ها
        foreach ( get_categories( array( 'hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC' ) ) as $cat ) {
            $items[] = array(
                'id'    => (int) $cat->term_id,
                'label' => 'نوشته: ' . $cat->name,
                'count' => (int) $cat->count,
            );
        }
        // دسته‌های محصولات ووکامرس (BUG-4)
        if ( taxonomy_exists( 'product_cat' ) ) {
            $product_cats = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
            if ( ! is_wp_error( $product_cats ) && ! empty( $product_cats ) ) {
                foreach ( $product_cats as $pcat ) {
                    $items[] = array(
                        'id'    => (int) $pcat->term_id,
                        'label' => 'محصول: ' . $pcat->name,
                        'count' => (int) $pcat->count,
                    );
                }
            }
        }
        return $items;
    }

    private function wpscb_render_scope_picker( $scope_key, $def ) {
        if ( ! isset( $def['field'] ) ) {
            return;
        }
        ?>
        <div class="wpscb-setting-row wpscb-display-scope-conditional wpscb-picker-row" data-show-if-scope="<?php echo esc_attr( $scope_key ); ?>">
            <label><?php echo esc_html( $def['picker_label'] ); ?></label>
            <?php if ( empty( $def['items'] ) ) : ?>
                <p class="wpscb-picker-empty"><?php echo esc_html( $def['empty'] ); ?></p>
            <?php else : ?>
                <input type="search" class="wpscb-picker-search" data-target="<?php echo esc_attr( $def['field'] ); ?>" placeholder="<?php echo esc_attr( $def['search'] ); ?>">
                <div class="wpscb-picker-list" data-picker="<?php echo esc_attr( $def['field'] ); ?>">
                    <?php foreach ( $def['items'] as $item ) : ?>
                        <label class="wpscb-picker-item">
                            <input type="checkbox" name="<?php echo esc_attr( $def['field'] ); ?>[]" value="<?php echo esc_attr( $item['id'] ); ?>" <?php checked( in_array( (int) $item['id'], $def['selected'], true ) ); ?>>
                            <span><?php echo esc_html( $item['label'] ); ?><?php if ( null !== $item['count'] ) : ?><span class="wpscb-picker-count"><?php echo esc_html( $item['count'] ); ?></span><?php endif; ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <p class="wpscb-picker-hint"><?php echo esc_html( $def['hint'] ); ?></p>
            <?php endif; ?>
        </div>
        <?php
    }

    public function wpscb_render_settings_page() {
        if ( ! current_user_can( 'manage_options' ) ) { return; }
        $settings = $this->core->wpscb_get_settings();
        $adv = $this->core->wpscb_get_advanced_settings();
        $scope_choices = $this->wpscb_get_display_scope_choices( $adv );
        ?>
        <div class="wrap wpscb-wrap wpscb-settings-page rtl">
            <h1>تنظیمات ویجت و ظاهر دکمه شناور</h1>
            <p class="wpscb-page-subtitle">شخصی‌سازی نحوه نمایش، رنگ‌بندی، موقعیت و رفتار دکمه در وب‌سایت شما.</p>
            <div class="wpscb-settings-layout">
                <div class="wpscb-settings-controls">
                    <div class="wpscb-tabs" role="tablist">
                        <button type="button" class="wpscb-tab" data-tab="general" role="tab" aria-selected="false" id="wpscb-tab-general" aria-controls="wpscb-panel-general">تنظیمات اصلی</button>
                        <button type="button" class="wpscb-tab" data-tab="appearance" role="tab" aria-selected="false" id="wpscb-tab-appearance" aria-controls="wpscb-panel-appearance">طراحی و ظاهر</button>
                        <button type="button" class="wpscb-tab" data-tab="advanced" role="tab" aria-selected="false" id="wpscb-tab-advanced" aria-controls="wpscb-panel-advanced">پیشرفته</button>
                    </div>

                    <div class="wpscb-tab-panel" data-tab-panel="general" id="wpscb-panel-general" role="tabpanel" aria-labelledby="wpscb-tab-general">
                    <!-- Basic Settings -->
                    <div class="wpscb-settings-section">
                        <h2>تنظیمات عمومی</h2>
                        <div class="wpscb-setting-row">
                            <label class="wpscb-switch">
                                <input type="checkbox" name="enabled" value="1" <?php checked( 1, (int) $settings['enabled'] ); ?>>
                                <span class="wpscb-switch-slider"></span>
                                <span class="wpscb-switch-label">فعال بودن ویجت در سایت</span>
                            </label>
                        </div>
                        <div class="wpscb-setting-row">
                            <label>موقعیت دکمه شناور</label>
                            <select name="position" class="wpscb-select">
                                <option value="right" <?php selected( 'right', $settings['position'] ); ?>>گوشه راست پایین (پیشنهادی برای فارسی)</option>
                                <option value="left" <?php selected( 'left', $settings['position'] ); ?>>گوشه چپ پایین</option>
                            </select>
                        </div>
                    </div>

                    <!-- Display Rules -->
                    <div class="wpscb-settings-section">
                        <h2>قوانین نمایش در صفحات</h2>
                        <div class="wpscb-setting-row">
                            <label>نمایش دکمه در</label>
                            <select name="display_scope" class="wpscb-select">
                                <?php foreach ( $scope_choices as $wpscb_scope_key => $wpscb_scope_def ) : ?>
                                    <option value="<?php echo esc_attr( $wpscb_scope_key ); ?>" <?php selected( $wpscb_scope_key, $adv['display_scope'] ); ?>><?php echo esc_html( $wpscb_scope_def['label'] ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <p class="wpscb-setting-description">مشخص کنید دکمه در کدام صفحات سایت برای کاربران به نمایش درآید.</p>
                        <?php
                        foreach ( $scope_choices as $wpscb_scope_key => $wpscb_scope_def ) {
                            $this->wpscb_render_scope_picker( $wpscb_scope_key, $wpscb_scope_def );
                        }
                        ?>
                    </div>
                    </div>

                    <div class="wpscb-tab-panel" data-tab-panel="appearance" id="wpscb-panel-appearance" role="tabpanel" aria-labelledby="wpscb-tab-appearance">
                    <!-- Display Mode -->
                    <div class="wpscb-settings-section">
                        <h2>حالت باز شدن دکمه‌ها</h2>
                        <div class="wpscb-setting-row">
                            <label>نحوه نمایش مخاطبین</label>
                            <div class="wpscb-radio-group">
                                <label><input type="radio" name="display_mode" value="popup" <?php checked( 'popup', $adv['display_mode'] ); ?>> پنجره پاپ‌آپ (کارت تماس با نام و ساعت کاری)</label>
                                <label><input type="radio" name="display_mode" value="direct" <?php checked( 'direct', $adv['display_mode'] ); ?>> آیکون‌های شناور سریع (Speed Dial)</label>
                            </div>
                            <p class="wpscb-setting-description">
                                حالت پاپ‌آپ یک پنجره شیک باز می‌کند؛ حالت آیکون‌های سریع، آیکون شبکه‌ها را به‌صورت عمودی بالای دکمه باز می‌کند.
                            </p>
                        </div>
                    </div>

                    <!-- Button Appearance -->
                    <div class="wpscb-settings-section">
                        <h2>ظاهر دکمه اصلی شناور</h2>
                        <div class="wpscb-setting-row">
                            <label>محتوای داخل دکمه</label>
                            <div class="wpscb-radio-group">
                                <label><input type="radio" name="button_mode" value="icon" <?php checked( 'icon', $adv['button_mode'] ); ?>> آیکون</label>
                                <label><input type="radio" name="button_mode" value="text" <?php checked( 'text', $adv['button_mode'] ); ?>> متن</label>
                                <label><input type="radio" name="button_mode" value="image" <?php checked( 'image', $adv['button_mode'] ); ?>> تصویر دلخواه</label>
                            </div>
                        </div>
                        <div class="wpscb-setting-row wpscb-conditional" data-show-if="button_mode=icon">
                            <label>انتخاب یا تغییر آیکون</label>
                            <div class="wpscb-icon-picker-row">
                                <div class="wpscb-icon-preview" id="wpscb-icon-preview">
                                    <?php if ( ! empty( $adv['button_icon_svg'] ) ) : ?>
                                        <?php echo wp_kses( $adv['button_icon_svg'], $this->core->wpscb_allowed_svg() ); ?>
                                    <?php else : ?>
                                        <svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor"><path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z"/></svg>
                                    <?php endif; ?>
                                </div>
                                <button type="button" class="button" id="wpscb-open-icon-picker">تغییر آیکون</button>
                                <?php if ( ! empty( $adv['button_icon_svg'] ) ) : ?>
                                    <button type="button" class="button button-link-delete" id="wpscb-reset-icon">بازنشانی</button>
                                <?php endif; ?>
                            </div>
                            <input type="hidden" name="button_icon_svg" id="wpscb-button-icon-svg" value="<?php echo esc_attr( $adv['button_icon_svg'] ); ?>">
                        </div>
                        <div class="wpscb-setting-row wpscb-conditional" data-show-if="button_mode=text">
                            <label>متن روی دکمه</label>
                            <input type="text" name="button_text" value="<?php echo esc_attr( $adv['button_text'] ); ?>" class="wpscb-input">
                        </div>
                        <div class="wpscb-setting-row wpscb-conditional" data-show-if="button_mode=image">
                            <label>تصویر دکمه</label>
                            <button type="button" class="button wpscb-upload-btn" data-target="button_image">انتخاب تصویر از رسانه</button>
                            <input type="hidden" name="button_image" value="<?php echo esc_attr( $adv['button_image'] ); ?>">
                            <div class="wpscb-image-preview" data-for="button_image">
                                <?php if ( $adv['button_image'] ) : $src = wp_get_attachment_image_src( $adv['button_image'], 'thumbnail' ); if ( $src ) : ?>
                                <img src="<?php echo esc_url( $src[0] ); ?>" alt="">
                                <?php endif; endif; ?>
                            </div>
                        </div>

                        <p class="wpscb-group-label">ابعاد و انحنا</p>
                        <div class="wpscb-setting-row">
                            <label>اندازه دکمه (پیکسل)</label>
                            <input type="range" name="button_size" min="40" max="80" value="<?php echo esc_attr( $adv['button_size'] ); ?>" class="wpscb-range">
                            <span class="wpscb-range-value"><?php echo esc_html( $adv['button_size'] ); ?></span>
                        </div>
                        <div class="wpscb-setting-row">
                            <label>اندازه آیکون یا متن (پیکسل)</label>
                            <input type="range" name="button_icon_size" min="16" max="48" value="<?php echo esc_attr( $adv['button_icon_size'] ); ?>" class="wpscb-range">
                            <span class="wpscb-range-value"><?php echo esc_html( $adv['button_icon_size'] ); ?></span>
                        </div>
                        <div class="wpscb-setting-row">
                            <label>گردی گوشه‌ها (Border Radius)</label>
                            <input type="range" name="button_border_radius" min="0" max="50" value="<?php echo esc_attr( $adv['button_border_radius'] ); ?>" class="wpscb-range">
                            <span class="wpscb-range-value"><?php echo esc_html( $adv['button_border_radius'] ); ?></span>
                        </div>

                        <p class="wpscb-group-label">رنگ‌بندی دکمه</p>
                        <div class="wpscb-setting-row wpscb-color-row">
                            <label>رنگ پس‌زمینه دکمه</label>
                            <input type="color" name="button_color" value="<?php echo esc_attr( $adv['button_color'] ); ?>" class="wpscb-color">
                        </div>
                        <div class="wpscb-setting-row wpscb-color-row">
                            <label>رنگ آیکون و متن دکمه</label>
                            <input type="color" name="button_text_color" value="<?php echo esc_attr( $adv['button_text_color'] ); ?>" class="wpscb-color">
                        </div>
                    </div>

                    <!-- Popup Appearance -->
                    <div class="wpscb-settings-section wpscb-display-conditional" data-show-if-display="popup">
                        <h2>ظاهر پنجره پاپ‌آپ</h2>
                        <div class="wpscb-setting-row">
                            <label>عرض پنجره (پیکسل)</label>
                            <input type="range" name="popup_width" min="280" max="480" value="<?php echo esc_attr( $adv['popup_width'] ); ?>" class="wpscb-range">
                            <span class="wpscb-range-value"><?php echo esc_html( $adv['popup_width'] ); ?></span>
                        </div>
                        <div class="wpscb-setting-row">
                            <label>عنوان بالای پنجره</label>
                            <input type="text" name="popup_title" value="<?php echo esc_attr( $adv['popup_title'] ); ?>" class="wpscb-input" placeholder="راه‌های ارتباط با ما">
                        </div>

                        <p class="wpscb-group-label">رنگ‌بندی پنجره پاپ‌آپ</p>
                        <div class="wpscb-color-grid">
                            <label class="wpscb-color-chip">
                                <input type="color" name="popup_bg_color" value="<?php echo esc_attr( $adv['popup_bg_color'] ); ?>" class="wpscb-color">
                                <span>پس‌زمینه</span>
                            </label>
                            <label class="wpscb-color-chip">
                                <input type="color" name="popup_header_color" value="<?php echo esc_attr( $adv['popup_header_color'] ); ?>" class="wpscb-color">
                                <span>شروع گرادیان هدر</span>
                            </label>
                            <label class="wpscb-color-chip">
                                <input type="color" name="popup_header_color_end" value="<?php echo esc_attr( $adv['popup_header_color_end'] ); ?>" class="wpscb-color">
                                <span>پایان گرادیان هدر</span>
                            </label>
                            <label class="wpscb-color-chip">
                                <input type="color" name="popup_text_color" value="<?php echo esc_attr( $adv['popup_text_color'] ); ?>" class="wpscb-color">
                                <span>رنگ متن اصلی</span>
                            </label>
                            <label class="wpscb-color-chip">
                                <input type="color" name="popup_label_color" value="<?php echo esc_attr( $adv['popup_label_color'] ); ?>" class="wpscb-color">
                                <span>رنگ برچسب فرعی</span>
                            </label>
                            <label class="wpscb-color-chip">
                                <input type="color" name="contact_bg_color" value="<?php echo esc_attr( $adv['contact_bg_color'] ); ?>" class="wpscb-color">
                                <span>پس‌زمینه کارت</span>
                            </label>
                            <label class="wpscb-color-chip">
                                <input type="color" name="contact_hover_color" value="<?php echo esc_attr( $adv['contact_hover_color'] ); ?>" class="wpscb-color">
                                <span>هاور کارت</span>
                            </label>
                        </div>
                    </div>
                    </div>

                    <div class="wpscb-tab-panel" data-tab-panel="advanced" id="wpscb-panel-advanced" role="tabpanel" aria-labelledby="wpscb-tab-advanced">
                    <!-- Advanced Options -->
                    <div class="wpscb-settings-section">
                        <h2>گزینه‌های پیشرفته</h2>
                        <div class="wpscb-setting-row">
                            <label class="wpscb-switch">
                                <input type="checkbox" name="auto_dark_mode" value="1" <?php checked( 1, (int) $adv['auto_dark_mode'] ); ?>>
                                <span class="wpscb-switch-slider"></span>
                                <span class="wpscb-switch-label">حالت شب خودکار (Dark Mode)</span>
                            </label>
                            <p class="wpscb-setting-description">
                                بر اساس ساعت تنظیم‌شده در وردپرس، از ساعت ۸ شب تا ۷ صبح تم تیره فعال می‌شود.
                            </p>
                        </div>
                        <div class="wpscb-setting-row">
                            <label class="wpscb-switch">
                                <input type="checkbox" name="hide_mobile" value="1" <?php checked( 1, (int) $adv['hide_mobile'] ); ?>>
                                <span class="wpscb-switch-slider"></span>
                                <span class="wpscb-switch-label">مخفی‌سازی در موبایل</span>
                            </label>
                            <p class="wpscb-setting-description">
                                دکمه در دستگاه‌های تلفن همراه و صفحات کوچک نمایش داده نمی‌شود.
                            </p>
                        </div>
                        <div class="wpscb-setting-row">
                            <label class="wpscb-switch">
                                <input type="checkbox" name="responsive_scale" value="1" <?php checked( 1, (int) $adv['responsive_scale'] ); ?>>
                                <span class="wpscb-switch-slider"></span>
                                <span class="wpscb-switch-label">تطبیق خودکار با سایز صفحه (Responsive)</span>
                            </label>
                            <p class="wpscb-setting-description">
                                ابعاد دکمه و پنجره را متناسب با اندازه صفحه کوچک‌تر تنظیم می‌کند.
                            </p>
                        </div>
                    </div>
                    </div>

                    <div style="margin-top:20px; display:flex; align-items:center; gap:16px;">
                        <button type="button" class="button button-primary button-large" id="wpscb-save-settings-btn" style="min-height:40px; padding:0 24px; font-size:14px; font-weight:600;">
                            ذخیره تنظیمات
                        </button>
                        <div class="wpscb-settings-save-indicator" style="display:none;">
                            <span class="dashicons dashicons-yes-alt"></span> تنظیمات با موفقیت ذخیره شد
                        </div>
                    </div>
                </div>

                <!-- Live Preview -->
                <div class="wpscb-settings-preview">
                    <div class="wpscb-preview-header">
                        <h3>پیش‌نمایش زنده</h3>
                    </div>
                    <div class="wpscb-preview-container">
                        <div id="wpscb-live-preview"></div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    public function wpscb_render_stats_page() {
        if ( ! current_user_can( 'manage_options' ) ) { return; }

        $this->core->wpscb_maybe_install_tables();

        global $wpdb;
        $table = $this->core->wpscb_clicks_table();
        $networks = $this->core->wpscb_get_supported_networks();

        $range = isset( $_GET['range'] ) ? sanitize_key( wp_unslash( $_GET['range'] ) ) : '30d';
        if ( ! in_array( $range, array( 'today', '7d', '30d', 'all' ), true ) ) {
            $range = '30d';
        }

        $now_ts = current_time( 'timestamp' );
        $today_start = wp_date( 'Y-m-d 00:00:00', $now_ts );
        $where_sql = '1=1';
        $where_args = array();

        if ( 'today' === $range ) {
            $where_sql = 'created_at >= %s';
            $where_args[] = $today_start;
        } elseif ( '7d' === $range ) {
            $where_sql = 'created_at >= %s';
            $where_args[] = wp_date( 'Y-m-d 00:00:00', $now_ts - 6 * DAY_IN_SECONDS );
        } elseif ( '30d' === $range ) {
            $where_sql = 'created_at >= %s';
            $where_args[] = wp_date( 'Y-m-d 00:00:00', $now_ts - 29 * DAY_IN_SECONDS );
        }

        $prepare_query = function( $sql ) use ( $wpdb, $where_args ) {
            return ! empty( $where_args ) ? $wpdb->prepare( $sql, $where_args ) : $sql;
        };

        $total_clicks = (int) $wpdb->get_var( $prepare_query( "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}" ) );
        $today_clicks = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE created_at >= %s", $today_start ) );

        $by_network = $wpdb->get_results( $prepare_query( "SELECT network, COUNT(*) AS cnt FROM {$table} WHERE {$where_sql} GROUP BY network ORDER BY cnt DESC" ) );
        $by_contact = $wpdb->get_results( $prepare_query( "SELECT contact_name, network, COUNT(*) AS cnt FROM {$table} WHERE {$where_sql} GROUP BY contact_name, network ORDER BY cnt DESC LIMIT 15" ) );
        $by_device  = $wpdb->get_results( $prepare_query( "SELECT device, COUNT(*) AS cnt FROM {$table} WHERE {$where_sql} GROUP BY device" ), OBJECT_K );
        $top_pages  = $wpdb->get_results( $prepare_query( "SELECT page_url, COUNT(*) AS cnt FROM {$table} WHERE {$where_sql} GROUP BY page_url ORDER BY cnt DESC LIMIT 10" ) );
        $recent     = $wpdb->get_results( $prepare_query( "SELECT network, contact_name, page_url, device, created_at FROM {$table} WHERE {$where_sql} ORDER BY id DESC LIMIT 20" ) );

        $mobile_cnt  = isset( $by_device['mobile'] ) ? (int) $by_device['mobile']->cnt : 0;
        $desktop_cnt = isset( $by_device['desktop'] ) ? (int) $by_device['desktop']->cnt : 0;
        $top_network_label = '—';
        if ( ! empty( $by_network ) ) {
            $top_key = $by_network[0]->network;
            $top_network_label = isset( $networks[ $top_key ]['label'] ) ? $networks[ $top_key ]['label'] : $top_key;
        }

        $range_labels = array(
            'today' => 'امروز',
            '7d'    => '۷ روز اخیر',
            '30d'   => '۳۰ روز اخیر',
            'all'   => 'کل زمان',
        );
        ?>
        <div class="wrap wpscb-wrap wpscb-stats-wrap rtl">
            <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:16px;">
                <div>
                    <h1 style="margin-bottom:4px;">آمار و گزارش کلیک‌های ویجت چت</h1>
                    <p class="wpscb-page-subtitle" style="margin:0;">مشاهده تعداد کلیک‌های کاربران روی هر پیام‌رسان، پشتیبان و صفحه.</p>
                </div>
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <?php foreach ( $range_labels as $r_key => $r_label ) : ?>
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=wpscb_stats&range=' . $r_key ) ); ?>"
                           class="button <?php echo $range === $r_key ? 'button-primary' : ''; ?>">
                            <?php echo esc_html( $r_label ); ?>
                        </a>
                    <?php endforeach; ?>
                    <button type="button" class="button button-link-delete" id="wpscb-reset-stats-btn" style="margin-right:8px;">پاک کردن آمار</button>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px;margin-bottom:20px;">
                <div class="wpscb-settings-section" style="margin:0;padding:18px;">
                    <div style="color:#64748b;font-size:13px;">کل کلیک‌ها (<?php echo esc_html( $range_labels[ $range ] ); ?>)</div>
                    <div style="font-size:28px;font-weight:700;color:#0f172a;margin-top:6px;"><?php echo esc_html( number_format_i18n( $total_clicks ) ); ?></div>
                </div>
                <div class="wpscb-settings-section" style="margin:0;padding:18px;">
                    <div style="color:#64748b;font-size:13px;">کلیک‌های امروز</div>
                    <div style="font-size:28px;font-weight:700;color:#0284c7;margin-top:6px;"><?php echo esc_html( number_format_i18n( $today_clicks ) ); ?></div>
                </div>
                <div class="wpscb-settings-section" style="margin:0;padding:18px;">
                    <div style="color:#64748b;font-size:13px;">محبوب‌ترین پیام‌رسان</div>
                    <div style="font-size:18px;font-weight:700;color:#0f172a;margin-top:10px;"><?php echo esc_html( $top_network_label ); ?></div>
                </div>
                <div class="wpscb-settings-section" style="margin:0;padding:18px;">
                    <div style="color:#64748b;font-size:13px;">دستگاه کاربران</div>
                    <div style="font-size:15px;font-weight:600;color:#0f172a;margin-top:10px;">
                        موبایل: <?php echo esc_html( number_format_i18n( $mobile_cnt ) ); ?> | دسکتاپ: <?php echo esc_html( number_format_i18n( $desktop_cnt ) ); ?>
                    </div>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:16px;margin-bottom:20px;">
                <div class="wpscb-settings-section" style="margin:0;">
                    <h2>کلیک به تفکیک پیام‌رسان</h2>
                    <?php if ( empty( $by_network ) ) : ?>
                        <p style="color:#64748b;">هنوز کلیکی در این بازه ثبت نشده است.</p>
                    <?php else : ?>
                        <table class="widefat striped" style="border:0;">
                            <thead><tr><th>پیام‌رسان</th><th style="width:90px;">تعداد</th><th style="width:120px;">سهم</th></tr></thead>
                            <tbody>
                                <?php foreach ( $by_network as $row ) :
                                    $net_label = isset( $networks[ $row->network ]['label'] ) ? $networks[ $row->network ]['label'] : $row->network;
                                    $pct = $total_clicks > 0 ? round( ( (int) $row->cnt / $total_clicks ) * 100 ) : 0;
                                ?>
                                <tr>
                                    <td><strong><?php echo esc_html( $net_label ); ?></strong></td>
                                    <td><?php echo esc_html( number_format_i18n( (int) $row->cnt ) ); ?></td>
                                    <td>
                                        <div style="display:flex;align-items:center;gap:6px;">
                                            <div style="flex:1;height:8px;background:#e2e8f0;border-radius:4px;overflow:hidden;">
                                                <div style="width:<?php echo esc_attr( $pct ); ?>%;height:100%;background:#0284c7;"></div>
                                            </div>
                                            <span style="font-size:12px;color:#475569;min-width:34px;"><?php echo esc_html( $pct ); ?>%</span>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>

                <div class="wpscb-settings-section" style="margin:0;">
                    <h2>کلیک به تفکیک پشتیبان</h2>
                    <?php if ( empty( $by_contact ) ) : ?>
                        <p style="color:#64748b;">هنوز کلیکی ثبت نشده است.</p>
                    <?php else : ?>
                        <table class="widefat striped" style="border:0;">
                            <thead><tr><th>پشتیبان</th><th>پیام‌رسان</th><th style="width:80px;">کلیک</th></tr></thead>
                            <tbody>
                                <?php foreach ( $by_contact as $row ) :
                                    $net_label = isset( $networks[ $row->network ]['label'] ) ? $networks[ $row->network ]['label'] : $row->network;
                                ?>
                                <tr>
                                    <td><?php echo esc_html( $row->contact_name ? $row->contact_name : '(بدون نام)' ); ?></td>
                                    <td><?php echo esc_html( $net_label ); ?></td>
                                    <td><strong><?php echo esc_html( number_format_i18n( (int) $row->cnt ) ); ?></strong></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:16px;">
                <div class="wpscb-settings-section" style="margin:0;">
                    <h2>صفحات با بیشترین کلیک</h2>
                    <?php if ( empty( $top_pages ) ) : ?>
                        <p style="color:#64748b;">داده‌ای موجود نیست.</p>
                    <?php else : ?>
                        <table class="widefat striped" style="border:0;">
                            <thead><tr><th>آدرس صفحه</th><th style="width:80px;">کلیک</th></tr></thead>
                            <tbody>
                                <?php foreach ( $top_pages as $row ) : ?>
                                <tr>
                                    <td style="direction:ltr;text-align:left;word-break:break-all;"><?php echo esc_html( $row->page_url ); ?></td>
                                    <td><strong><?php echo esc_html( number_format_i18n( (int) $row->cnt ) ); ?></strong></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>

                <div class="wpscb-settings-section" style="margin:0;">
                    <h2>۲۰ کلیک اخیر</h2>
                    <?php if ( empty( $recent ) ) : ?>
                        <p style="color:#64748b;">هنوز کلیکی ثبت نشده است.</p>
                    <?php else : ?>
                        <table class="widefat striped" style="border:0;">
                            <thead><tr><th>پیام‌رسان</th><th>پشتیبان</th><th>دستگاه</th><th>زمان</th></tr></thead>
                            <tbody>
                                <?php foreach ( $recent as $row ) :
                                    $net_label = isset( $networks[ $row->network ]['label'] ) ? $networks[ $row->network ]['label'] : $row->network;
                                ?>
                                <tr>
                                    <td><?php echo esc_html( $net_label ); ?></td>
                                    <td><?php echo esc_html( $row->contact_name ? $row->contact_name : '—' ); ?></td>
                                    <td><?php echo $row->device === 'mobile' ? 'موبایل' : 'دسکتاپ'; ?></td>
                                    <td style="direction:ltr;text-align:left;font-size:12px;color:#475569;"><?php echo esc_html( $row->created_at ); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <script>
        jQuery(function($){
            $('#wpscb-reset-stats-btn').on('click', function(){
                if(!confirm('آیا مطمئن هستید که می‌خواهید تمام آمار کلیک‌ها پاک شود؟')) return;
                $.post(WPSCB.ajaxUrl, { action: 'wpscb_reset_stats', nonce: WPSCB.nonce }, function(resp){
                    if(resp && resp.success){ location.reload(); }
                });
            });
        });
        </script>
        <?php
    }
}
