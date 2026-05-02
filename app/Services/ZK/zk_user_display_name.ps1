param(
  [string] $Ip,
  [int] $Port,
  [string] $UserId,
  [string] $DisplayName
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

  if ([string]::IsNullOrWhiteSpace($DisplayName)) {
    Fail 'args' 'Display name is required.'
  }

  $zk = New-Object -ComObject zkemkeeper.ZKEM
  $ok = $zk.Connect_Net($Ip, $Port)
  if (-not $ok) {
    Fail 'connect_net' ('Connect_Net failed. SDK error: ' + (Last-ErrorText))
  }
  $connected = $true

  $name = ''
  $password = ''
  $privilege = 0
  $enabled = $true
  $getOk = $zk.SSR_GetUserInfo($machineNumber, $UserId, [ref] $name, [ref] $password, [ref] $privilege, [ref] $enabled)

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
          $enabled = $scanEnabled
          $getOk = $true
          break
        }
      }
    }
  }

  if (-not $getOk) {
    Fail 'get_user' ('Unable to read device user. SDK error: ' + (Last-ErrorText))
  }

  if ($zk.EnableDevice($machineNumber, $false)) {
    $disabled = $true
  }

  $setOk = $zk.SSR_SetUserInfo($machineNumber, $UserId, $DisplayName, $password, [int] $privilege, [bool] $enabled)
  if (-not $setOk) {
    Fail 'set_user' ('SSR_SetUserInfo failed. SDK error: ' + (Last-ErrorText))
  }

  [void] $zk.RefreshData($machineNumber)

  $currentName = ''
  $verifyPassword = ''
  $verifyPrivilege = 0
  $verifyEnabled = $true
  $verifyOk = $zk.SSR_GetUserInfo($machineNumber, $UserId, [ref] $currentName, [ref] $verifyPassword, [ref] $verifyPrivilege, [ref] $verifyEnabled)
  if (-not $verifyOk) {
    $currentName = $DisplayName
  }

  Write-Output ('OK|user_id=' + (Escape-Field $UserId) + '|original_name=' + (Escape-Field $name) + '|current_name=' + (Escape-Field $currentName))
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
