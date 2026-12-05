"""Build the license-bound, protectable sources for the distribution ZIP.

The repository's modular PHP sources remain the development/no-license build.
The licensed distribution instead contains a generated runtime: all ordinary
functionality classes live *inside* a strict vendor-license branch, and their
original, unguarded files are not shipped. Elementor widget classes remain lazy
and each has its own branch because their parent is unavailable without Elementor.

This is source preparation, not encoding. The resulting PHP files must still be
protected by the vendor and replaced byte-for-byte in the distribution ZIP.
"""
from pathlib import Path
import hashlib
import re

ROOT = Path(__file__).resolve().parents[1]
LICENSE_FILE = 'RTL_License_c1595a7238d64f3a.php'
WRAPPER_TEMPLATE = 'scripts/templates/rtl-protected-wrapper.php'
GUARD = 'includes/class-ashna-license-guard.php'
CORE = 'includes/class-ashna-protected-core.php'
AUTOLOADER = 'includes/class-ashna-autoloader.php'
WIDGETS = (
    'includes/integrations/elementor/class-ashna-elementor-login-widget.php',
    'includes/integrations/elementor/class-ashna-elementor-modal-button-widget.php',
)
PROTECT = (GUARD, CORE, *WIDGETS)

# Declarations are conditional, so parents/interfaces must precede subclasses.
CORE_SOURCES = (
    'includes/class-ashna-plugin.php',
    'includes/core/class-ashna-activator.php',
    'includes/core/class-ashna-helper.php',
    'includes/core/class-ashna-ip.php',
    'includes/core/class-ashna-jwt.php',
    'includes/core/class-ashna-logger.php',
    'includes/core/class-ashna-passkey.php',
    'includes/core/class-ashna-rate-limiter.php',
    'includes/core/class-ashna-security.php',
    'includes/core/class-ashna-session.php',
    'includes/gateways/interface-ashna-gateway.php',
    'includes/gateways/abstract-ashna-gateway.php',
    'includes/gateways/class-ashna-gateway-msgway.php',
    'includes/gateways/class-ashna-gateway-msgway-messenger.php',
    'includes/gateways/class-ashna-gateway-bale.php',
    'includes/gateways/class-ashna-gateway-email.php',
    'includes/gateways/class-ashna-gateway-farazsms.php',
    'includes/gateways/class-ashna-gateway-ippanel.php',
    'includes/gateways/class-ashna-gateway-kavenegar.php',
    'includes/gateways/class-ashna-gateway-manager.php',
    'includes/gateways/class-ashna-gateway-melipayamak.php',
    'includes/gateways/class-ashna-gateway-sandbox.php',
    'includes/gateways/class-ashna-gateway-smsir.php',
    'includes/gateways/class-ashna-failover.php',
    'includes/services/class-ashna-auth.php',
    'includes/services/class-ashna-frontend.php',
    'includes/services/class-ashna-sso.php',
    'includes/services/class-ashna-woocommerce.php',
    'includes/admin/class-ashna-admin.php',
    'includes/integrations/class-ashna-integrations.php',
    'includes/integrations/class-ashna-integration-dokan.php',
    'includes/integrations/class-ashna-integration-um.php',
    'includes/integrations/elementor/class-ashna-elementor.php',
)
MARKER = '/* ASHNA_LICENSED_CONTENT */'

# PHP paths are evaluated from the generated core in includes/, not from the
# original per-class directory. Keep WP's resolved theme path (including child,
# parent and theme-compat) while expressing the include through a WP path API.
REWRITES = {
    'includes/services/class-ashna-frontend.php': (
        ('include $theme_template;', 'include plugin_dir_path( $theme_template ) . basename( $theme_template );', 1),
        ("include ASHNA_OTP_PATH . 'templates/login-form.php';", "include __DIR__ . '/../templates/login-form.php';", 1),
    ),
    'includes/services/class-ashna-sso.php': (
        ("include ASHNA_OTP_PATH . 'templates/sso-phone-prompt.php';", "include __DIR__ . '/../templates/sso-phone-prompt.php';", 1),
    ),
    'includes/gateways/class-ashna-gateway-email.php': (
        ("include ASHNA_OTP_PATH . 'templates/email-otp.php';", "include __DIR__ . '/../templates/email-otp.php';", 1),
    ),
    'includes/admin/class-ashna-admin.php': (
        ("include ASHNA_OTP_PATH . 'includes/admin/views/settings-page.php';", "include __DIR__ . '/admin/views/settings-page.php';", 1),
        ("include ASHNA_OTP_PATH . 'includes/admin/views/logs-page.php';", "include __DIR__ . '/admin/views/logs-page.php';", 1),
    ),
    'includes/integrations/elementor/class-ashna-elementor.php': tuple(
        ("require_once ASHNA_OTP_PATH . 'includes/integrations/elementor/" + Path(widget).name + "';",
         "require_once __DIR__ . '/integrations/elementor/" + Path(widget).name + "';", 2)
        for widget in WIDGETS
    ),
}


def source_body(relative):
    text = (ROOT / relative).read_text(encoding='utf-8')
    if not text.startswith('<?php\n'):
        raise ValueError(f'{relative}: expected an ordinary PHP opening tag')
    if re.search(r'(?m)^\s*(?:namespace|declare\s*\()', text):
        raise ValueError(f'{relative}: namespaces/declare require manual review before merging')
    if '__DIR__' in text or '__FILE__' in text:
        raise ValueError(f'{relative}: moving magic file paths requires manual review')
    for old, new, expected in REWRITES.get(relative, ()):
        if text.count(old) != expected:
            raise ValueError(f'{relative}: expected {expected} occurrences of {old!r}')
        text = text.replace(old, new)
    return f'\n// ---- Source: {relative} ----\n' + text[len('<?php\n'):] + '\n'


