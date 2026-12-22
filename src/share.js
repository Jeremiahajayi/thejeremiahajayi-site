// Social share row for articles. Used by the worker (WordPress posts) and export/export.js (static articles).
// Plain share links, no third-party scripts. "Copy link" and the native share button use a tiny inline script.
const SHARE_CSS = `<style id="ja-share-css">
.ja-share{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin:22px 0 0;font-family:'DM Sans',system-ui,sans-serif}
.ja-share-l{font-size:13px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#6B675F;margin-right:4px}
.ja-share a,.ja-share button{display:inline-flex;align-items:center;gap:6px;height:36px;padding:0 14px;border:1.5px solid #111;border-radius:999px;background:transparent;color:#111;font:600 14px/1 'DM Sans',system-ui,sans-serif;text-decoration:none;cursor:pointer}
.ja-share a:hover,.ja-share button:hover{background:#111;color:#F2EFE8}
.ja-share a:focus-visible,.ja-share button:focus-visible{outline:3px solid #FF5A2A;outline-offset:2px}
.ja-share [data-ja-native]{display:none}
.ja-share-end{max-width:720px;margin:48px auto 0;padding-top:24px;border-top:1px solid #D9D3C7}
.ja-share-end .ja-share{margin:0}
.ja-share-end .ja-share-h{font-family:'Space Grotesk',sans-serif;font-weight:600;font-size:22px;letter-spacing:-.02em;color:#111;margin:0 0 12px}
@media (max-width:600px){.ja-share a,.ja-share button{height:40px}}
</style>`;

const SHARE_JS = `<script id="ja-share-js">(function(){
document.addEventListener('click',function(e){var b=e.target.closest('[data-ja-copy]');if(!b)return;e.preventDefault();var u=b.getAttribute('data-ja-copy'),t=b.textContent;
function done(){b.textContent='Link copied';setTimeout(function(){b.textContent=t},2000)}
if(navigator.clipboard&&navigator.clipboard.writeText){navigator.clipboard.writeText(u).then(done,function(){window.prompt('Copy this link:',u)})}else{window.prompt('Copy this link:',u)}});
document.addEventListener('click',function(e){var b=e.target.closest('[data-ja-native]');if(!b)return;e.preventDefault();navigator.share({title:b.getAttribute('data-title'),url:b.getAttribute('data-url')}).catch(function(){})});
if(navigator.share&&window.matchMedia('(max-width: 900px)').matches){document.querySelectorAll('[data-ja-native]').forEach(function(b){b.style.display='inline-flex'})}
})();</script>`;

function escAttr(s) {
  return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

// url: absolute canonical URL. title: plain-text title. where: 'top' or 'end'.
function shareBar(url, title, where) {
  const u = encodeURIComponent(url);
  const t = encodeURIComponent(title);
  const links = [
    ['LinkedIn', 'https://www.linkedin.com/sharing/share-offsite/?url=' + u],
    ['X', 'https://twitter.com/intent/tweet?url=' + u + '&text=' + t],
    ['WhatsApp', 'https://wa.me/?text=' + encodeURIComponent(title + ' ' + url)],
    ['Facebook', 'https://www.facebook.com/sharer/sharer.php?u=' + u],
    ['Email', 'mailto:?subject=' + t + '&body=' + encodeURIComponent(title + '\n\n' + url)],
  ];
  const row = '<div class="ja-share" role="group" aria-label="Share this article">' +
    (where === 'top' ? '<span class="ja-share-l">Share</span>' : '') +
    links.map(([n, h]) => '<a href="' + escAttr(h) + '"' + (n === 'Email' ? '' : ' target="_blank" rel="noopener noreferrer"') + ' aria-label="Share on ' + n + '">' + n + '</a>').join('') +
    '<button type="button" data-ja-copy="' + escAttr(url) + '">Copy link</button>' +
    '<button type="button" data-ja-native data-url="' + escAttr(url) + '" data-title="' + escAttr(title) + '">More…</button>' +
    '</div>';
  if (where === 'end') return '<div class="ja-share-end"><p class="ja-share-h">Found this useful? Share it.</p>' + row + '</div>';
  return row;
}

module.exports = { SHARE_CSS, SHARE_JS, shareBar };
