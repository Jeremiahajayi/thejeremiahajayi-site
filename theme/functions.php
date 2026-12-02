<?php
/**
 * Jeremiah Ajayi theme: the Writing section of thejeremiahajayi.com.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'JA_SITE', 'https://www.thejeremiahajayi.com' );
define( 'JA_CALENDLY', 'https://calendly.com/jeremiahajayiconsultation/strategy-call-with-jeremiah-ajayi' );

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'editor-styles' );
	add_editor_style( 'editor-style.css' );
	set_post_thumbnail_size( 1200, 675, true );
} );

add_action( 'wp_enqueue_scripts', function () {
	$v = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'ja-style', get_stylesheet_uri(), array(), $v );
	// Not used on this site: keep pages light.
	wp_dequeue_style( 'classic-theme-styles' );
} );

remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );

add_action( 'wp_head', function () {
	echo '<link rel="preload" href="' . esc_url( get_theme_file_uri( 'fonts/space-grotesk-latin-700-normal.woff2' ) ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
	echo '<link rel="icon" href="' . esc_url( JA_SITE . '/favicon.ico' ) . '">' . "\n";
}, 1 );

/* Analytics: the same Google tag and Tag Manager container as the main site. */
add_action( 'wp_head', function () {
	if ( is_user_logged_in() ) {
		return; // Keep your own visits out of GA4.
	}
	?>
<!-- Google tag (gtag.js) -->
<script async src="https://www.googletagmanager.com/gtag/js?id=G-537Y2VKCZ1"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
  gtag('config', 'G-537Y2VKCZ1');
</script>
<!-- Google Tag Manager -->
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer','GTM-TQCD7V7B');</script>
	<?php
}, 2 );

/* Calendly booking clicks, the same events as the main site, plus the mobile menu. */
add_action( 'wp_footer', function () {
	?>
<script>
(function () {
  var h = document.querySelector('.site-h'), t = document.querySelector('.menu-t');
  if (h && t) t.addEventListener('click', function () { var o = h.classList.toggle('open'); t.setAttribute('aria-expanded', o ? 'true' : 'false'); });
  document.addEventListener('click', function (e) {
    var a = e.target && e.target.closest ? e.target.closest('a[href*="calendly.com"]') : null;
    if (!a || typeof window.gtag !== 'function') return;
    var url = a.href, consult = url.indexOf('calendly.com/jeremiahajayiconsultation/') !== -1, sec = a.closest('[id]');
    window.gtag('event', consult ? 'book_call_click' : 'calendly_click', {
      link_url: url.split('?')[0],
      link_text: (a.textContent || '').replace(/\s+/g, ' ').trim().slice(0, 100),
      cta_location: sec ? sec.id : 'page',
      transport_type: 'beacon'
    });
  }, true);
})();
</script>
	<?php
} );

add_filter( 'excerpt_length', function () { return 26; } );
add_filter( 'excerpt_more', function () { return '…'; } );

/** Reading time in minutes. */
function ja_minutes( $post = null ) {
	$words = str_word_count( wp_strip_all_tags( get_post_field( 'post_content', $post ) ) );
	return max( 1, (int) round( $words / 230 ) );
}

/** Main-site navigation; $current marks the active item. */
function ja_nav( $current = 'writing' ) {
	$items = array(
		'work'    => array( 'Work', JA_SITE . '/work/' ),
		'exp'     => array( 'Expertise', JA_SITE . '/services/' ),
		'wid'     => array( 'What I’d Do', JA_SITE . '/what-id-do/' ),
		'eq'      => array( 'EmpowerQ', JA_SITE . '/empowerq/' ),
		'writing' => array( 'Writing', JA_SITE . '/writing/' ),
		'about'   => array( 'About', JA_SITE . '/about/' ),
	);
	foreach ( $items as $k => $it ) {
		printf(
			'<a href="%s"%s>%s</a>',
			esc_url( $it[1] ),
			$k === $current ? ' class="on" aria-current="page"' : '',
			esc_html( $it[0] )
		);
	}
	printf( '<a class="cta" href="%s">Book a call ↗</a>', esc_url( JA_CALENDLY ) );
}

/*
 * What I'd Do issues: posts in the what-id-do category live at /what-id-do/<slug>/ on the main site,
 * next to the newsletter's landing page, instead of /blog/<slug>/. The Cloudflare Worker sends those
 * addresses here as /<slug>/?ja_section=wid. Everything else about the post stays in WordPress.
 */
