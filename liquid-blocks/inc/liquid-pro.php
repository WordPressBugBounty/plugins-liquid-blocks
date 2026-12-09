<?php
// ------------------------------------
// LIQUID PRO ライセンス認証（クライアント側・共有ファイル）
// 複数の LIQUID プラグインに同梱できるよう function_exists で多重定義を防ぐ。
// サブスク1契約のキーで全プラグインのプロ機能が有効になる（option は共通）。
// ------------------------------------

if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! defined( 'LIQUID_PRO_API_URL' ) ) {
    define( 'LIQUID_PRO_API_URL', 'https://get.lqd.jp/wp-json/lqd/v1/license/verify' );
}

if ( ! function_exists( 'is_liquid_pro' ) ) {

// ライセンス情報（key / status / expires / last_checked / last_success）
// status: active / expired / invalid（サーバーの応答）、unreachable（サーバー未到達）、''（未検証）
function liquid_pro_license() {
    return (array) get_option( 'liquid_pro_license', array() );
}

// プロ機能が有効か
function is_liquid_pro() {
    $lic = liquid_pro_license();
    return ! empty( $lic['key'] ) && isset( $lic['status'] ) && 'active' === $lic['status'];
}

// ライセンスキーをサーバーで検証し、結果を option に保存して返す
function liquid_pro_verify( $key = null ) {
    $lic = liquid_pro_license();
    if ( null !== $key ) {
        $lic['key'] = sanitize_text_field( $key );
    }
    $lic['last_checked'] = time();

    if ( empty( $lic['key'] ) ) {
        $lic['status'] = '';
        update_option( 'liquid_pro_license', $lic, false );
        return $lic;
    }

    $response = wp_remote_post( LIQUID_PRO_API_URL, array(
        'timeout' => 10,
        'body'    => array(
            'key'  => $lic['key'],
            'site' => home_url(),
        ),
    ) );

    $body = is_wp_error( $response ) ? null : json_decode( wp_remote_retrieve_body( $response ), true );

    if ( is_array( $body ) && ! empty( $body['status'] ) && 200 === wp_remote_retrieve_response_code( $response ) ) {
        // 検証成功（invalid / expired も「成功した検証」として記録する）
        $lic['status']       = sanitize_key( $body['status'] );
        $lic['expires']      = isset( $body['expires'] ) ? sanitize_text_field( $body['expires'] ) : '';
        $lic['last_success'] = time();
    } else {
        // サーバーに到達できない場合は、最終成功から30日間は現状維持（猶予期間）
        // 猶予切れ・初回は unreachable（サーバーが返す expired とは区別する。プロ機能は無効）
        if ( empty( $lic['last_success'] ) || time() - $lic['last_success'] > 30 * DAY_IN_SECONDS ) {
            $lic['status'] = 'unreachable';
        }
    }

    update_option( 'liquid_pro_license', $lic, false );
    return $lic;
}

// 管理画面アクセス時: 最終検証から7日以上経過していたら再検証（cron 不使用）
function liquid_pro_recheck() {
    $lic = liquid_pro_license();
    if ( ! empty( $lic['key'] ) && ( empty( $lic['last_checked'] ) || time() - $lic['last_checked'] > WEEK_IN_SECONDS ) ) {
        liquid_pro_verify();
    }
}
add_action( 'admin_init', 'liquid_pro_recheck' );

// ------------------------------------
// 管理画面: ライセンス設定ページ（レンダリングのみ）
// メニュー登録（add_submenu_page）は各プラグイン本体で行う。
// ------------------------------------
function liquid_pro_render_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    // 保存 & 即時検証
    if ( isset( $_POST['liquid_pro_key'] ) && check_admin_referer( 'liquid_pro_license' ) ) {
        liquid_pro_verify( wp_unslash( $_POST['liquid_pro_key'] ) );
        echo '<div class="notice notice-success is-dismissible"><p>License verified.</p></div>';
    }

    $lic    = liquid_pro_license();
    $status = isset( $lic['status'] ) ? $lic['status'] : '';
    if ( 'active' === $status ) {
        $label = '<span style="background:#2271b1;color:#fff;padding:2px 10px;border-radius:3px;">&#10003; Active</span>';
    } elseif ( '' === $status || empty( $lic['key'] ) ) {
        $label = '<span style="background:#dcdcde;color:#50575e;padding:2px 10px;border-radius:3px;">Not verified</span>';
    } elseif ( 'unreachable' === $status ) {
        $label = '<span style="background:#dba617;color:#fff;padding:2px 10px;border-radius:3px;">&#9888; Unreachable</span>';
    } else {
        $label = '<span style="background:#d63638;color:#fff;padding:2px 10px;border-radius:3px;">&#10005; ' . esc_html( ucfirst( $status ) ) . '</span>';
    }
    ?>
    <div class="wrap">
    <h1>License</h1>
    <p class="description">Enter the license key shown on the <a href="https://get.lqd.jp/my-account/subscriptions/" target="_blank" rel="noopener">My Account page</a> to enable pro features.</p>
    <form method="post">
        <?php wp_nonce_field( 'liquid_pro_license' ); ?>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><label for="liquid_pro_key">License Key</label></th>
                <td><input type="text" id="liquid_pro_key" name="liquid_pro_key" class="regular-text code" value="<?php echo esc_attr( isset( $lic['key'] ) ? $lic['key'] : '' ); ?>" placeholder="LQD-XXXXXXXXXXXXXXXXXXXXXXXX"></td>
            </tr>
            <tr>
                <th scope="row">Status</th>
                <td>
                    <?php echo $label; ?>
                    <?php if ( 'unreachable' === $status && ! empty( $lic['key'] ) ) { ?>
                    <span style="margin-left:12px;color:#666;">Could not reach the license server.</span>
                    <?php } ?>
                    <?php if ( ! empty( $lic['expires'] ) ) { ?>
                    <span style="margin-left:12px;color:#666;">Expires: <?php echo esc_html( $lic['expires'] ); ?></span>
                    <?php } ?>
                    <?php if ( ! empty( $lic['last_checked'] ) ) { ?>
                    <p class="description">Last verified: <?php echo esc_html( wp_date( 'Y-m-d H:i', $lic['last_checked'] ) ); ?></p>
                    <?php } ?>
                </td>
            </tr>
        </table>
        <?php submit_button( 'Save & Verify' ); ?>
    </form>
    </div>
    <?php
}

} // function_exists( 'is_liquid_pro' )
