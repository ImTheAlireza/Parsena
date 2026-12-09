#!/usr/bin/env python3
"""Build the landing #admin panel from the plugin's own render output.

Every CSS byte comes from the plugin; the only edits are:
  * ui-refresh's `body` rule -> scoped to the shell,
  * refinement's "harmonize WP admin canvas" block (html/body/#wpwrap/#wpcontent/
    #wpbody) -> dropped, because that canvas does not exist on the landing page
    (the frame styles in the landing's own style.css take its place).
"""
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
PLUGIN = ROOT / 'products/ashna'
LANDING = PLUGIN / 'ashna-landing'
RENDER = ROOT / '.arena_tmp/render/settings-page.html'

html = RENDER.read_text(encoding='utf-8')

# ---------------------------------------------------------------- 1. markup --
shell_at = html.index('<div class="ashna-app-shell" id="ashna-app-shell"')
sprite = html[:shell_at].strip()
fragment = html[shell_at:html.rindex('</div>') + 6]

# The panel's own asset folder: the landing already has a brand icon at
# assets/images/ashna-icon.svg, which is a different drawing.
fragment = fragment.replace('https://example.com/wp-content/plugins/ashna/assets/',
                            'assets/plugin/')
fragment = fragment.replace('assets/assets/', 'assets/')

# `is-embed` is the landing frame hook (the plugin never adds it): it drops the
# page-level margin/radius/shadow of the shell, because on the landing the frame
# around it already provides those.
fragment = fragment.replace(
    '<div class="ashna-app-shell" id="ashna-app-shell"',
    '<div class="ashna-app-shell is-embed" id="ashna-app-shell"', 1)
# WordPress admin URLs do not exist on a static landing page: point them at the page.
fragment = fragment.replace('https://example.com/wp-admin/admin.php?page=ashna-otp-logs', '#')
fragment = fragment.replace('https://example.com/wp-admin/admin.php?page=ashna-otp', '#')
# The panel's inline save handler posts to admin-ajax.php; the URL is JSON-escaped
# in the page source. Keep that request on this site instead of example.com.
fragment = fragment.replace(
    r'"https:\/\/example.com\/wp-admin\/admin-ajax.php"', '"admin-ajax.php"')

# The seasonal (snow) toggle is the one control left out of the demo: the landing
# has no snow by request, so there is nothing for it to switch on.
seasonal_btn = re.search(
    r'\n\t*<button type="button" id="ashna-seasonal-toggle".*?</button>\n', fragment, re.S)
assert seasonal_btn, 'seasonal toggle button not found'
fragment = fragment.replace(seasonal_btn.group(0), '\n')
assert 'ashna-seasonal-toggle' not in fragment

# Same for its boot logic and styles: the demo must not switch a seasonal class on.
fragment = re.sub(
    r"\n\t*if \(localStorage\.getItem\('ashna_admin_seasonal_snow'\)[^\n]*\n"
    r"\t*shell\.classList\.add\('is-seasonal'\);\n"
    r"\t*document\.documentElement\.classList\.add\('ashna-admin-seasonal'\);\n"
    r"\t*\}\n", '\n', fragment)
fragment = re.sub(
    r"\n\t*if \(localStorage\.getItem\('ashna_admin_seasonal_seen'\)[^\n]*\n"
    r"\t*shell\.classList\.add\('ashna-seasonal-unseen'\);\n"
    r"\t*\}\n", '\n', fragment)
fragment = re.sub(r'(?m)^\t\t#ashna-app-shell \.ashna-seasonal-[^\n]*\n', '', fragment)
fragment = re.sub(r'(?m)^\t\t#ashna-app-shell\.is-seasonal \.ashna-seasonal-dot[^\n]*\n', '', fragment)
assert 'is-seasonal' not in fragment, [l for l in fragment.split('\n') if 'is-seasonal' in l][:3]
assert 'seasonal_' not in fragment

style_blocks = re.findall(r'\t<style>\n(.*?)\n\t</style>', fragment, re.S)
assert len(style_blocks) == 1, len(style_blocks)
inline_css = style_blocks[0]
fragment = fragment.replace('\t<style>\n' + inline_css + '\n\t</style>\n', '')

# ------------------------------------------------------------ 2. stylesheets --
def read(rel):
    return (PLUGIN / rel).read_text(encoding='utf-8')

admin = read('assets/css/admin.css')
ui = read('assets/css/ui-refresh.css')
ref = read('assets/css/refinement.css')

# ui-refresh paints the WordPress page behind the panel.
ui = re.sub(r'(?m)^body\s*\{', '#ashna-app-shell.ashna-app-shell {', ui, count=1)

# refinement's "harmonize surrounding WP admin canvas" section themes html/body
# and the WordPress wrappers. On the landing those selectors would repaint the
# whole page, so the block is removed; the landing styles the frame instead.
start = ref.index('/* Harmonize surrounding WP Admin canvas')
end = ref.index('/* ==========================================================================\n * One-Click Migration Callout', start)
removed = ref[start:end]
assert 'html.ashna-admin-page.ashna-admin-dark #wpfooter' in removed
ref = ref[:start] + ref[end:]

assert 'html.ashna-admin-page' not in ref

# refinement reserves a 4th mobile topbar column for #ashna-seasonal-toggle. The
# demo has no seasonal toggle, so that override would leave an empty column; drop
# it and let ui-refresh's own three-column layout apply.
seasonal_grid = re.search(
    r'\n/\* Mobile topbar grid updated cleanly[^\n]*\n@media \(max-width: 782px\) \{.*?\n\}\n', ref, re.S)
assert seasonal_grid, 'seasonal mobile grid override not found'
ref = ref.replace(seasonal_grid.group(0), '\n')
assert 'seasonal logs save' not in ref

bundle = (
    '/* Ashna admin UI - generated by .arena_tmp/build/make-panel.py, do not edit.\n'
    '   Sources: assets/css/admin.css + assets/css/ui-refresh.css + assets/css/refinement.css */\n\n'
    + admin
    + '\n\n/* ---- assets/css/ui-refresh.css ---- */\n'
    + ui
    + '\n\n/* ---- assets/css/refinement.css ---- */\n'
    + ref
)
(LANDING / 'assets/css/admin-panel.css').write_text(bundle, encoding='utf-8')
(LANDING / 'assets/css/admin-panel-inline.css').write_text(
    '/* Ashna admin UI - the <style> block of includes/admin/views/settings-page.php. */\n'
    + '\n'.join(line[2:] if line.startswith('\t\t') else line for line in inline_css.split('\n'))
    + '\n', encoding='utf-8')

(ROOT / '.arena_tmp/render/panel-fragment.html').write_text(fragment, encoding='utf-8')
(ROOT / '.arena_tmp/render/sprite.html').write_text(sprite, encoding='utf-8')

print('admin-panel.css', (LANDING / 'assets/css/admin-panel.css').stat().st_size)
print('admin-panel-inline.css', (LANDING / 'assets/css/admin-panel-inline.css').stat().st_size)
print('fragment', len(fragment), 'sprite', len(sprite), 'dropped canvas block', len(removed))
