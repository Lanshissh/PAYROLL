param(
  [string] $Ip,
  [int] $Port,
  [string] $UserId,
  [string] $Action,
  [string] $BackupPath
)

$ErrorActionPreference = 'Stop'
$machineNumber = 1
$zk = $null
$connected = $false
$disabled = $false

function Escape-Field([string] $Value) {
  if ($null -eq $Value) {
    return ''
  }

  return (($Value -replace '\|', '/') -replace "(`r|`n)", ' ').Trim()
}

function Bool-Text([bool] $Value) {
  if ($Value) {
    return '1'
  }

  return '0'
}

function Last-ErrorText {
  try {
    $code = 0
    if ($null -ne $zk) {
      [void] $zk.GetLastError([ref] $code)
    }
    return [string] $code
  } catch {
    return 'unknown'
  }
}

function Fail([string] $Stage, [string] $Message) {
  Write-Output ('ERR|stage=' + (Escape-Field $Stage) + '|message=' + (Escape-Field $Message))
  exit 1
}

function Read-UserProfile([string] $EnrollNumber) {
  $name = ''
  $password = ''
  $privilege = 0
  $enabled = $true
  $ok = $zk.SSR_GetUserInfo($machineNumber, $EnrollNumber, [ref] $name, [ref] $password, [ref] $privilege, [ref] $enabled)

  if (-not $ok) {
    $readOk = $zk.ReadAllUserID($machineNumber)
    if ($readOk) {
      while ($true) {
        $scanEnroll = ''
        $scanName = ''
        $scanPassword = ''
        $scanPrivilege = 0
        $scanEnabled = $true
        $scanOk = $zk.SSR_GetAllUserInfo($machineNumber, [ref] $scanEnroll, [ref] $scanName, [ref] $scanPassword, [ref] $scanPrivilege, [ref] $scanEnabled)
        if (-not $scanOk) {
          break
        }

        if ([string] $scanEnroll -eq [string] $EnrollNumber) {
          $name = $scanName
          $password = $scanPassword
          $privilege = $scanPrivilege
          $enabled = $scanEnabled
          $ok = $true
          break
        }
      }
    }
  }

  if (-not $ok) {
    return $null
  }

  return [pscustomobject]@{
    name = $name
    password = $password
    privilege = [int] $privilege
    enabled = [bool] $enabled
  }
}

function Read-Templates([string] $EnrollNumber) {
  $templates = @()
  for ($finger = 0; $finger -le 9; $finger++) {
    $template = ''
    $length = 0
    $ok = $zk.SSR_GetUserTmpStr($machineNumber, $EnrollNumber, $finger, [ref] $template, [ref] $length)
    if ($ok -and -not [string]::IsNullOrWhiteSpace($template)) {
      $templates += [pscustomobject]@{
        finger = [int] $finger
        length = [int] $length
        template = [string] $template
      }
    }
  }

  return @($templates)
}

function Write-Backup([string] $Path, [string] $EnrollNumber, $Profile, $Templates) {
  $dir = Split-Path -Parent $Path
  if (-not [string]::IsNullOrWhiteSpace($dir) -and -not (Test-Path -LiteralPath $dir)) {
    [void] (New-Item -ItemType Directory -Path $dir -Force)
  }

  $backup = [pscustomobject]@{
    device_user_id = $EnrollNumber
    name = [string] $Profile.name
    password = [string] $Profile.password
    privilege = [int] $Profile.privilege
    enabled = [bool] $Profile.enabled
    backed_up_at = (Get-Date).ToString('s')
    templates = @($Templates)
  }

  $backup | ConvertTo-Json -Depth 6 | Set-Content -LiteralPath $Path -Encoding UTF8
}

function Set-UserEnabled([string] $EnrollNumber, $Profile, [bool] $Enabled) {
  try {
    $ok = $zk.SSR_EnableUser($machineNumber, $EnrollNumber, $Enabled)
    if ($ok) {
      return $true
    }
  } catch {}

  try {
    return [bool] $zk.SSR_SetUserInfo(
      $machineNumber,
      $EnrollNumber,
      [string] $Profile.name,
      [string] $Profile.password,
      [int] $Profile.privilege,
      $Enabled
    )
  } catch {
    return $false
  }
}