def validate_protection_input(name, content):
    if not content or len(content) >= 1_000_000:
        raise ValueError(f'{name}: protectable PHP must be nonempty and smaller than 1 MB')
    try:
        content.decode('utf-8')
    except UnicodeDecodeError as error:
        raise ValueError(f'{name}: raw UTF-8 PHP is required; do not re-encode protected files') from error
    if not content.startswith(b'<?php') or re.search(rb'<\?(?!php\b)', content, re.IGNORECASE) or b'__halt_compiler' in content:
        raise ValueError(f'{name}: standard PHP tags only; no __halt_compiler')
    if re.match(rb'<\?php\s*//(?:ICB0|[0-9A-F]{5})\b', content, re.IGNORECASE):
        raise ValueError(f'{name}: appears already ionCube encoded; do not re-encode it')
    includes = re.findall(rb'^\s*(?:include|require)(?:_once)?\s+([^;]+);', content, re.MULTILINE)
    for expression in includes:
        if not re.search(rb'\b(?:ABSPATH|__DIR__|plugin_dir_path)\b', expression):
            raise ValueError(f'{name}: local include/require needs a supported base path: {expression!r}')


GATE_HASH_PATTERNS = {
    'ashna.php': re.compile(r"'([0-9a-f]{40})'\s*!==\s*\$rtlLicenseFileHash"),
    GUARD: re.compile(r"hash_equals\(\s*'([0-9a-f]{40})'\s*,\s*\$rtlLicenseFileHash\s*\)"),
    WRAPPER_TEMPLATE: re.compile(r"hash_equals\(\s*'([0-9a-f]{40})'\s*,\s*\$rtlLicenseFileHash\s*\)"),
}
ANY_SHA1 = re.compile(r'(?<![0-9a-f])[0-9a-f]{40}(?![0-9a-f])')


def verifier_hashes(root=ROOT):
    """Return the single license SHA-1 shared by ashna.php, the guard, and the wrapper."""
    found = {}
    for relative, pattern in GATE_HASH_PATTERNS.items():
        raw = (root / relative).read_bytes()
        if re.match(rb'<\?php\s*//(?:ICB0|[0-9A-F]{5})\b', raw, re.IGNORECASE):
            raise ValueError(f'{relative}: appears already ionCube encoded; do not re-encode it')
        text = raw.decode('utf-8')
        matches = pattern.findall(text)
        literals = set(ANY_SHA1.findall(text))
        if len(matches) != 1 or literals != {matches[0]}:
            raise ValueError(f'{relative}: expected exactly one license SHA-1 literal, found {sorted(literals)}')
        found[relative] = matches[0]
    if len(set(found.values())) != 1:
        details = ', '.join(f'{name}={value}' for name, value in found.items())
        raise ValueError(f'License verifier hashes disagree across gates: {details}')
    return next(iter(found.values()))


def verify_license_consistency(root=ROOT):
    """Fail if the gates disagree or a repo license file does not match their SHA-1."""
    expected = verifier_hashes(root)
    license_path = root / LICENSE_FILE
    if license_path.is_file():
        actual = hashlib.sha1(license_path.read_bytes()).hexdigest()
        if actual != expected:
            raise ValueError(
                f'{LICENSE_FILE} has SHA-1 {actual} but the gates expect {expected}; '
                'sync all three gates from the RTL-Theme snippet before packaging or encoding'
            )
    return expected


def wrap(body):
    template = (ROOT / WRAPPER_TEMPLATE).read_text(encoding='utf-8')
    if template.count(MARKER) != 1:
        raise ValueError('Protected wrapper marker must be unique')
    result = template.replace(MARKER, body).encode('utf-8')
    validate_protection_input('generated wrapper', result)
    return result


def validate_sources():
    # Fail the build if a new runtime class is added without being classified.
    found = {'includes/class-ashna-plugin.php', 'includes/admin/class-ashna-admin.php'}
    for directory in ('core', 'services', 'gateways', 'integrations'):
        for path in (ROOT / 'includes' / directory).rglob('*.php'):
            if path.name != 'index.php':
                found.add(path.relative_to(ROOT).as_posix())
    expected = set(CORE_SOURCES) | set(WIDGETS)
    if found != expected:
        raise ValueError(f'Runtime source classification changed; missing={sorted(expected-found)}, unclassified={sorted(found-expected)}')
    if len(expected) != len(CORE_SOURCES) + len(WIDGETS):
        raise ValueError('Duplicate source files in protected-runtime classification')


def licensed_files():
    """Return generated/reused distribution files, keyed by plugin-relative path."""
    validate_sources()
    core = wrap(''.join(source_body(path) for path in CORE_SOURCES))
    result = {
        AUTOLOADER: (ROOT / 'scripts/templates/ashna-licensed-autoloader.php').read_bytes(),
        CORE: core,
        GUARD: (ROOT / GUARD).read_bytes(),
    }
    for path in WIDGETS:
        result[path] = wrap(source_body(path))
    for path in PROTECT:
        validate_protection_input(path, result[path])
    expected = verify_license_consistency(ROOT).encode('ascii')
    for path in PROTECT:
        if result[path].count(expected) != 1:
            raise ValueError(f'{path}: expected exactly one current license SHA-1 before encoding')
    return result
