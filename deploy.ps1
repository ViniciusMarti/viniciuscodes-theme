param (
    [string]$cmd
)

$ErrorActionPreference = 'Stop'
$themeRoot = (Get-Location).Path

# 0. Minificar CSS e JS principais com parser state-machine em Python (sem regex frágil)
Write-Host "Minificando CSS e JS em assets/..." -ForegroundColor Cyan

$minifierPy = @'
import os
import sys


def minify_css(src: str) -> str:
    out = []
    n = len(src)
    i = 0
    in_url = False
    url_paren_depth = 0
    pending_space = False

    def last_char() -> str:
        return out[-1] if out else ''

    while i < n:
        ch = src[i]

        # Inside unquoted url(...)
        if in_url:
            if ch == '\\' and i + 1 < n:
                out.append(src[i:i + 2])
                i += 2
                continue
            if ch in ('"', "'"):
                quote = ch
                out.append(ch)
                i += 1
                while i < n:
                    c = src[i]
                    out.append(c)
                    i += 1
                    if c == '\\' and i < n:
                        out.append(src[i])
                        i += 1
                    elif c == quote:
                        break
                continue
            if ch == '(':
                url_paren_depth += 1
                out.append(ch)
                i += 1
                continue
            if ch == ')':
                url_paren_depth -= 1
                if url_paren_depth <= 0:
                    # Trim trailing whitespace inside url(...)
                    while out and out[-1] in ' \t\r\n':
                        out.pop()
                    in_url = False
                out.append(ch)
                i += 1
                continue
            # Trim leading whitespace right after url(
            if ch in ' \t\r\n' and last_char() == '(':
                i += 1
                continue
            out.append(ch)
            i += 1
            continue

        # Comments /* ... */
        if ch == '/' and i + 1 < n and src[i + 1] == '*':
            end = src.find('*/', i + 2)
            if end == -1:
                break
            i = end + 2
            pending_space = True
            continue

        # Strings "..." or '...'
        if ch in ('"', "'"):
            if pending_space and out and last_char() not in '{};,(:':
                out.append(' ')
            pending_space = False
            quote = ch
            out.append(ch)
            i += 1
            while i < n:
                c = src[i]
                out.append(c)
                i += 1
                if c == '\\' and i < n:
                    out.append(src[i])
                    i += 1
                elif c == quote:
                    break
            continue

        # Whitespace
        if ch in ' \t\r\n\f':
            pending_space = True
            i += 1
            continue

        # Detect url( (case-insensitive)
        if ch in ('u', 'U') and src[i:i + 4].lower() == 'url(':
            if pending_space and out and last_char() not in '{};,(:':
                out.append(' ')
            pending_space = False
            out.append(src[i:i + 4])
            i += 4
            in_url = True
            url_paren_depth = 1
            continue

        # Punctuation where surrounding spaces can be safely removed
        if ch in '{};,':
            pending_space = False
            if ch == '}' and out and out[-1] == ';':
                out.pop()
            out.append(ch)
            i += 1
            continue

        # Closing paren: safe to drop space before ')'
        if ch == ')':
            pending_space = False
            out.append(ch)
            i += 1
            continue

        # Opening paren: preserve space BEFORE '(' (e.g. `@media screen and (min-width: ...)`),
        # but space AFTER '(' will be dropped by the next token check.
        if ch == '(':
            if pending_space and out and last_char() not in '{};,(:':
                out.append(' ')
            pending_space = False
            out.append(ch)
            i += 1
            continue

        # Colon: NEVER drop space BEFORE ':' (preserves descendant pseudo-selectors like `.a :hover` or `> :first-child`),
        # but space AFTER ':' is dropped by `last_char() not in '{};,(:'`.
        if ch == ':':
            if pending_space and out and last_char() not in '{};,(:':
                out.append(' ')
            pending_space = False
            out.append(ch)
            i += 1
            continue

        # Regular token character
        if pending_space and out and last_char() not in '{};,(:':
            out.append(' ')
        pending_space = False
        out.append(ch)
        i += 1

    return ''.join(out).strip()


