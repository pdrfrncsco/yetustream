<#
.SYNOPSIS
    Redireciona a execução do init-dev.ps1 para a pasta raiz do projeto.
#>
$parentDir = Split-Path -Parent $PSScriptRoot
Set-Location $parentDir
& "$parentDir\init-dev.ps1"
