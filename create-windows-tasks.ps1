# ========================================
# TWV Platform - Création automatique des tâches Windows
# ========================================
# Exécution: PowerShell en mode Administrateur
# .\create-windows-tasks.ps1
# ========================================

# Configuration
$phpPath = "C:\wamp64\bin\php\php8.3.6\php.exe"
$projectPath = "C:\twvwebsite"
$taskFolder = "\TWV Platform\"

# Vérification des prérequis
if (-not (Test-Path $phpPath)) {
    Write-Host "ERREUR: PHP introuvable à $phpPath" -ForegroundColor Red
    Write-Host "Modifiez la variable `$phpPath dans ce script" -ForegroundColor Yellow
    exit 1
}

if (-not (Test-Path $projectPath)) {
    Write-Host "ERREUR: Projet introuvable à $projectPath" -ForegroundColor Red
    Write-Host "Modifiez la variable `$projectPath dans ce script" -ForegroundColor Yellow
    exit 1
}

Write-Host "========================================" -ForegroundColor Cyan
Write-Host "TWV Platform - Création des tâches planifiées" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""
Write-Host "PHP:     $phpPath" -ForegroundColor Green
Write-Host "Projet:  $projectPath" -ForegroundColor Green
Write-Host "Dossier: $taskFolder" -ForegroundColor Green
Write-Host ""

# Fonction pour créer une tâche
function Create-TWVTask {
    param(
        [string]$Name,
        [string]$Description,
        [string]$Command,
        [string]$Trigger,
        [string]$RepetitionInterval = $null
    )

    Write-Host "Création de la tâche: $Name..." -NoNewline

    $action = New-ScheduledTaskAction -Execute $phpPath -Argument "bin/console $Command" -WorkingDirectory $projectPath

    # Création du déclencheur selon le type
    switch ($Trigger) {
        "Daily" {
            $trigger = New-ScheduledTaskTrigger -Daily -At "00:00"
        }
        "Weekly" {
            $trigger = New-ScheduledTaskTrigger -Weekly -DaysOfWeek Monday -At "07:00"
        }
        default {
            $trigger = New-ScheduledTaskTrigger -Daily -At "00:00"
        }
    }

    # Ajout de la répétition si spécifiée
    if ($RepetitionInterval) {
        $trigger.Repetition = New-ScheduledTaskTrigger -Once -At (Get-Date) -RepetitionInterval (New-TimeSpan -Minutes $RepetitionInterval) -RepetitionDuration ([TimeSpan]::MaxValue)
    }

    $settings = New-ScheduledTaskSettingsSet `
        -AllowStartIfOnBatteries `
        -DontStopIfGoingOnBatteries `
        -StartWhenAvailable `
        -ExecutionTimeLimit (New-TimeSpan -Minutes 10)

    try {
        Register-ScheduledTask `
            -TaskName "$taskFolder$Name" `
            -Action $action `
            -Trigger $trigger `
            -Settings $settings `
            -Description $Description `
            -Force | Out-Null

        Write-Host " OK" -ForegroundColor Green
        return $true
    }
    catch {
        Write-Host " ERREUR" -ForegroundColor Red
        Write-Host "  $($_.Exception.Message)" -ForegroundColor Red
        return $false
    }
}

# Compteur de succès
$successCount = 0
$totalTasks = 0

Write-Host "Création des tâches planifiées..." -ForegroundColor Yellow
Write-Host ""

# ========================================
# GESTION DES CLEFS
# ========================================
$totalTasks++
if (Create-TWVTask `
    -Name "Check Key Loans" `
    -Description "Vérification des prêts de clefs > 1 heure" `
    -Command "app:check-key-loans" `
    -Trigger "Daily" `
    -RepetitionInterval 15) { $successCount++ }

$totalTasks++
if (Create-TWVTask `
    -Name "Key Overdue Notify" `
    -Description "Notification clefs en retard" `
    -Command "app:key:notify-overdue" `
    -Trigger "Daily" `
    -RepetitionInterval 30) { $successCount++ }

