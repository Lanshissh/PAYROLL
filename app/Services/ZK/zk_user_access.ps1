param(
  [string] $Ip,
  [int] $Port,
  [string] $UserId,
  [string] $Enabled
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

  $enabledText = ([string] $Enabled).Trim().ToLowerInvariant()
  $targetEnabled = $enabledText -in @('1', 'true', 'yes', 'on', 'enabled')

  $zk = New-Object -ComObject zkemkeeper.ZKEM
  $ok = $zk.Connect_Net($Ip, $Port)
  if (-not $ok) {
    Fail 'connect_net' ('Connect_Net failed. SDK error: ' + (Last-ErrorText))
  }
  $connected = $true

  $name = ''
  $password = ''
  $privilege = 0
  $currentEnabled = $true
  $getOk = $zk.SSR_GetUserInfo($machineNumber, $UserId, [ref] $name, [ref] $password, [ref] $privilege, [ref] $currentEnabled)

  if (-not $getOk) {
    $readOk = $zk.ReadAllUserID($machineNumber)
    if ($readOk) {
      while ($true) {
        $enroll = ''
        $scanName = ''
        $scanPassword = ''
        $scanPrivilege = 0
        $scanEnabled = $true
        $userOk = $zk.SSR_GetAllUserInfo($machineNumber, [ref] $enroll, [ref] $scanName, [ref] $scanPassword, [ref] $scanPrivilege, [ref] $scanEnabled)
        if (-not $userOk) {
          break
        }

        if ([string] $enroll -eq [string] $UserId) {
          $name = $scanName
          $password = $scanPassword
          $privilege = $scanPrivilege
          $currentEnabled = $scanEnabled
          $getOk = $true
          break
        }
      }
    }
  }

  if (-not $getOk) {
    Fail 'get_user' ('Unable to read device user. SDK error: ' + (Last-ErrorText))
  }

  $originalEnabled = [bool] $currentEnabled

  if ($zk.EnableDevice($machineNumber, $false)) {
    $disabled = $true
  }

  $setOk = $false
  try {
    $setOk = $zk.SSR_EnableUser($machineNumber, $UserId, [bool] $targetEnabled)
  } catch {
    $setOk = $false
  }

  if (-not $setOk) {
    $setOk = $zk.SSR_SetUserInfo($machineNumber, $UserId, $name, $password, [int] $privilege, [bool] $targetEnabled)
  }

  if (-not $setOk) {
    Fail 'set_user_enabled' ('Unable to update device user enabled state. SDK error: ' + (Last-ErrorText))
  }

  [void] $zk.RefreshData($machineNumber)

  $verifyName = ''
  $verifyPassword = ''
  $verifyPrivilege = 0
  $verifyEnabled = $targetEnabled
  $verifyOk = $zk.SSR_GetUserInfo($machineNumber, $UserId, [ref] $verifyName, [ref] $verifyPassword, [ref] $verifyPrivilege, [ref] $verifyEnabled)
  if (-not $verifyOk) {
    $verifyName = $name
    $verifyEnabled = $targetEnabled
  }

  Write-Output ('OK|user_id=' + (Escape-Field $UserId) + '|name=' + (Escape-Field $verifyName) + '|original_enabled=' + (Bool-Text $originalEnabled) + '|current_enabled=' + (Bool-Text ([bool] $verifyEnabled)))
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
