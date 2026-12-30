<?php
$like_num    = _meta( 'bigfa_ding' ) ? _meta( 'bigfa_ding' ) : '0';
$share_thumb = (string) get_the_post_thumbnail_url( $post->ID );
$share_desc  = get_the_description( $post->ID );
?>
<div class="share-modal">
    <?php do_action( 'pf-share-modal-start' ); ?>
    <?php if ( _meta( '打赏' ) ) : ?>
        <a class="dashang" data-target="#dashang" data-toggle="modal">
            <i class="fas fa-yen-sign" data-toggle="tooltip" data-placement="auto top" title="打赏"></i>
        </a>
    <?php endif; ?>
    <?php do_action( 'pf-share-modal-before-share' ); ?>
    <?php if ( _opt( 'show_share_posts' ) ) : ?>
        <a class="toWeibo" @click="this.shareToWeibo()">
            <i class="fab fa-weibo" data-toggle="tooltip" data-placement="auto top" title="分享到微博"></i>
        </a>
        <a class="toWechat" @click="this.shareToWechat(<?php echo esc_attr( wp_json_encode( $share_thumb ) ); ?>,<?php echo esc_attr( wp_json_encode( $share_desc ) ); ?>)">
            <i class="fab fa-weixin" data-toggle="tooltip" data-placement="auto top" title="分享到微信"></i>
        </a>
    <?php endif; ?>
    <?php do_action( 'pf-share-modal-before-favorite' ); ?>
    <a
        @click="this.ding( <?php the_ID(); ?> )"
        class="post-like like favorite <?php echo isset( $_COOKIE[ 'bigfa_ding_' . $post->ID ] ) ? 'done' : ''; ?>">
        <i class="<?php echo isset( $_COOKIE[ 'bigfa_ding_' . $post->ID ] ) ? 'fas' : 'far'; ?> fa-heart"
           data-toggle="tooltip" data-placement="auto top" title="点赞"></i>
        <span class="count number"><?php echo $like_num; ?></span>
    </a>
    <?php do_action( 'pf-share-modal-end' ); ?>
</div>