def minify_js(src: str) -> str:
    out = []
    n = len(src)
    i = 0
    prev_sig = ''  # Last significant non-whitespace char or keyword
    prev_word = ''

    REGEX_PREV_CHARS = set('(,=:[!&|?{};~^+-*%<>')
    REGEX_PREV_WORDS = {
        'return', 'typeof', 'void', 'delete', 'throw',
        'case', 'in', 'of', 'instanceof', 'new', 'else', 'do', 'yield', 'await'
    }

    def is_ident_start(c: str) -> bool:
        return c.isalnum() or c in '_$'

    def can_start_regex() -> bool:
        if not prev_sig:
            return True
        if prev_sig in REGEX_PREV_CHARS:
            return True
        if prev_sig == '\n':
            return True
        if prev_word in REGEX_PREV_WORDS:
            return True
        return False

    def read_string(quote: str) -> None:
        nonlocal i, prev_sig, prev_word
        out.append(quote)
        i += 1
        while i < n:
            c = src[i]
            out.append(c)
            i += 1
            if c == '\\' and i < n:
                out.append(src[i])
                i += 1
            elif c == quote:
                break
        prev_sig = quote
        prev_word = ''

    def read_template() -> None:
        nonlocal i, prev_sig, prev_word
        out.append('`')
        i += 1
        while i < n:
            c = src[i]
            if c == '\\' and i + 1 < n:
                out.append(src[i:i + 2])
                i += 2
                continue
            if c == '$' and i + 1 < n and src[i + 1] == '{':
                out.append('${')
                i += 2
                brace_depth = 1
                while i < n and brace_depth > 0:
                    tc = src[i]
                    if tc in ('"', "'"):
                        read_string(tc)
                    elif tc == '`':
                        read_template()
                    elif tc == '{':
                        brace_depth += 1
                        out.append(tc)
                        i += 1
                    elif tc == '}':
                        brace_depth -= 1
                        out.append(tc)
                        i += 1
                    else:
                        out.append(tc)
                        i += 1
                continue
            out.append(c)
            i += 1
            if c == '`':
                break
        prev_sig = '`'
        prev_word = ''

    while i < n:
        ch = src[i]

        # Line comment // ...
        if ch == '/' and i + 1 < n and src[i + 1] == '/':
            i += 2
            while i < n and src[i] not in '\r\n':
                i += 1
            continue

        # Block comment /* ... */
        if ch == '/' and i + 1 < n and src[i + 1] == '*':
            end = src.find('*/', i + 2)
            if end == -1:
                break
            comment_body = src[i + 2:end]
            i = end + 2
            if '\n' in comment_body:
                if not out or out[-1] != '\n':
                    out.append('\n')
                prev_sig = '\n'
                prev_word = ''
            elif out and is_ident_start(out[-1]):
                out.append(' ')
            continue

        # Regex literal /.../flags
        if ch == '/' and can_start_regex():
            out.append('/')
            i += 1
            in_class = False
            while i < n:
                c = src[i]
                out.append(c)
                i += 1
                if c == '\\' and i < n:
                    out.append(src[i])
                    i += 1
                elif c == '[':
                    in_class = True
                elif c == ']':
                    in_class = False
                elif c == '/' and not in_class:
                    break
                elif c in '\r\n':
                    break
            while i < n and src[i].isalpha():
                out.append(src[i])
                i += 1
            prev_sig = '/'
            prev_word = ''
            continue

        # Strings and template literals
        if ch in ('"', "'"):
            read_string(ch)
            continue
        if ch == '`':
            read_template()
            continue

        # Newlines (preserve for ASI safety, collapse blank lines)
        if ch in '\r\n':
            while out and out[-1] in (' ', '\t'):
                out.pop()
            if out and out[-1] != '\n':
                out.append('\n')
                prev_sig = '\n'
                prev_word = ''
            i += 1
            continue

        # Horizontal whitespace
        if ch in ' \t':
            if out and out[-1] not in (' ', '\t', '\n'):
                out.append(' ')
            i += 1
            continue

        # Identifiers / keywords
        if is_ident_start(ch):
            start = i
            while i < n and is_ident_start(src[i]):
                i += 1
            word = src[start:i]
            out.append(word)
            prev_sig = word[-1]
            prev_word = word
            continue

        # Other punctuation / operators
        out.append(ch)
        prev_sig = ch
        prev_word = ''
        i += 1

    return ''.join(out).strip() + '\n'


root = sys.argv[1]
for rel in ['assets/theme.css', 'assets/leituras.css', 'assets/viagens.css', 'assets/blogmas.css']:
    p = os.path.join(root, rel)
    if os.path.exists(p):
        with open(p, 'r', encoding='utf-8') as f:
            raw = f.read()
        minified = minify_css(raw)
        out_p = p[:-4] + '.min.css'
        with open(out_p, 'w', encoding='utf-8', newline='\n') as f:
            f.write(minified)

js_p = os.path.join(root, 'assets/site.js')
if os.path.exists(js_p):
    with open(js_p, 'r', encoding='utf-8') as f:
        js_raw = f.read()
    js_min = minify_js(js_raw)
    with open(os.path.join(root, 'assets/site.min.js'), 'w', encoding='utf-8', newline='\n') as f:
        f.write(js_min)