# ========================================
# GESTION DES TÂCHES
# ========================================
$totalTasks++
if (Create-TWVTask `
    -Name "Tasks Watch" `
    -Description "Surveillance des tâches et notifications" `
    -Command "app:tasks:watch" `
    -Trigger "Daily" `
    -RepetitionInterval 5) { $successCount++ }

$totalTasks++
if (Create-TWVTask `
    -Name "Generate Task Runs (DAY)" `
    -Description "Génération des tâches pour l'équipe de jour" `
    -Command "app:generate-task-runs DAY" `
    -Trigger "Daily") { $successCount++ }

# Modifier l'heure pour 18:00
$taskPath = "$taskFolder" + "Generate Task Runs (DAY)"
$task = Get-ScheduledTask -TaskName $taskPath -ErrorAction SilentlyContinue
if ($task) {
    $trigger = New-ScheduledTaskTrigger -Daily -At "06:00"
    Set-ScheduledTask -TaskName $taskPath -Trigger $trigger | Out-Null
}

$totalTasks++
if (Create-TWVTask `
    -Name "Generate Task Runs (NIGHT)" `
    -Description "Génération des tâches pour l'équipe de nuit" `
    -Command "app:generate-task-runs NIGHT" `
    -Trigger "Daily") { $successCount++ }

# Modifier l'heure pour 18:00
$taskPath = "$taskFolder" + "Generate Task Runs (NIGHT)"
$task = Get-ScheduledTask -TaskName $taskPath -ErrorAction SilentlyContinue
if ($task) {
    $trigger = New-ScheduledTaskTrigger -Daily -At "18:00"
    Set-ScheduledTask -TaskName $taskPath -Trigger $trigger | Out-Null
}

# ========================================
# PLANNING
# ========================================
$totalTasks++
if (Create-TWVTask `
    -Name "Send Weekly Planning" `
    -Description "Envoi du planning PDF hebdomadaire" `
    -Command "planning:send:weekly" `
    -Trigger "Weekly") { $successCount++ }

# ========================================
# PURGE RGPD
# ========================================
$totalTasks++
if (Create-TWVTask `
    -Name "Incident Retention Purge" `
    -Description "Suppression RGPD des incidents anciens" `
    -Command "app:incident:retention:purge" `
    -Trigger "Daily") { $successCount++ }

# Modifier l'heure pour 02:00
$taskPath = "$taskFolder" + "Incident Retention Purge"
$task = Get-ScheduledTask -TaskName $taskPath -ErrorAction SilentlyContinue
if ($task) {
    $trigger = New-ScheduledTaskTrigger -Daily -At "02:00"
    Set-ScheduledTask -TaskName $taskPath -Trigger $trigger | Out-Null
}

$totalTasks++
if (Create-TWVTask `
    -Name "MainLog Retention Purge" `
    -Description "Suppression RGPD des mains courantes anciennes" `
    -Command "app:mainlog:retention:purge" `
    -Trigger "Daily") { $successCount++ }

# Modifier l'heure pour 03:00
$taskPath = "$taskFolder" + "MainLog Retention Purge"
$task = Get-ScheduledTask -TaskName $taskPath -ErrorAction SilentlyContinue
if ($task) {
    $trigger = New-ScheduledTaskTrigger -Daily -At "03:00"
    Set-ScheduledTask -TaskName $taskPath -Trigger $trigger | Out-Null
}

# ========================================
# SURVEILLANCE
# ========================================
$totalTasks++
if (Create-TWVTask `
    -Name "Check Inactivity" `
    -Description "Vérification de l'inactivité du site" `
    -Command "app:check-inactivity" `
    -Trigger "Daily" `
    -RepetitionInterval 10) { $successCount++ }

# ========================================
# RÉSUMÉ
# ========================================
Write-Host ""
Write-Host "========================================" -ForegroundColor Cyan
Write-Host "RÉSUMÉ" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
Write-Host "Tâches créées: $successCount / $totalTasks" -ForegroundColor $(if ($successCount -eq $totalTasks) { "Green" } else { "Yellow" })
Write-Host ""

if ($successCount -eq $totalTasks) {
    Write-Host "Toutes les tâches ont été créées avec succès!" -ForegroundColor Green
}
else {
    Write-Host "Certaines tâches n'ont pas pu être créées." -ForegroundColor Yellow
    Write-Host "Vérifiez les messages d'erreur ci-dessus." -ForegroundColor Yellow
}

Write-Host ""
Write-Host "Pour voir les tâches créées:" -ForegroundColor Cyan
Write-Host "  taskschd.msc" -ForegroundColor White
Write-Host "  ou: Get-ScheduledTask -TaskPath '$taskFolder*'" -ForegroundColor White
Write-Host ""
Write-Host "Pour supprimer toutes les tâches TWV:" -ForegroundColor Cyan
Write-Host "  Get-ScheduledTask -TaskPath '$taskFolder*' | Unregister-ScheduledTask -Confirm:`$false" -ForegroundColor White
Write-Host ""
