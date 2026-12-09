#!/usr/bin/env python3
"""Replace the #admin panel markup in the landing with the plugin render."""
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
PAGE = ROOT / 'products/ashna/ashna-landing/index.html'
frag = (ROOT / '.arena_tmp/render/panel-fragment.html').read_text(encoding='utf-8')
sprite = (ROOT / '.arena_tmp/render/sprite.html').read_text(encoding='utf-8')

s = PAGE.read_text(encoding='utf-8')

# --- sprite -----------------------------------------------------------------
if '<!-- Icon sprite of the plugin settings page' in s:
    a = s.rindex('\n', 0, s.index('<!-- Icon sprite of the plugin settings page')) + 1
    b = s.index('\n', s.index('</svg>', a)) + 1
    s = s[:a] + s[b:]
sprite_block = ('        <!-- Icon sprite of the plugin settings page (includes/admin/views/settings-page.php) -->\n'
                '        ' + sprite.replace('<!-- Icon sprite used by the page heroes -->\n', '', 1) + '\n')
at = s.index('<div class="admin-tour reveal">')
s = s[:at] + sprite_block + s[at:]

# --- shell ------------------------------------------------------------------
start = s.rindex('\n', 0, s.index('<div class="ashna-app-shell')) + 1
end = s.index('\n\n                  </div>\n\n                  <div class="panel-hint"', start)
indent = '                        '
body = '\n'.join((indent + line) if line.strip() else line for line in frag.split('\n'))
s = s[:start] + body + s[end:]

PAGE.write_text(s, encoding='utf-8')
print('index.html', len(s))