define( 'JA_WID_CAT', 'what-id-do' );

function ja_is_wid( $post = null ) {
	$post = get_post( $post );
	return $post && 'post' === $post->post_type && has_category( JA_WID_CAT, $post );
}

// Published issues link (and canonicalise, and appear in sitemaps) at /what-id-do/<slug>/.
add_filter( 'post_link', function ( $link, $post ) {
	if ( 'publish' === $post->post_status && ja_is_wid( $post ) ) {
		return JA_SITE . '/what-id-do/' . $post->post_name . '/';
	}
	return $link;
}, 20, 2 );

// WordPress would otherwise send /what-id-do/<slug>/ back to itself in a loop.
add_filter( 'redirect_canonical', function ( $redirect ) {
	return ( is_singular( 'post' ) && ja_is_wid( get_queried_object() ) ) ? false : $redirect;
} );

add_action( 'template_redirect', function () {
	if ( is_preview() ) {
		return;
	}
	if ( is_category( JA_WID_CAT ) ) {
		wp_safe_redirect( JA_SITE . '/what-id-do/', 301 );
		exit;
	}
	if ( ! is_singular( 'post' ) ) {
		return;
	}
	$post    = get_queried_object();
	$via_wid = isset( $_GET['ja_section'] ) && 'wid' === $_GET['ja_section']; // phpcs:ignore WordPress.Security.NonceVerification
	// An issue opened at /blog/<slug>/ moves to /what-id-do/<slug>/; any other post opened under
	// /what-id-do/ goes back to the blog.
	if ( ( ja_is_wid( $post ) && 'publish' === $post->post_status && ! $via_wid ) || ( $via_wid && ! ja_is_wid( $post ) ) ) {
		wp_safe_redirect( get_permalink( $post ), 301 );
		exit;
	}
}, 1 );

// Issues are listed on /what-id-do/, so the blog home lists articles only.
add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() && $q->is_main_query() && $q->is_home() ) {
		$cat = get_category_by_slug( JA_WID_CAT );
		if ( $cat ) {
			$q->set( 'category__not_in', array( $cat->term_id ) );
		}
	}
} );

/*
 * "Subscribe now" pop-up for What I'd Do on blog articles and issues. It opens once a reader is 60%
 * through the article or after 40 seconds, whichever comes first, and stays away for 14 days once
 * closed. Not shown to readers arriving from the newsletter email itself.
 * JA_POPUP_LIVE false: only ?ja_popup=1 shows it (opens straight away), for previews.
 */
define( 'JA_POPUP_LIVE', false );
define( 'JA_BH_FORM', '486dd20f-f759-4e17-a148-6ae63a258dcf' );

