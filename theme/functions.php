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

/*
 * What I'd Do subscribe pop-up on articles, issues and the blog home. It opens once a reader is
 * halfway down the page, after 40 seconds, or when they move to leave (desktop), then stays away
 * for 14 days (30 after "No thanks", 180 after they use the form). ?subscribe=1 opens it at once.
 * The beehiiv form loads only when the pop-up opens.
 */
add_action( 'wp_footer', function () {
	if ( ! ( is_singular( 'post' ) || is_home() ) ) {
		return;
	}
	$wid  = is_singular( 'post' ) && ja_is_wid();
	$kick = $wid ? 'Enjoyed this issue?' : 'The newsletter';
	$head = $wid ? 'Get the next issue of What I’d Do in your inbox' : 'Get What I’d Do in your inbox';
	?>
<div class="wd-pop" id="wd-pop" role="dialog" aria-modal="true" aria-labelledby="wd-pop-t" hidden>
<div class="wd-pop-box">
<button type="button" class="wd-pop-x" aria-label="Close">×</button>
<p class="wd-pop-k"><?php echo esc_html( $kick ); ?></p>
<h2 id="wd-pop-t" class="wd-pop-t"><?php echo esc_html( $head ); ?><span class="dot">.</span></h2>
<p class="wd-pop-p">Each month I break down how I’d market a real company, plus my takeaways from one marketing conversation. Two emails a month. Free.</p>
<div class="wd-pop-form" data-form="486dd20f-f759-4e17-a148-6ae63a258dcf"><p class="wd-pop-wait">Loading the sign-up form…</p></div>
<button type="button" class="wd-pop-no">No thanks</button>
</div>
</div>
<style>
.wd-pop{position:fixed;inset:0;z-index:200;display:grid;place-items:center;padding:20px;background:rgba(17,17,17,.55)}
.wd-pop[hidden]{display:none}
.wd-pop-box{position:relative;width:min(520px,100%);max-height:calc(100vh - 40px);overflow:auto;padding:36px 32px 22px;border-radius:22px;background:var(--cream);color:var(--ink);box-shadow:0 24px 60px rgba(0,0,0,.3);animation:wdIn .25s ease-out}
@keyframes wdIn{from{opacity:0;transform:translateY(14px)}to{opacity:1;transform:none}}
.wd-pop-k{display:inline-block;margin:0 0 14px;padding:6px 12px;border-radius:999px;background:var(--orange);color:#fff;font:700 13px/1 'DM Sans',system-ui,sans-serif;letter-spacing:.02em}
.wd-pop-t{margin:0 0 10px;font:700 clamp(24px,4vw,30px)/1.15 'Space Grotesk',system-ui,sans-serif;letter-spacing:-.03em}
.wd-pop-p{margin:0 0 8px;font-size:16px;color:var(--body)}
.wd-pop-form{min-height:110px;display:flex;flex-direction:column;justify-content:center}
.wd-pop-form iframe{display:block;width:100%!important;max-width:100%!important;border:0}
.wd-pop-wait{margin:0;font-size:15px;color:var(--muted)}
.wd-pop-x{position:absolute;top:12px;right:12px;width:38px;height:38px;border:0;border-radius:50%;background:rgba(17,17,17,.08);color:var(--ink);font:400 24px/1 system-ui,sans-serif;cursor:pointer}
.wd-pop-x:hover{background:rgba(17,17,17,.16)}
.wd-pop-no{display:block;margin:6px auto 0;padding:8px 12px;border:0;background:none;color:var(--muted);font:500 14px 'DM Sans',system-ui,sans-serif;text-decoration:underline;cursor:pointer}
@media (max-width:600px){.wd-pop{place-items:end center;padding:0}.wd-pop-box{width:100%;border-radius:22px 22px 0 0;padding:30px 22px 18px;max-height:90vh}}
@media (prefers-reduced-motion:reduce){.wd-pop-box{animation:none}}
</style>
<script>
(function () {
  var pop = document.getElementById('wd-pop');
  if (!pop) return;
  var KEY = 'wd_pop_until', DAY = 864e5, now = Date.now();
  var force = /[?&]subscribe=1\b/.test(location.search);
  function get() { try { return +localStorage.getItem(KEY) || 0; } catch (e) { return 0; } }
  function set(days) { try { localStorage.setItem(KEY, String(Date.now() + days * DAY)); } catch (e) {} }
  if (!force && get() > now) return;
  var box = pop.querySelector('.wd-pop-box'), form = pop.querySelector('.wd-pop-form');
  var opened = false, engaged = false, last = null;
  function track(ev) { (window.dataLayer = window.dataLayer || []).push({ event: ev, popup: 'what_id_do', page_type: '<?php echo $wid ? 'issue' : ( is_home() ? 'blog_home' : 'article' ); ?>' }); }
  function open() {
    if (opened) return; opened = true; set(14);
    if (!form.querySelector('script')) {
      var sc = document.createElement('script');
      sc.async = true; sc.src = 'https://subscribe-forms.beehiiv.com/v3/loader.js';
      sc.setAttribute('data-beehiiv-form', form.getAttribute('data-form'));
      form.appendChild(sc);
      var wait = form.querySelector('.wd-pop-wait');
      if ('MutationObserver' in window) new MutationObserver(function () {
        if (form.querySelector('iframe, form') && wait) { wait.remove(); wait = null; }
      }).observe(form, { childList: true, subtree: true });
    }
    last = document.activeElement;
    pop.hidden = false; document.documentElement.style.overflow = 'hidden';
    pop.querySelector('.wd-pop-x').focus();
    track('wid_popup_open');
    cleanup();
  }
  function close(days) {
    if (engaged) days = 180;
    set(days || 14);
    pop.hidden = true; document.documentElement.style.overflow = '';
    if (last && last.focus) last.focus();
    track(engaged ? 'wid_popup_close_after_form' : 'wid_popup_close');
  }
  // Treat focus moving into the beehiiv form as using it.
  window.addEventListener('blur', function () {
    if (opened && !pop.hidden && document.activeElement && document.activeElement.tagName === 'IFRAME') engaged = true;
  });
  pop.querySelector('.wd-pop-x').addEventListener('click', function () { close(14); });
  pop.querySelector('.wd-pop-no').addEventListener('click', function () { close(30); });
  pop.addEventListener('click', function (e) { if (e.target === pop) close(14); });
  document.addEventListener('keydown', function (e) {
    if (pop.hidden) return;
    if (e.key === 'Escape') close(14);
    if (e.key === 'Tab') {
      var f = box.querySelectorAll('button, a[href], iframe, input');
      if (!f.length) return;
      var a = f[0], z = f[f.length - 1];
      if (e.shiftKey && document.activeElement === a) { e.preventDefault(); z.focus(); }
      else if (!e.shiftKey && document.activeElement === z) { e.preventDefault(); a.focus(); }
    }
  });
  if (force) { open(); return; }
  var depth = <?php echo is_home() ? '0.35' : '0.5'; ?>;
  function onScroll() {
    var h = document.documentElement.scrollHeight - innerHeight;
    if (h > 0 && scrollY / h >= depth) open();
  }
  var timer = setTimeout(open, 40000);
  var armed = false; setTimeout(function () { armed = true; }, 8000);
  function onOut(e) { if (armed && !e.relatedTarget && e.clientY <= 0) open(); }
  function cleanup() { clearTimeout(timer); removeEventListener('scroll', onScroll); document.removeEventListener('mouseout', onOut); }
  addEventListener('scroll', onScroll, { passive: true });
  if (matchMedia('(pointer:fine)').matches) document.addEventListener('mouseout', onOut);
})();
</script>
	<?php
} );