'@

$tmpPy = [System.IO.Path]::GetTempFileName() + '.py'
$tmpArchive = Join-Path $env:TEMP ('vc-theme-deploy-' + [System.Guid]::NewGuid().ToString('N') + '.tar.gz')

try {
    [System.IO.File]::WriteAllText($tmpPy, $minifierPy, [System.Text.UTF8Encoding]::new($false))
    python $tmpPy $themeRoot
    if ($LASTEXITCODE -ne 0) { throw "Falha ao minificar assets com Python (exit $LASTEXITCODE)." }

    if (Get-Command node -ErrorAction SilentlyContinue) {
        node --check (Join-Path $themeRoot 'assets\site.min.js')
        if ($LASTEXITCODE -ne 0) { throw "Erro de sintaxe em assets/site.min.js." }
    }

    # 1. Empacotar tema via Python tarfile (evita travamento do tar.exe no Google Drive e exclui .git/deploy.ps1/docs/logs)
    Write-Host "Empacotando e enviando tema para a Hostinger..." -ForegroundColor Cyan
    $packPy = @'
import os, sys, tarfile

root, out_tar = sys.argv[1], sys.argv[2]
exclude_dirs = {'.git', 'node_modules', 'vendor'}
exclude_files = {'deploy.ps1', 'COMO-USAR-O-GIT.md', 'error_log', '.DS_Store', 'Thumbs.db'}

with tarfile.open(out_tar, 'w:gz') as tf:
    for dirpath, dirnames, filenames in os.walk(root):
        dirnames[:] = [d for d in dirnames if d not in exclude_dirs]
        rel_dir = os.path.relpath(dirpath, root)
        if rel_dir != '.':
            ti = tf.gettarinfo(dirpath, arcname=rel_dir.replace('\\', '/'))
            ti.mode = 0o755
            tf.addfile(ti)
        for fn in filenames:
            if fn in exclude_files or fn.endswith('.log'):
                continue
            full = os.path.join(dirpath, fn)
            rel = os.path.relpath(full, root).replace('\\', '/')
            ti = tf.gettarinfo(full, arcname=rel)
            ti.mode = 0o644
            with open(full, 'rb') as f:
                tf.addfile(ti, f)
'@
    $tmpPackPy = [System.IO.Path]::GetTempFileName() + '.py'
    [System.IO.File]::WriteAllText($tmpPackPy, $packPy, [System.Text.UTF8Encoding]::new($false))
    python $tmpPackPy $themeRoot $tmpArchive
    $packExit = $LASTEXITCODE
    Remove-Item -Path $tmpPackPy -Force -ErrorAction SilentlyContinue
    if ($packExit -ne 0) { throw "Falha ao criar arquivo tar.gz (exit $packExit)." }

    scp -o BatchMode=yes -o ConnectTimeout=15 $tmpArchive hostinger:/tmp/vc-theme-deploy.tar.gz
    if ($LASTEXITCODE -ne 0) { throw "Falha no envio SCP." }

    # 2. Extrair com umask 022, garantir 755/644, limpar cache WP e purgar Cloudflare
    Write-Host "Extraindo tema, ajustando permissoes e limpando caches..." -ForegroundColor Cyan
    $wpPath = '/home/u903983301/domains/viniciuscodes.com.br/public_html'
    $themePath = 'domains/viniciuscodes.com.br/public_html/wp-content/themes/viniciuscodes/'

    if ($cmd) {
        $wpCmd = "wp --path=$wpPath $cmd"
    } else {
        $wpCmd = "wp --path=$wpPath cache flush"
    }

    $remoteScript = "umask 022 && tar -xzf /tmp/vc-theme-deploy.tar.gz -C $themePath && rm -f /tmp/vc-theme-deploy.tar.gz && find $themePath -type d -exec chmod 755 {} + && find $themePath -type f -exec chmod 644 {} + && $wpCmd && wp --path=$wpPath eval `"if (class_exists('VC_Cloudflare_Auto_Purge')) { VC_Cloudflare_Auto_Purge::queue_purge_all(); VC_Cloudflare_Auto_Purge::dispatch(); echo 'Cloudflare purged'; }`""
    ssh -o BatchMode=yes -o ConnectTimeout=15 hostinger $remoteScript
    if ($LASTEXITCODE -ne 0) { throw "Falha na execucao remota (SSH)." }

    Write-Host "Deploy concluido com sucesso!" -ForegroundColor Green
} finally {
    Remove-Item -Path $tmpPy, $tmpArchive -Force -ErrorAction SilentlyContinue
}