add_action( 'wp_footer', function () {
	$preview = isset( $_GET['ja_popup'] ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( ! is_singular( 'post' ) || ( ! JA_POPUP_LIVE && ! $preview ) ) {
		return;
	}
	$issue = JA_SITE . '/what-id-do/';
	?>
<div class="ja-pop" id="ja-pop" role="dialog" aria-modal="true" aria-labelledby="ja-pop-t" hidden>
<div class="ja-pop-bg" data-ja-close></div>
<div class="ja-pop-card">
<button type="button" class="ja-pop-x" data-ja-close aria-label="Close">×</button>
<p class="ja-pop-k">What I’d Do · the newsletter</p>
<h2 id="ja-pop-t" class="ja-pop-t">Get What I’d Do in your inbox<span>.</span></h2>
<p class="ja-pop-s">Two emails a month. Free. <a href="<?php echo esc_url( $issue ); ?>">See the latest issue</a></p>
<a class="ja-pop-b" href="https://whatiddo.beehiiv.com/subscribe" target="_blank" rel="noopener">Subscribe for free →</a>
<div class="ja-pop-f" data-bh="<?php echo esc_attr( JA_BH_FORM ); ?>"><p class="ja-pop-w">Loading the sign-up form…</p></div>
</div>
</div>
<style>
.ja-pop{position:fixed;inset:0;z-index:9999;display:flex;align-items:center;justify-content:center;padding:20px}
.ja-pop[hidden]{display:none}
.ja-pop-bg{position:absolute;inset:0;background:rgba(17,17,17,.55)}
.ja-pop-card{position:relative;width:100%;max-width:480px;max-height:calc(100vh - 40px);overflow:auto;background:var(--cream,#FFF5D9);border:2px solid var(--ink,#111);border-radius:20px;box-shadow:8px 8px 0 var(--ink,#111);padding:30px 28px 22px;font-family:'DM Sans',system-ui,sans-serif;color:var(--body,#2D2B27);animation:jaPop .25s ease-out}
@keyframes jaPop{from{opacity:0;transform:translateY(14px)}to{opacity:1;transform:none}}
.ja-pop-x{position:absolute;top:10px;right:12px;width:36px;height:36px;border:0;background:transparent;font-size:28px;line-height:1;cursor:pointer;color:var(--ink,#111)}
.ja-pop-k{display:inline-block;margin:0 0 12px;padding:6px 12px;border-radius:999px;background:var(--orange,#FF5A2A);color:#fff;font-weight:700;font-size:13px}
.ja-pop-t{margin:0 0 10px;font:700 clamp(24px,5vw,30px)/1.1 'Space Grotesk',system-ui,sans-serif;color:var(--ink,#111)}
.ja-pop-t span{color:var(--orange,#FF5A2A)}
.ja-pop-p{margin:0 0 8px;font-size:16px;line-height:1.5}
.ja-pop-s{margin:0 0 14px;font-size:14px;color:var(--muted,#6B675F)}
.ja-pop-s a{color:var(--ink,#111);font-weight:700}
.ja-pop-f{min-height:90px}.ja-pop-f iframe{display:block;width:100%!important;border:0}.ja-pop-f.ready .ja-pop-w{display:none}
.ja-pop-w{font-size:14px;color:var(--muted,#6B675F)}.ja-pop-b{display:none;margin:6px 0 8px;padding:14px 18px;border-radius:999px;background:var(--ink,#111);color:#fff;font-weight:700;text-align:center;text-decoration:none}
@media (max-width:560px){.ja-pop-f{display:none}.ja-pop-b{display:block}.ja-pop{align-items:flex-end;padding:0}.ja-pop-card{max-width:none;border-radius:20px 20px 0 0;box-shadow:none;border-width:2px 0 0}}
@media (prefers-reduced-motion:reduce){.ja-pop-card{animation:none}}
</style>
<script>
(function () {
	var pop = document.getElementById('ja-pop'); if (!pop) return;
	var KEY = 'ja_pop_hide_until', preview = <?php echo $preview ? 'true' : 'false'; ?>;
	var q = location.search.toLowerCase();
	function store(get, v) { try { return get ? localStorage.getItem(KEY) : localStorage.setItem(KEY, v); } catch (e) { return null; } }
	if (!preview) {
		if (/utm_medium=(email|newsletter)|utm_source=[^&]*beehiiv/.test(q)) { store(false, Date.now() + 864e5 * 60); return; }
		var until = +store(true) || 0; if (Date.now() < until) return;
	}
	function track(e) { (window.dataLayer = window.dataLayer || []).push({ event: e, popup: 'what_id_do' }); }
	var shown = false, last = null;
	function open() {
		if (shown) return; shown = true; last = document.activeElement;
		var slot = pop.querySelector('[data-bh]');
		if (!slot.querySelector('script') && innerWidth > 560) { var s = document.createElement('script'); s.async = true; s.src = 'https://subscribe-forms.beehiiv.com/v3/loader.js'; s.setAttribute('data-beehiiv-form', slot.getAttribute('data-bh')); slot.appendChild(s); new MutationObserver(function (m, o) { if (slot.querySelector('iframe')) { slot.classList.add('ready'); o.disconnect(); } }).observe(slot, { childList: true, subtree: true }); }
		pop.hidden = false; pop.querySelector('.ja-pop-x').focus(); track('wid_popup_shown');
		window.removeEventListener('scroll', onScroll);
	}
	function close() { pop.hidden = true; store(false, Date.now() + 864e5 * 14); track('wid_popup_closed'); if (last && last.focus) last.focus(); }
	pop.addEventListener('click', function (e) { if (e.target.closest('[data-ja-close]')) close(); });
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !pop.hidden) close(); });
	function onScroll() {
		var a = document.querySelector('.post-body') || document.body, r = a.getBoundingClientRect();
		if ((innerHeight - r.top) / Math.max(r.height, 1) > 0.6) open();
	}
	if (preview) { open(); return; }
	window.addEventListener('scroll', onScroll, { passive: true });
	setTimeout(open, 40000);
})();
</script>
	<?php
} );