try {
  if ([string]::IsNullOrWhiteSpace($Ip)) {
    Fail 'args' 'Device IP is required.'
  }

  if ($Port -le 0 -or $Port -gt 65535) {
    Fail 'args' 'Device port is invalid.'
  }

  if ([string]::IsNullOrWhiteSpace($UserId)) {
    Fail 'args' 'Device user ID is required.'
  }

  $actionName = ([string] $Action).Trim().ToLowerInvariant()
  if ($actionName -notin @('block', 'restore')) {
    Fail 'args' 'Action must be block or restore.'
  }

  if ([string]::IsNullOrWhiteSpace($BackupPath)) {
    Fail 'args' 'Template backup path is required.'
  }

  $zk = New-Object -ComObject zkemkeeper.ZKEM
  $ok = $zk.Connect_Net($Ip, $Port)
  if (-not $ok) {
    Fail 'connect_net' ('Connect_Net failed. SDK error: ' + (Last-ErrorText))
  }
  $connected = $true

  if ($zk.EnableDevice($machineNumber, $false)) {
    $disabled = $true
  }

  if ($actionName -eq 'block') {
    $profile = Read-UserProfile $UserId
    if ($null -eq $profile) {
      Fail 'get_user' ('Unable to read device user. SDK error: ' + (Last-ErrorText))
    }

    $templates = @(Read-Templates $UserId)
    if ($templates.Count -gt 0) {
      Write-Backup $BackupPath $UserId $profile $templates
    } elseif (-not (Test-Path -LiteralPath $BackupPath)) {
      Write-Backup $BackupPath $UserId $profile @()
    }

    $disableOk = Set-UserEnabled $UserId $profile $false
    $deleted = 0

    [void] $zk.RefreshData($machineNumber)

    Write-Output ('OK|action=block|user_id=' + (Escape-Field $UserId) + '|name=' + (Escape-Field $profile.name) + '|enabled=0|profile_ok=' + (Bool-Text ([bool] $disableOk)) + '|templates=' + $templates.Count + '|deleted=' + $deleted + '|restored=0')
    exit 0
  }

  if (-not (Test-Path -LiteralPath $BackupPath)) {
    Fail 'backup_missing' 'No template backup exists for this device user.'
  }

  $backup = Get-Content -LiteralPath $BackupPath -Raw | ConvertFrom-Json
  $name = [string] $backup.name
  $password = [string] $backup.password
  $privilege = [int] $backup.privilege
  $targetEnabled = $true
  $profileOk = $zk.SSR_SetUserInfo($machineNumber, $UserId, $name, $password, $privilege, $targetEnabled)

  $restored = 0
  $failed = 0
  foreach ($template in @($backup.templates)) {
    $finger = [int] $template.finger
    $templateText = [string] $template.template
    if ([string]::IsNullOrWhiteSpace($templateText)) {
      continue
    }

    $restoreOk = $false
    try {
      $restoreOk = $zk.SSR_SetUserTmpStr($machineNumber, $UserId, $finger, $templateText)
    } catch {
      $restoreOk = $false
    }

    if (-not $restoreOk) {
      try {
        $restoreOk = $zk.SetUserTmpExStr($machineNumber, $UserId, $finger, 1, $templateText)
      } catch {
        $restoreOk = $false
      }
    }

    if ($restoreOk) {
      $restored++
    } else {
      $failed++
    }
  }

  [void] $zk.RefreshData($machineNumber)
  if ($failed -gt 0) {
    Fail 'restore_template' ('Unable to restore all templates. Restored=' + $restored + ', Failed=' + $failed)
  }

  Write-Output ('OK|action=restore|user_id=' + (Escape-Field $UserId) + '|name=' + (Escape-Field $name) + '|enabled=1|profile_ok=' + (Bool-Text ([bool] $profileOk)) + '|templates=' + @($backup.templates).Count + '|deleted=0|restored=' + $restored)
  exit 0
} catch {
  Write-Output ('ERR|stage=exception|message=' + (Escape-Field $_.Exception.Message))
  exit 1
} finally {
  if ($null -ne $zk) {
    if ($disabled) {
      try { [void] $zk.EnableDevice($machineNumber, $true) } catch {}
    }
    if ($connected) {
      try { [void] $zk.Disconnect() } catch {}
    }
  }
}
