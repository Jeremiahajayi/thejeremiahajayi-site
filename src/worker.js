// Sends the bare domain to www so search engines see one site, serves the WordPress blog at /blog,
// then serves the static files.
//
// The blog runs on WordPress at Hostinger (wp.thejeremiahajayi.com, hidden from search engines).
// Requests to www.thejeremiahajayi.com/blog/... are fetched from there with the /blog prefix removed.
// WordPress's wp-config.php restores the prefix and treats https://www.thejeremiahajayi.com/blog as its address.
//
// BLOG_LIVE = false: during setup the static Writing page keeps /blog/ itself; everything below it
// (wp-admin, wp-login.php, wp-content, previews) goes to WordPress.
// BLOG_LIVE = true: /blog/ itself is WordPress too.
import shareMod from './share.js';
const { SHARE_CSS, SHARE_JS, shareBar } = shareMod;

const BLOG_LIVE = true;
const WP_ORIGIN = 'https://wp.thejeremiahajayi.com';
const TEXT_TYPES = /text\/|javascript|json|xml/;

// Turn any link to the hidden origin into its public /blog address. Links that already carry /blog
// (WordPress builds them from its /blog address) keep a single /blog. Handles JSON-escaped slashes too.
const ORIGIN_RE = /(https?:)?(\/\/|\\\/\\\/)wp\.thejeremiahajayi\.com((?:\/|\\\/)blog(?=\/|\\\/|["'?#\s<>]|$))?/g;
function toPublic(s) {
  return s.replace(ORIGIN_RE, (m, scheme, slashes) => {
    const esc = slashes !== '//';
    const sl = esc ? '\\/\\/' : '//';
    const b = esc ? '\\/blog' : '/blog';
    return (scheme ? 'https:' : '') + sl + 'www.thejeremiahajayi.com' + b;
  });
}

function isBlogPath(pathname) {
  if (pathname !== '/blog' && !pathname.startsWith('/blog/')) return false;
  if (!BLOG_LIVE && (pathname === '/blog' || pathname === '/blog/' || pathname === '/blog/index.html')) return false;
  return true;
}

// What I'd Do issues are WordPress posts in the what-id-do category, published at
// /what-id-do/<slug>/ instead of /blog/<slug>/. /what-id-do/ itself stays the static landing page.
// The origin request carries ?ja_section=wid so WordPress (theme functions.php) knows which address
// was asked for, and so any cache keeps the two addresses apart.
const WID_ISSUE_RE = /^\/what-id-do\/([a-z0-9-]+)\/?$/;
const WID_CATEGORY = 2;

async function proxyBlog(request, url, originPath, section) {
  const target = new URL(WP_ORIGIN);
  target.pathname = originPath !== undefined ? originPath : (url.pathname.replace(/^\/blog/, '') || '/');
  target.search = url.search;
  target.searchParams.delete('ja_section');
  if (section) target.searchParams.set('ja_section', section);

  const headers = new Headers(request.headers);
  headers.set('X-Forwarded-Host', 'www.thejeremiahajayi.com');
  headers.set('X-Forwarded-Proto', 'https');
  headers.delete('Accept-Encoding');

  const init = { method: request.method, headers, redirect: 'manual' };
  if (!['GET', 'HEAD'].includes(request.method)) init.body = request.body;
  const res = await fetch(target.toString(), init);

  const out = new Headers(res.headers);
  const loc = out.get('Location');
  if (loc) out.set('Location', toPublic(loc));
  // Cookies belong to www.thejeremiahajayi.com, never the hidden origin.
  const cookies = res.headers.getSetCookie ? res.headers.getSetCookie() : [];
  if (cookies.length) {
    out.delete('Set-Cookie');
    for (const c of cookies) out.append('Set-Cookie', c.replace(/;\s*domain=[^;]*/i, ''));
  }
  // The origin marks direct visits noindex; the public copy is indexable. RSS feeds stay out of the index.
  out.delete('X-Robots-Tag');
  if (/\/feed\/?$/.test(target.pathname)) out.set('X-Robots-Tag', 'noindex, follow');

  const type = out.get('Content-Type') || '';
  if (TEXT_TYPES.test(type) && res.body) {
    let text = toPublic(await res.text());
    // The what-id-do category page redirects to /what-id-do/, so keep it out of the sitemap.
    if (/category-sitemap\.xml$/.test(target.pathname)) text = text.replace(/<url>\s*<loc>[^<]*\/blog\/category\/what-id-do\/<\/loc>[\s\S]*?<\/url>\s*/g, '');
    if (type.includes('text/html') && request.method === 'GET') text = withShare(text);
    out.delete('Content-Length');
    return new Response(text, { status: res.status, statusText: res.statusText, headers: out });
  }
  return new Response(res.body, { status: res.status, statusText: res.statusText, headers: out });
}

// Adds share buttons to single blog posts (and What I'd Do issues): a row under the byline
// and a "Share it" block at the end of the article.
function withShare(html) {
  if (!/<body[^>]*class="[^"]*\bsingle-post\b/.test(html) || html.includes('ja-share-css')) return html;
  const canon = (/<link rel="canonical" href="([^"]+)"/.exec(html) || [])[1];
  const ogTitle = (/<meta property="og:title" content="([^"]*)"/.exec(html) || [])[1];
  const h1 = (/<h1 class="p-title">([\s\S]*?)<\/h1>/.exec(html) || [])[1];
  if (!canon) return html;
  const title = plain(h1 || ogTitle || '').replace(/&quot;/g, '"').replace(/&#039;|&#8217;/g, '’');
  let out = html.replace('</head>', SHARE_CSS + '\n</head>');
  out = out.replace(/(<p class="p-meta">[\s\S]*?<\/p>)/, (m) => m + shareBar(canon, title, 'top'));
  const end = out.lastIndexOf('</article>');
  if (end > -1) out = out.slice(0, end) + '<div style="padding:0 28px">' + shareBar(canon, title, 'end') + '</div>\n' + out.slice(end);
  return out.replace('</body>', SHARE_JS + '\n</body>');
}

export default {
  async fetch(request, env) {
    const url = new URL(request.url);
    if (url.hostname === 'thejeremiahajayi.com') {
      url.hostname = 'www.thejeremiahajayi.com';
      return Response.redirect(url.toString(), 301);
    }
    // Old Wix-era article addresses moved to the WordPress blog.
    const old = /^\/post\/([a-z0-9-]+?)(?:\.html)?\/?$/.exec(url.pathname);
    if (old) return Response.redirect('https://www.thejeremiahajayi.com/blog/' + old[1] + '/', 301);
    // /blog without a slash served a duplicate of /blog/.
    if (url.pathname === '/blog') return Response.redirect('https://www.thejeremiahajayi.com/blog/' + url.search, 301);
    // Leftover Wix system addresses and literal wildcard paths are gone for good.
    if (url.pathname.includes('*') || /^\/(_api|_partials|_serverless|pro-gallery-webapp)\//.test(url.pathname)) {
      return new Response('Gone', { status: 410, headers: { 'Content-Type': 'text/plain', 'X-Robots-Tag': 'noindex' } });
    }
    if (isBlogPath(url.pathname)) return proxyBlog(request, url);
    const issue = WID_ISSUE_RE.exec(url.pathname);
    if (issue) {
      if (!url.pathname.endsWith('/')) return Response.redirect(url.origin + url.pathname + '/' + url.search, 301);
      return proxyBlog(request, url, '/' + issue[1] + '/', 'wid');
    }
    if (url.pathname === '/what-id-do/' || url.pathname === '/what-id-do') {
      const page = await env.ASSETS.fetch(request);
      return withIssues(page);
    }
    return env.ASSETS.fetch(request);
  }
};

// Published issues, newest first, from WordPress. Cached at the edge for five minutes so a
// scheduled issue appears on /what-id-do/ shortly after it publishes. Returns [] on any failure.
async function publishedIssues() {
  try {
    const api = WP_ORIGIN + '/wp-json/wp/v2/posts?categories=' + WID_CATEGORY +
      '&per_page=50&orderby=date&order=desc&_fields=slug,title,date,excerpt';
    const res = await fetch(api, { cf: { cacheTtl: 300, cacheEverything: true } });
    if (!res.ok) return [];
    const posts = await res.json();
    return Array.isArray(posts) ? posts.filter((p) => p && p.slug) : [];
  } catch (e) {
    return [];
  }
}

function plain(html) {
  return String(html || '').replace(/<[^>]*>/g, '').replace(/&#8217;/g, '’').replace(/&#8216;/g, '‘')
    .replace(/&#8220;/g, '“').replace(/&#8221;/g, '”').replace(/&#8230;/g, '…').replace(/&amp;/g, '&')
    .replace(/\[&hellip;\]|&hellip;/g, '…').replace(/\s+/g, ' ').trim();
}
function esc(s) {
  return s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}
function issueDate(iso) {
  const d = new Date(iso);
  return isNaN(d) ? '' : d.toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'Africa/Lagos' });
}

// Once an issue is out, the "First up" card on /what-id-do/ becomes the latest issue, with a
// list of earlier issues under it. Before any issue is out the page is served unchanged.
async function withIssues(page) {
  const type = page.headers.get('Content-Type') || '';
  if (!page.ok || !type.includes('text/html')) return page;
  const issues = await publishedIssues();
  if (!issues.length) return page;
  const total = issues.length;
  const num = (i) => String(total - i).padStart(3, '0');
  const href = (p) => '/what-id-do/' + p.slug + '/';
  const latest = issues[0];
  let card = '<span class="wx-first-k">Latest issue · ' + esc(issueDate(latest.date)) + '</span>' +
    '<h3><a style="color:inherit;text-decoration:none" href="' + href(latest) + '">' + esc(plain(latest.title && latest.title.rendered)) + '</a></h3>' +
    '<p>' + esc(plain(latest.excerpt && latest.excerpt.rendered)) + '</p>' +
    '<div class="wx-sec-cta"><a class="btn-o h-btn" href="' + href(latest) + '">Read issue ' + num(0) +
    ' <span class="arr" aria-hidden="true">→</span></a></div>';
  if (total > 1) {
    card += '<p class="wx-past-k"><b>Past issues</b></p><ul class="wx-past">' + issues.slice(1).map((p, i) =>
      '<li><a href="' + href(p) + '">' + num(i + 1) + ' · ' + esc(plain(p.title && p.title.rendered)) + '</a></li>').join('') + '</ul>';
  }
  const out = new Headers(page.headers);
  out.set('Cache-Control', 'public, max-age=0, must-revalidate');
  out.delete('ETag');
  return new HTMLRewriter()
    .on('div.wx-first', { element(el) { el.setInnerContent(card, { html: true }); } })
    .transform(new Response(page.body, { status: page.status, headers: out }));
}

export { isBlogPath, toPublic, withIssues, WID_ISSUE_RE };
