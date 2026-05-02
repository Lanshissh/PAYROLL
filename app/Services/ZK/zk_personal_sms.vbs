Option Explicit

Dim machineNumber
Dim zk
Dim connected
Dim disabled

machineNumber = 1
connected = False
disabled = False
Set zk = Nothing

If WScript.Arguments.Count < 8 Then
  Fail "args", "Usage: zk_personal_sms.vbs <ip> <port> <user_id> <sms_id> <tag> <valid_minutes> <start_time> <content>"
End If

Dim ip
Dim port
Dim userId
Dim smsId
Dim tag
Dim validMinutes
Dim startTime
Dim content

ip = Trim(CStr(WScript.Arguments(0)))
port = CLng(WScript.Arguments(1))
userId = Trim(CStr(WScript.Arguments(2)))
smsId = CLng(WScript.Arguments(3))
tag = CLng(WScript.Arguments(4))
validMinutes = CLng(WScript.Arguments(5))
startTime = Trim(CStr(WScript.Arguments(6)))
content = Replace(CStr(WScript.Arguments(7)), "\n", vbCrLf)

If ip = "" Then
  Fail "args", "Device IP is required."
End If

If port <= 0 Then
  Fail "args", "Device port is invalid."
End If

If userId = "" Then
  Fail "args", "Device user ID is required."
End If

If smsId <= 0 Or smsId > 65535 Then
  Fail "args", "SMS ID must be between 1 and 65535."
End If

On Error Resume Next
Set zk = CreateObject("zkemkeeper.ZKEM")
If Err.Number <> 0 Then
  Fail "create_object", "Cannot create zkemkeeper.ZKEM: " & Err.Description
End If
If zk Is Nothing Then
  Fail "create_object", "Cannot create zkemkeeper.ZKEM."
End If
Err.Clear

Dim ok
ok = zk.Connect_Net(ip, port)
If Err.Number <> 0 Or Not CBool(ok) Then
  Fail "connect_net", "Connect_Net failed. SDK error: " & LastErrorText() & " " & Err.Description
End If
connected = True
Err.Clear

ok = zk.EnableDevice(machineNumber, False)
If Err.Number = 0 And CBool(ok) Then
  disabled = True
End If
Err.Clear

ok = zk.SetSMS(machineNumber, smsId, tag, validMinutes, startTime, content)
If Err.Number <> 0 Or Not CBool(ok) Then
  Fail "set_sms", "SetSMS failed. SDK error: " & LastErrorText() & " " & Err.Description
End If
Err.Clear

ok = zk.SSR_SetUserSMS(machineNumber, userId, smsId)
If Err.Number <> 0 Or Not CBool(ok) Then
  Err.Clear
  If IsNumeric(userId) Then
    ok = zk.SetUserSMS(machineNumber, CLng(userId), smsId)
  Else
    ok = False
  End If
End If

If Err.Number <> 0 Or Not CBool(ok) Then
  Fail "set_user_sms", "SetUserSMS failed. SDK error: " & LastErrorText() & " " & Err.Description
End If
Err.Clear

Call zk.RefreshData(machineNumber)
Err.Clear

Cleanup
WScript.Echo "OK|sms_id=" & CStr(smsId) & "|user_id=" & EscapeField(userId) & "|tag=" & CStr(tag) & "|valid_minutes=" & CStr(validMinutes)
WScript.Quit 0

Sub Cleanup()
  On Error Resume Next
  If Not (zk Is Nothing) Then
    If disabled Then
      Call zk.EnableDevice(machineNumber, True)
    End If
    If connected Then
      Call zk.Disconnect()
    End If
  End If
  On Error GoTo 0
End Sub

Sub Fail(stage, message)
  Cleanup
  WScript.Echo "ERR|stage=" & EscapeField(stage) & "|message=" & EscapeField(message)
  WScript.Quit 1
End Sub

Function LastErrorText()
  On Error Resume Next
  Dim code
  code = 0
  If Not (zk Is Nothing) Then
    Call zk.GetLastError(code)
  End If

  If Err.Number <> 0 Then
    LastErrorText = "unknown"
    Err.Clear
  Else
    LastErrorText = CStr(code)
  End If
  On Error GoTo 0
End Function

Function EscapeField(value)
  Dim text
  text = CStr(value)
  text = Replace(text, "|", "/")
  text = Replace(text, vbCr, " ")
  text = Replace(text, vbLf, " ")
  EscapeField = Trim(text)
End Function
