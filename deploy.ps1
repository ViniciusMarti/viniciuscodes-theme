param (
    [string]$cmd
)

# 0. Minificar CSS e JS principais para produção (assets/*.min.css e assets/*.min.js)
Write-Host "Minificando CSS e JS em assets/..." -ForegroundColor Cyan
@('assets\theme.css', 'assets\leituras.css', 'assets\viagens.css', 'assets\blogmas.css') | ForEach-Object {
    if (Test-Path $_) {
        $raw = Get-Content $_ -Raw -Encoding UTF8
        $min = [regex]::Replace($raw, '/\*[\s\S]*?\*/', '')
        $min = [regex]::Replace($min, '\s+', ' ')
        $min = [regex]::Replace($min, '\s*([\{\}:;,])\s*', '$1')
        $min = $min.Replace(';}', '}').Trim()
        $out = $_ -replace '\.css$', '.min.css'
        [System.IO.File]::WriteAllText((Join-Path (Get-Location) $out), $min, [System.Text.UTF8Encoding]::new($false))
    }
}
if (Test-Path 'assets\site.js') {
    $jsRaw = Get-Content 'assets\site.js' -Raw -Encoding UTF8
    $jsMin = [regex]::Replace($jsRaw, '/\*[\s\S]*?\*/', '')
    $jsMin = [regex]::Replace($jsMin, '^\s*//.*$', '', [System.Text.RegularExpressions.RegexOptions]::Multiline)
    $jsMin = [regex]::Replace($jsMin, '^\s+|\s+$', '', [System.Text.RegularExpressions.RegexOptions]::Multiline)
    $jsMin = [regex]::Replace($jsMin, "(\r?\n)+", "`n").Trim()
    [System.IO.File]::WriteAllText((Join-Path (Get-Location) 'assets\site.min.js'), $jsMin, [System.Text.UTF8Encoding]::new($false))
}

# 1. Enviar arquivos do tema atualizados para o servidor
Write-Host "Sincronizando tema com a Hostinger..." -ForegroundColor Cyan
scp -r * hostinger:domains/viniciuscodes.com.br/public_html/wp-content/themes/viniciuscodes/

# 2. Garantir permissões de leitura pública em pastas e arquivos
Write-Host "Ajustando permissões dos arquivos..." -ForegroundColor Cyan
ssh hostinger "find domains/viniciuscodes.com.br/public_html/wp-content/themes/viniciuscodes/ -type d -exec chmod 755 {} + && find domains/viniciuscodes.com.br/public_html/wp-content/themes/viniciuscodes/ -type f -exec chmod 644 {} +"

# 3. Executar comando WP-CLI remoto (ou flush de cache por padrao)
if ($cmd) {
    Write-Host "Executando: wp $cmd" -ForegroundColor Yellow
    ssh hostinger "wp --path=/home/u903983301/domains/viniciuscodes.com.br/public_html $cmd"
} else {
    Write-Host "Limpando cache do WordPress..." -ForegroundColor Green
    ssh hostinger "wp --path=/home/u903983301/domains/viniciuscodes.com.br/public_html cache flush"
}
